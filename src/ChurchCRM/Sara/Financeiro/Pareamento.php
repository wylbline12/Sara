<?php

namespace ChurchCRM\Sara\Financeiro;

/**
 * Decide qual lançamento ou depósito do sistema corresponde a cada linha do extrato. O valor tem
 * de ser o mesmo, no mesmo sentido; a proximidade da data e as palavras em comum dão os pontos.
 * Cada lançamento entra em uma só sugestão: as melhores notas escolhem primeiro.
 */
final class Pareamento
{
    /** Nota mínima para virar sugestão. */
    public const MINIMO = 50;

    /** Até quantos dias de distância um candidato ainda aparece para escolha manual. */
    public const JANELA = 31;

    public const LANCAMENTO_PAGO = 'pago';
    public const LANCAMENTO_ABERTO = 'aberto';
    public const DEPOSITO = 'deposito';

    /**
     * Nota do par, ou null quando não pode ser o mesmo movimento.
     *
     * @param array{data: string, valor: float, descricao: string, documento: string} $item
     * @param array{tipo: string, data: string, valor: float, texto: string, documento: string} $candidato
     */
    public static function pontos(array $item, array $candidato): ?int
    {
        if (abs(round($item['valor'] - $candidato['valor'], 2)) >= 0.01) {
            return null;
        }
        $dias = self::dias($item['data'], $candidato['data']);
        if ($dias > self::JANELA) {
            return null;
        }
        // Conta paga casa pela data da baixa; conta em aberto pelo vencimento, que costuma
        // ficar alguns dias longe do débito; depósito é levado ao banco depois do culto.
        $pontos = match ($candidato['tipo']) {
            self::LANCAMENTO_ABERTO => 90 - 4 * $dias,
            self::DEPOSITO => 100 - 6 * $dias,
            default => 100 - 8 * $dias,
        };
        $documento = self::normalizar($candidato['documento']);
        if ($documento !== '' && ($documento === self::normalizar($item['documento']) || str_contains(self::normalizar($item['descricao']), $documento))) {
            $pontos += 30;
        }
        $descricao = ' ' . self::normalizar($item['descricao']) . ' ';
        $comuns = 0;
        foreach (array_unique(preg_split('/\s+/', self::normalizar($candidato['texto'])) ?: []) as $palavra) {
            if (strlen($palavra) >= 4 && !ctype_digit($palavra) && str_contains($descricao, ' ' . $palavra . ' ')) {
                $comuns++;
            }
        }

        return $pontos + min(30, 15 * $comuns);
    }

    /**
     * Candidatos de uma linha do extrato, do mais provável ao menos.
     *
     * @param array{data: string, valor: float, descricao: string, documento: string} $item
     * @param array<string, array{tipo: string, data: string, valor: float, texto: string, documento: string}> $candidatos por chave
     *
     * @return array<string, int> chave => pontos
     */
    public static function candidatosDe(array $item, array $candidatos): array
    {
        $lista = [];
        foreach ($candidatos as $chave => $candidato) {
            $pontos = self::pontos($item, $candidato);
            if ($pontos !== null) {
                $lista[$chave] = $pontos;
            }
        }
        arsort($lista);

        return $lista;
    }

    /**
     * Uma sugestão por linha, sem repetir candidato: os pares de nota maior são escolhidos antes.
     *
     * @param array<int, array{data: string, valor: float, descricao: string, documento: string}> $itens por id
     * @param array<string, array{tipo: string, data: string, valor: float, texto: string, documento: string}> $candidatos por chave
     *
     * @return array<int, string> id da linha => chave do candidato
     */
    public static function sugerir(array $itens, array $candidatos): array
    {
        $pares = [];
        foreach ($itens as $id => $item) {
            foreach (self::candidatosDe($item, $candidatos) as $chave => $pontos) {
                if ($pontos >= self::MINIMO) {
                    $pares[] = [$pontos, self::dias($item['data'], $candidatos[$chave]['data']), $id, (string) $chave];
                }
            }
        }
        usort($pares, static fn (array $a, array $b): int => [$b[0], $a[1], $a[2], $a[3]] <=> [$a[0], $b[1], $b[2], $b[3]]);
        $sugestoes = [];
        $usados = [];
        foreach ($pares as [, , $id, $chave]) {
            if (isset($sugestoes[$id]) || isset($usados[$chave])) {
                continue;
            }
            $sugestoes[$id] = $chave;
            $usados[$chave] = true;
        }
        ksort($sugestoes);

        return $sugestoes;
    }

    /** A forma de pagamento que a descrição do banco indica. */
    public static function forma(string $descricao): string
    {
        $texto = ' ' . self::normalizar($descricao) . ' ';

        return match (true) {
            str_contains($texto, ' pix') => 'pix',
            str_contains($texto, 'boleto') || str_contains($texto, 'pagto titulo') || str_contains($texto, 'pag titulo') => 'boleto',
            str_contains($texto, 'deb aut') || str_contains($texto, 'debito automatico') || str_contains($texto, 'debito em conta') => 'debito',
            str_contains($texto, 'cartao') || str_contains($texto, ' elo ') || str_contains($texto, ' visa') || str_contains($texto, 'mastercard') => 'cartao',
            str_contains($texto, ' ted ') || str_contains($texto, ' doc ') || str_contains($texto, 'transf') => 'transferencia',
            str_contains($texto, 'saque') || str_contains($texto, 'deposito em dinheiro') => 'dinheiro',
            default => 'outro',
        };
    }

    public static function dias(string $a, string $b): int
    {
        return (int) abs((new \DateTimeImmutable($a))->diff(new \DateTimeImmutable($b))->days);
    }

    private static function normalizar(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $sem = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $sem === false ? $texto : $sem));
    }
}
