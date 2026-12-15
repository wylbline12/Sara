<?php

namespace ChurchCRM\Sara\Backup;

use ChurchCRM\Backup\BackupJob;
use ChurchCRM\Backup\BackupType;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\LoggerUtils;

/**
 * Backups guardados no próprio servidor, numa pasta ao lado do site (fora do endereço público):
 * o diário automático (pelo cron), o que antecede cada atualização e os que o Master pede.
 */
class BackupsGuardados
{
    private const NOME_VALIDO = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,150}\.(sql\.gz|sql|tar\.gz|zip|enc)$/';
    public const PREFIXO_AUTOMATICO = 'auto-';

    public static function pasta(): string
    {
        $pasta = dirname(rtrim(SystemURLs::getDocumentRoot(), '/')) . '/emauz-backups';
        if (!is_dir($pasta) && !@mkdir($pasta, 0700, true) && !is_dir($pasta)) {
            throw new \RuntimeException(gettext('Não foi possível criar a pasta de backups ao lado do site.'));
        }
        if (!is_file($pasta . '/.htaccess')) {
            @file_put_contents($pasta . '/.htaccess', "Require all denied\n");
        }

        return $pasta;
    }

    public static function nomeValido(string $nome): bool
    {
        return basename($nome) === $nome && preg_match(self::NOME_VALIDO, $nome) === 1;
    }

    /** @return list<array{nome:string,bytes:int,data:int}> do mais novo para o mais antigo */
    public static function listar(?string $pasta = null): array
    {
        $pasta ??= self::pasta();
        $itens = [];
        foreach (scandir($pasta) ?: [] as $nome) {
            if (self::nomeValido($nome) && is_file($pasta . '/' . $nome)) {
                $itens[] = ['nome' => $nome, 'bytes' => (int) filesize($pasta . '/' . $nome), 'data' => (int) filemtime($pasta . '/' . $nome)];
            }
        }
        usort($itens, static fn (array $a, array $b): int => [$b['data'], $b['nome']] <=> [$a['data'], $a['nome']]);

        return $itens;
    }

    /** Caminho de um backup guardado, ou null se o nome não for de um backup que exista. */
    public static function caminho(string $nome, ?string $pasta = null): ?string
    {
        $pasta ??= self::pasta();

        return self::nomeValido($nome) && is_file($pasta . '/' . $nome) ? $pasta . '/' . $nome : null;
    }

    public static function apagar(string $nome, ?string $pasta = null): bool
    {
        $caminho = self::caminho($nome, $pasta);

        return $caminho !== null && unlink($caminho);
    }

    /** Mantém só os $manter backups automáticos mais novos. Devolve quantos apagou. */
    public static function podar(int $manter, ?string $pasta = null): int
    {
        $pasta ??= self::pasta();
        $automaticos = array_values(array_filter(self::listar($pasta), static fn (array $b): bool => str_starts_with($b['nome'], self::PREFIXO_AUTOMATICO)));
        $apagados = 0;
        foreach (array_slice($automaticos, max(1, $manter)) as $antigo) {
            $apagados += self::apagar($antigo['nome'], $pasta) ? 1 : 0;
        }

        return $apagados;
    }

    /** Move o arquivo de um BackupJob já executado para a pasta de backups. */
    public static function guardar(BackupJob $trabalho, ?string $pasta = null): string
    {
        $pasta ??= self::pasta();
        $arquivo = $trabalho->arquivoGerado();
        if ($arquivo === null || !is_file($arquivo->getPathname())) {
            throw new \RuntimeException(gettext('O backup não gerou arquivo.'));
        }
        $destino = $pasta . '/' . $arquivo->getFilename();
        if (!self::nomeValido($arquivo->getFilename()) || !copy($arquivo->getPathname(), $destino)) {
            throw new \RuntimeException(gettext('Não foi possível guardar o backup na pasta do servidor.'));
        }
        @chmod($destino, 0600);
        $trabalho->limparTemporario();

        return $destino;
    }

    /** Já fez o backup automático hoje? */
    public static function precisaDeBackup(bool $ligado, string $ultimaData, string $hoje): bool
    {
        return $ligado && $ultimaData !== $hoje;
    }

    /** Chamado pelo cron a cada execução; só faz o backup uma vez por dia. */
    public static function rotinaDiaria(): void
    {
        $hoje = date('Y-m-d');
        if (!self::precisaDeBackup(SystemConfig::getBooleanValue('bBackupAutomatico'), (string) SystemConfig::getValue('sUltimoBackupAutomatico'), $hoje)) {
            return;
        }
        // Marca antes: se o backup falhar, o cron não repete a cada 5 minutos o mesmo erro pesado.
        SystemConfig::setValue('sUltimoBackupAutomatico', $hoje);
        try {
            $trabalho = new BackupJob(self::PREFIXO_AUTOMATICO . date('Ymd-His'), (string) BackupType::GZSQL);
            if (!$trabalho->execute()) {
                throw new \RuntimeException('o backup não terminou');
            }
            $destino = self::guardar($trabalho);
            $apagados = self::podar((int) SystemConfig::getValue('iBackupRetencao'));
            SystemConfig::setValue('sUltimoBackupResultado', sprintf('%s ok %s (%d apagados)', date('Y-m-d H:i'), basename($destino), $apagados));
        } catch (\Throwable $e) {
            LoggerUtils::getAppLogger()->error('Backup automático falhou: ' . $e->getMessage());
            SystemConfig::setValue('sUltimoBackupResultado', sprintf('%s FALHOU: %s', date('Y-m-d H:i'), $e->getMessage()));
        }
    }
}
