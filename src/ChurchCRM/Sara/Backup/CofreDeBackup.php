<?php

namespace ChurchCRM\Sara\Backup;

use RuntimeException;

/**
 * Cifra e decifra o arquivo de backup com uma senha que só a igreja conhece.
 *
 * Formato: "EMZBK1\n" + sal (16) + 4 bytes do custo de memória em KiB + cabeçalho do fluxo (24)
 * + blocos de [4 bytes do tamanho do bloco cifrado + bloco cifrado]. A chave sai da senha por
 * Argon2id e cada bloco é autenticado (XChaCha20-Poly1305), então um arquivo adulterado,
 * truncado ou aberto com a senha errada é recusado em vez de gerar dados estragados.
 */
class CofreDeBackup
{
    public const EXTENSAO = 'enc';
    public const SENHA_MINIMA = 8;

    private const MAGICO = "EMZBK1\n";
    private const BLOCO = 1048576;
    private const TAMANHO_MAXIMO_DO_BLOCO = self::BLOCO + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
    private const CUSTO_DE_MEMORIA_KIB = 65536;
    private const PASSADAS = 3;

    public static function estaCifrado(string $arquivo): bool
    {
        $f = @fopen($arquivo, 'rb');
        if ($f === false) {
            return false;
        }
        $inicio = (string) fread($f, strlen(self::MAGICO));
        fclose($f);

        return hash_equals(self::MAGICO, $inicio);
    }

    public static function validarSenha(string $senha): void
    {
        if (mb_strlen($senha) < self::SENHA_MINIMA) {
            throw new RuntimeException(sprintf(gettext('A senha do backup precisa ter pelo menos %d caracteres.'), self::SENHA_MINIMA), 400);
        }
    }

    public static function cifrar(string $origem, string $destino, string $senha): void
    {
        self::validarSenha($senha);
        $entrada = self::abrir($origem, 'rb');
        $saida = self::abrir($destino, 'wb');

        try {
            $sal = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
            $chave = self::chave($senha, $sal, self::CUSTO_DE_MEMORIA_KIB);
            [$estado, $cabecalho] = sodium_crypto_secretstream_xchacha20poly1305_init_push($chave);
            sodium_memzero($chave);

            self::escrever($saida, self::MAGICO . $sal . pack('N', self::CUSTO_DE_MEMORIA_KIB) . $cabecalho);

            $atual = (string) fread($entrada, self::BLOCO);
            do {
                $proximo = (string) fread($entrada, self::BLOCO);
                $ultimo = $proximo === '' && feof($entrada);
                $tag = $ultimo ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
                $cifrado = sodium_crypto_secretstream_xchacha20poly1305_push($estado, $atual, '', $tag);
                self::escrever($saida, pack('N', strlen($cifrado)) . $cifrado);
                $atual = $proximo;
            } while (!$ultimo);
        } catch (\Throwable $e) {
            fclose($entrada);
            fclose($saida);
            @unlink($destino);

            throw $e;
        }

        fclose($entrada);
        fclose($saida);
    }

    public static function decifrar(string $origem, string $destino, string $senha): void
    {
        $entrada = self::abrir($origem, 'rb');
        $saida = self::abrir($destino, 'wb');

        try {
            $magico = (string) fread($entrada, strlen(self::MAGICO));
            if (!hash_equals(self::MAGICO, $magico)) {
                throw new RuntimeException(gettext('Este arquivo não é um backup cifrado do Emauz.'), 400);
            }
            $sal = (string) fread($entrada, SODIUM_CRYPTO_PWHASH_SALTBYTES);
            $memoria = unpack('N', (string) fread($entrada, 4))[1] ?? 0;
            $cabecalho = (string) fread($entrada, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if (strlen($sal) !== SODIUM_CRYPTO_PWHASH_SALTBYTES || strlen($cabecalho) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES || $memoria < 8192 || $memoria > 1048576) {
                throw new RuntimeException(gettext('O arquivo de backup está incompleto.'), 400);
            }

            $chave = self::chave($senha, $sal, $memoria);
            $estado = sodium_crypto_secretstream_xchacha20poly1305_init_pull($cabecalho, $chave);
            sodium_memzero($chave);

            $terminou = false;
            while (!$terminou) {
                $tamanho = (string) fread($entrada, 4);
                if (strlen($tamanho) !== 4) {
                    throw new RuntimeException(gettext('O arquivo de backup está incompleto.'), 400);
                }
                $n = unpack('N', $tamanho)[1];
                if ($n < SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES || $n > self::TAMANHO_MAXIMO_DO_BLOCO) {
                    throw new RuntimeException(gettext('O arquivo de backup está danificado.'), 400);
                }
                $bloco = (string) fread($entrada, $n);
                if (strlen($bloco) !== $n) {
                    throw new RuntimeException(gettext('O arquivo de backup está incompleto.'), 400);
                }
                $aberto = sodium_crypto_secretstream_xchacha20poly1305_pull($estado, $bloco);
                if ($aberto === false) {
                    throw new RuntimeException(gettext('Senha errada ou arquivo de backup danificado.'), 400);
                }
                self::escrever($saida, $aberto[0]);
                $terminou = $aberto[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
            }
        } catch (\Throwable $e) {
            fclose($entrada);
            fclose($saida);
            @unlink($destino);

            throw $e;
        }

        fclose($entrada);
        fclose($saida);
    }

    private static function chave(string $senha, string $sal, int $memoriaKib): string
    {
        return sodium_crypto_pwhash(
            SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES,
            $senha,
            $sal,
            self::PASSADAS,
            $memoriaKib * 1024,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
        );
    }

    /** @return resource */
    private static function abrir(string $caminho, string $modo)
    {
        $f = @fopen($caminho, $modo);
        if ($f === false) {
            throw new RuntimeException(gettext('Não foi possível abrir o arquivo de backup.'), 500);
        }

        return $f;
    }

    /** @param resource $f */
    private static function escrever($f, string $dados): void
    {
        if (fwrite($f, $dados) !== strlen($dados)) {
            throw new RuntimeException(gettext('Não foi possível gravar o arquivo de backup.'), 500);
        }
    }
}
