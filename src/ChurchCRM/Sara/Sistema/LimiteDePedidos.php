<?php

namespace ChurchCRM\Sara\Sistema;

/**
 * Conta pedidos por chave (o endereço do visitante) em arquivos, sem tocar no banco:
 * um pedido barrado não abre conexão com o MySQL, que a Hostinger limita.
 *
 * Cada balde e chave tem um arquivo com o início da janela e o total de pedidos nela.
 * A janela começa no primeiro pedido e dura `janela` segundos; um pedido barrado não
 * estica a janela. A trava do arquivo (flock) vale entre todos os processos
 * PHP; por isso a contagem não usa o APCu, que na Hostinger pode estar dividido em
 * grupos de processos com memórias separadas e deixaria passar várias vezes o limite.
 *
 * Qualquer falha de leitura ou gravação deixa o pedido passar: o limite protege contra
 * abuso, e um disco cheio não pode tirar o site do ar.
 */
final class LimiteDePedidos
{
    /** Arquivos sem uso há mais tempo que isso são apagados de vez em quando. */
    private const IDADE_PARA_LIMPAR = 3600;
    private const CHANCE_DE_LIMPAR = 500;

    public function __construct(private readonly string $pasta)
    {
    }

    /**
     * Conta um pedido, se a chave ainda está dentro do limite.
     *
     * @return array{espera: int, primeiraRecusa: bool} espera 0 quando o pedido passa; senão, os
     *                                                   segundos até a janela acabar. primeiraRecusa
     *                                                   marca só a primeira recusa da janela.
     */
    public function contar(string $balde, string $chave, int $limite, int $janela, ?int $agora = null): array
    {
        $passa = ['espera' => 0, 'primeiraRecusa' => false];
        if ($limite < 1 || $janela < 1 || !self::prepararPasta($this->pasta)) {
            return $passa;
        }
        $agora ??= time();
        $arquivo = $this->pasta . '/' . preg_replace('/[^a-z0-9-]/', '', $balde) . '-' . substr(hash('sha256', $chave), 0, 32) . '.cnt';
        $alca = @fopen($arquivo, 'c+');
        if ($alca === false) {
            return $passa;
        }
        try {
            if (!flock($alca, LOCK_EX)) {
                return $passa;
            }
            $partes = explode(' ', trim((string) stream_get_contents($alca)));
            $inicio = (int) ($partes[0] ?? 0);
            $pedidos = (int) ($partes[1] ?? 0);
            if ($inicio <= 0 || $inicio + $janela <= $agora || $inicio > $agora) {
                $inicio = $agora;
                $pedidos = 0;
            }
            $recusa = $pedidos >= $limite;
            if (!$recusa || $pedidos === $limite) {
                ftruncate($alca, 0);
                rewind($alca);
                fwrite($alca, $inicio . ' ' . ($pedidos + 1));
                fflush($alca);
            }
            if (!$recusa) {
                return $passa;
            }

            return ['espera' => max(1, $inicio + $janela - $agora), 'primeiraRecusa' => $pedidos === $limite];
        } finally {
            flock($alca, LOCK_UN);
            fclose($alca);
            if (random_int(1, self::CHANCE_DE_LIMPAR) === 1) {
                $this->limpar($agora);
            }
        }
    }

    public function limpar(int $agora): void
    {
        foreach (glob($this->pasta . '/*.cnt') ?: [] as $arquivo) {
            $mudou = @filemtime($arquivo);
            if ($mudou !== false && $mudou < $agora - self::IDADE_PARA_LIMPAR) {
                @unlink($arquivo);
            }
        }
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
}
