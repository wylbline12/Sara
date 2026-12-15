<?php

namespace ChurchCRM\Sara\Sistema;

use ChurchCRM\Backup\BackupJob;
use ChurchCRM\Backup\BackupType;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\Sara\Backup\BackupsGuardados;
use ChurchCRM\Utils\ChurchCRMReleaseManager;
use ChurchCRM\Utils\VersionUtils;

/**
 * Atualização do sistema enviando o pacote .zip da versão pelo painel do Master, para quem
 * não tem como baixá-lo do GitHub (repositório privado) nem usar SSH. Reaproveita a atualização
 * existente: confere o hash, troca só o código (Config.php, imagens e logs ficam) e roda as
 * migrações do banco em ordem, sem apagar dados.
 */
class AtualizacaoPorArquivo
{
    /** Versão gravada no composer.json dentro do pacote, ou null se não for um pacote do sistema. */
    public static function versaoDoPacote(string $caminhoZip): ?string
    {
        $zip = new \ZipArchive();
        if ($zip->open($caminhoZip) !== true) {
            return null;
        }
        $json = $zip->getFromName('churchcrm/composer.json');
        if ($json === false) {
            $json = $zip->getFromName('composer.json');
        }
        $zip->close();
        if ($json === false) {
            return null;
        }
        $dados = json_decode($json, true);
        $versao = is_array($dados) ? (string) ($dados['version'] ?? '') : '';

        return preg_match('/^\d+(\.\d+){1,3}$/', $versao) === 1 ? $versao : null;
    }

    /** Só aceita a mesma versão ou uma mais nova; voltar de versão pode quebrar o banco. */
    public static function aceita(string $nova, string $instalada): bool
    {
        return version_compare($nova, $instalada, '>=');
    }

    /**
     * Valida o pacote enviado, faz o backup do banco e aplica a atualização.
     *
     * @return string versão instalada
     *
     * @throws \RuntimeException com a mensagem para mostrar ao Master
     */
    public static function aplicar(string $arquivoEnviado): string
    {
        $versao = self::versaoDoPacote($arquivoEnviado);
        if ($versao === null) {
            throw new \RuntimeException(gettext('Este arquivo não é um pacote de versão do sistema.'));
        }
        $instalada = VersionUtils::getInstalledVersion();
        if (!self::aceita($versao, $instalada)) {
            throw new \RuntimeException(sprintf(gettext('A versão do pacote (%1$s) é mais antiga que a instalada (%2$s).'), $versao, $instalada));
        }

        $nomeBackup = preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) SystemConfig::getValue('sChurchName')) . '-antes-de-' . $versao;
        $backup = new BackupJob($nomeBackup, (string) BackupType::GZSQL);
        if (!$backup->execute()) {
            throw new \RuntimeException(gettext('Não foi possível fazer o backup do banco; a atualização foi cancelada.'));
        }
        try {
            BackupsGuardados::guardar($backup);
        } catch (\RuntimeException $e) {
            throw new \RuntimeException(gettext('Não foi possível guardar o backup antes da atualização; ela foi cancelada.') . ' ' . $e->getMessage());
        }

        $destino = sys_get_temp_dir() . '/sara-atualizacao-' . bin2hex(random_bytes(8)) . '.zip';
        if (!copy($arquivoEnviado, $destino)) {
            throw new \RuntimeException(gettext('Não foi possível preparar o pacote para a atualização.'));
        }
        $sha1 = (string) sha1_file($destino);
        $_SESSION['upgrade_expected_sha1'][$destino] = $sha1;
        ChurchCRMReleaseManager::doUpgrade($destino, $sha1);

        return $versao;
    }
}
