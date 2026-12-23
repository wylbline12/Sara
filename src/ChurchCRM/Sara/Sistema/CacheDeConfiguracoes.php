<?php

namespace ChurchCRM\Sara\Sistema;

use ChurchCRM\dto\SystemURLs;

/**
 * Guarda as linhas de config_cfg entre um pedido e outro, para o painel não ler
 * a tabela inteira do banco a cada página.
 *
 * Usa o APCu quando o PHP tem a extensão ligada e, sem ela, um arquivo fora do site.
 * O que vale é a "geração" gravada num arquivo ao lado: toda gravação em config_cfg
 * troca a geração, e uma cópia guardada com outra geração é descartada. A geração
 * fica em arquivo, e não no APCu, porque a Hostinger pode ter mais de um grupo de
 * processos PHP ao mesmo tempo, cada um com a sua memória do APCu.
 */
final class CacheDeConfiguracoes
{
    /** Teto de vida de uma cópia, para o caso de alguma gravação escapar da invalidação. */
    public const VALIDADE_EM_SEGUNDOS = 600;

    private static ?string $escopo = null;
    private static string $versao = '';
    private static ?string $pasta = null;
    private static bool $apcu = false;
    private static bool $revalidarNoFim = false;

    public static function configurar(string $banco, string $versao, ?string $pasta = null, ?bool $apcu = null): void
    {
        self::$escopo = substr(hash('sha256', rtrim(SystemURLs::getDocumentRoot(), '/') . '|' . $banco), 0, 16);
        self::$versao = $versao;
        self::$pasta = $pasta;
        self::$apcu = $apcu ?? (function_exists('apcu_enabled') && apcu_enabled());
    }

    /**
     * @return array<string, string|null>|null nome => valor, ou null quando não há cópia válida
     */
    public static function ler(): ?array
    {
        $geracao = self::geracaoGravada();
        if ($geracao === null) {
            return null;
        }
        $entrada = self::$apcu ? apcu_fetch(self::chave()) : self::lerArquivo();
        if (
            !is_array($entrada)
            || ($entrada['geracao'] ?? null) !== $geracao
            || ($entrada['versao'] ?? null) !== self::$versao
            || !is_int($entrada['em'] ?? null)
            || $entrada['em'] < time() - self::VALIDADE_EM_SEGUNDOS
            || !is_array($entrada['valores'] ?? null)
        ) {
            return null;
        }

        return $entrada['valores'];
    }

    /**
     * A geração atual, criada se ainda não existir. Leia antes de consultar o banco e
     * passe a guardar(): se alguém gravar no meio, a cópia nasce velha e é descartada.
     */
    public static function geracao(): ?string
    {
        $geracao = self::geracaoGravada();
        if ($geracao !== null) {
            return $geracao;
        }
        self::novaGeracao();

        return self::geracaoGravada();
    }

    /**
     * @param array<string, string|null> $valores
     */
    public static function guardar(array $valores, ?string $geracao): void
    {
        if ($geracao === null || self::$escopo === null) {
            return;
        }
        $entrada = ['geracao' => $geracao, 'versao' => self::$versao, 'em' => time(), 'valores' => $valores];
        if (self::$apcu) {
            apcu_store(self::chave(), $entrada, self::VALIDADE_EM_SEGUNDOS);

            return;
        }
        $pasta = self::pasta();
        if ($pasta !== null) {
            self::gravar($pasta . '/config-' . self::$escopo . '.json', json_encode($entrada, JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * Chamado a cada gravação em config_cfg. Repete no fim do pedido porque a gravação
     * pode estar numa transação: outro pedido que leia o banco antes do commit guardaria
     * o valor antigo com a geração nova.
     */
    public static function invalidar(): void
    {
        if (self::$escopo === null) {
            return;
        }
        self::novaGeracao();
        if (!self::$revalidarNoFim) {
            self::$revalidarNoFim = true;
            register_shutdown_function(static function (): void {
                self::$revalidarNoFim = false;
                self::novaGeracao();
            });
        }
    }

    private static function novaGeracao(): void
    {
        $pasta = self::pasta();
        if ($pasta === null) {
            return;
        }
        $arquivo = $pasta . '/config-' . self::$escopo . '.geracao';
        if (!self::gravar($arquivo, bin2hex(random_bytes(8)))) {
            // Sem geração não há cópia válida: ler() volta ao banco.
            @unlink($arquivo);
        }
        if (self::$apcu) {
            apcu_delete(self::chave());
        }
    }

    private static function geracaoGravada(): ?string
    {
        $pasta = self::pasta();
        if ($pasta === null) {
            return null;
        }
        $geracao = @file_get_contents($pasta . '/config-' . self::$escopo . '.geracao');

        return is_string($geracao) && preg_match('/^[0-9a-f]{16}$/', $geracao) === 1 ? $geracao : null;
    }

    private static function lerArquivo(): ?array
    {
        $conteudo = @file_get_contents(self::pasta() . '/config-' . self::$escopo . '.json');
        if (!is_string($conteudo)) {
            return null;
        }
        $entrada = json_decode($conteudo, true);

        return is_array($entrada) ? $entrada : null;
    }

    private static function chave(): string
    {
        return 'sara.config.' . self::$escopo;
    }

    /** Fora do site, ao lado dos backups; sem permissão ali, na pasta temporária do PHP. */
    private static function pasta(): ?string
    {
        if (self::$escopo === null) {
            return null;
        }
        if (self::$pasta !== null) {
            return self::prepararPasta(self::$pasta) ? self::$pasta : null;
        }
        $candidatas = [
            dirname(rtrim(SystemURLs::getDocumentRoot(), '/')) . '/emauz-cache',
            rtrim(sys_get_temp_dir(), '/') . '/emauz-cache-' . self::$escopo,
        ];
        foreach ($candidatas as $candidata) {
            if (self::prepararPasta($candidata)) {
                self::$pasta = $candidata;

                return $candidata;
            }
        }

        return null;
    }

    private static function prepararPasta(string $pasta): bool
    {
        if (!is_dir($pasta) && !@mkdir($pasta, 0700, true) && !is_dir($pasta)) {
            return false;
        }
        if (!is_writable($pasta)) {
            return false;
        }
        if (!is_file($pasta . '/.htaccess')) {
            @file_put_contents($pasta . '/.htaccess', "Require all denied\n");
        }

        return true;
    }

    /** Grava num temporário e renomeia, para nenhum pedido ler um arquivo pela metade. */
    private static function gravar(string $arquivo, string|false $conteudo): bool
    {
        if ($conteudo === false) {
            return false;
        }
        $temporario = $arquivo . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporario, $conteudo) === false) {
            return false;
        }
        @chmod($temporario, 0600);
        if (!@rename($temporario, $arquivo)) {
            @unlink($temporario);

            return false;
        }

        return true;
    }
}
