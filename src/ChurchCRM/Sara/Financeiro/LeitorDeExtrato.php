<?php

namespace ChurchCRM\Sara\Financeiro;

/**
 * Lê o extrato que o banco exporta: OFX (o padrão dos bancos brasileiros, SGML ou XML) ou uma
 * planilha CSV com data, descrição e valor (ou colunas separadas de crédito e débito).
 * Valor positivo é dinheiro que entrou na conta; negativo, dinheiro que saiu.
 */
final class LeitorDeExtrato
{
    public const MAXIMO_DE_LINHAS = 5000;

    /**
     * @return array{
     *     formato: string,
     *     banco: string,
     *     conta: string,
     *     inicio: ?string,
     *     fim: ?string,
     *     saldo: ?float,
     *     itens: list<array{data: string, valor: float, descricao: string, documento: string, fitid: string}>
     * }
     *
     * @throws \InvalidArgumentException com a mensagem para quem enviou o arquivo
     */
    public static function ler(string $conteudo): array
    {
        $conteudo = self::emUtf8($conteudo);
        if (trim($conteudo) === '') {
            throw new \InvalidArgumentException(gettext('O arquivo está vazio.'));
        }
        $extrato = preg_match('/OFXHEADER|<OFX>/i', $conteudo) === 1 ? self::ofx($conteudo) : self::csv($conteudo);
        if ($extrato['itens'] === []) {
            throw new \InvalidArgumentException(gettext('Nenhuma transação encontrada no arquivo.'));
        }
        if (count($extrato['itens']) > self::MAXIMO_DE_LINHAS) {
            throw new \InvalidArgumentException(sprintf(gettext('O arquivo tem mais de %d transações. Exporte um período menor.'), self::MAXIMO_DE_LINHAS));
        }
        $datas = array_column($extrato['itens'], 'data');
        $extrato['inicio'] ??= min($datas);
        $extrato['fim'] ??= max($datas);
        if ($extrato['inicio'] > min($datas)) {
            $extrato['inicio'] = min($datas);
        }
        if ($extrato['fim'] < max($datas)) {
            $extrato['fim'] = max($datas);
        }

        return $extrato;
    }

    /** @return array{formato: string, banco: string, conta: string, inicio: ?string, fim: ?string, saldo: ?float, itens: list<array{data: string, valor: float, descricao: string, documento: string, fitid: string}>} */
    public static function ofx(string $conteudo): array
    {
        $itens = [];
        preg_match_all('~<STMTTRN>(.*?)(?=</STMTTRN>|<STMTTRN>|</BANKTRANLIST>|$)~is', $conteudo, $blocos);
        foreach ($blocos[1] as $bloco) {
            $data = self::dataOfx(self::tag($bloco, 'DTPOSTED'));
            $valor = self::valor(self::tag($bloco, 'TRNAMT'));
            if ($data === null || $valor === null || $valor == 0.0) {
                continue;
            }
            $nome = self::tag($bloco, 'NAME');
            $memo = self::tag($bloco, 'MEMO');
            $descricao = $nome === '' || stripos($memo, $nome) !== false ? $memo : ($memo === '' || stripos($nome, $memo) !== false ? $nome : $nome . ' - ' . $memo);
            $itens[] = [
                'data' => $data,
                'valor' => $valor,
                'descricao' => self::texto($descricao, 255),
                'documento' => self::texto(self::tag($bloco, 'CHECKNUM') ?: self::tag($bloco, 'REFNUM'), 60),
                'fitid' => self::texto(self::tag($bloco, 'FITID'), 100),
            ];
        }
        $saldo = null;
        if (preg_match('~<LEDGERBAL>(.*?)(?:</LEDGERBAL>|<AVAILBAL>|$)~is', $conteudo, $m) === 1) {
            $saldo = self::valor(self::tag($m[1], 'BALAMT'));
        }

        return [
            'formato' => 'ofx',
            'banco' => self::texto(self::tag($conteudo, 'ORG') ?: self::tag($conteudo, 'BANKID'), 60),
            'conta' => self::texto(self::tag($conteudo, 'ACCTID'), 40),
            'inicio' => self::dataOfx(self::tag($conteudo, 'DTSTART')),
            'fim' => self::dataOfx(self::tag($conteudo, 'DTEND')),
            'saldo' => $saldo,
            'itens' => $itens,
        ];
    }

    /** @return array{formato: string, banco: string, conta: string, inicio: ?string, fim: ?string, saldo: ?float, itens: list<array{data: string, valor: float, descricao: string, documento: string, fitid: string}>} */
    public static function csv(string $conteudo): array
    {
        $linhas = preg_split('/\r\n|\r|\n/', $conteudo) ?: [];
        $separador = self::separador(array_slice($linhas, 0, 20));
        $tabela = [];
        foreach ($linhas as $linha) {
            if (trim($linha) !== '') {
                $tabela[] = array_map('trim', str_getcsv($linha, $separador, '"', ''));
            }
        }
        [$colunas, $inicio] = self::colunas($tabela);
        if ($colunas === null) {
            throw new \InvalidArgumentException(gettext('Não encontrei as colunas de data e valor. A planilha precisa ter uma coluna Data e uma coluna Valor (ou Crédito e Débito).'));
        }
        $itens = [];
        foreach (array_slice($tabela, $inicio) as $celulas) {
            $data = self::data($celulas[$colunas['data']] ?? '');
            if ($data === null) {
                continue;
            }
            $descricao = isset($colunas['descricao']) ? (string) ($celulas[$colunas['descricao']] ?? '') : '';
            if (preg_match('/^\s*(saldo|s\s*a\s*l\s*d\s*o)\b/iu', self::semAcento($descricao)) === 1) {
                continue;
            }
            if (isset($colunas['valor'])) {
                $valor = self::valor($celulas[$colunas['valor']] ?? '');
                $natureza = isset($colunas['natureza']) ? strtoupper(substr(self::semAcento((string) ($celulas[$colunas['natureza']] ?? '')), 0, 1)) : '';
                if ($valor !== null && ($natureza === 'D' || $natureza === 'S')) {
                    $valor = -abs($valor);
                } elseif ($valor !== null && ($natureza === 'C' || $natureza === 'E')) {
                    $valor = abs($valor);
                }
            } else {
                $credito = self::valor($celulas[$colunas['credito']] ?? '');
                $debito = self::valor($celulas[$colunas['debito']] ?? '');
                $valor = $credito === null && $debito === null ? null : round(abs($credito ?? 0.0) - abs($debito ?? 0.0), 2);
            }
            if ($valor === null || $valor == 0.0) {
                continue;
            }
            $itens[] = [
                'data' => $data,
                'valor' => $valor,
                'descricao' => self::texto($descricao, 255),
                'documento' => isset($colunas['documento']) ? self::texto((string) ($celulas[$colunas['documento']] ?? ''), 60) : '',
                'fitid' => '',
            ];
        }

        return ['formato' => 'csv', 'banco' => '', 'conta' => '', 'inicio' => null, 'fim' => null, 'saldo' => null, 'itens' => $itens];
    }

    /**
     * Lê "1.234,56", "-1234.56", "R$ 1.234,56 D", "(1.234,56)" e "1.234,56-". Devolve null se não
     * for um valor.
     */
    public static function valor(string $texto): ?float
    {
        $t = str_replace(["\u{00A0}", ' ', 'R$', 'r$'], '', trim($texto));
        $negativo = false;
        if (preg_match('/^\((.*)\)$/', $t, $m) === 1) {
            $negativo = true;
            $t = $m[1];
        }
        if (preg_match('/^(.*?)([DC])$/i', $t, $m) === 1) {
            $negativo = $negativo || strtoupper($m[2]) === 'D';
            $t = $m[1];
        }
        if (str_starts_with($t, '-') || str_ends_with($t, '-')) {
            $negativo = !$negativo;
            $t = trim($t, '-');
        }
        $t = ltrim($t, '+');
        if (preg_match('/^\d[\d.,]*$/', $t) !== 1) {
            return null;
        }
        $virgula = strrpos($t, ',');
        $ponto = strrpos($t, '.');
        if ($virgula !== false && $ponto !== false) {
            $decimal = $virgula > $ponto ? ',' : '.';
            $t = str_replace($decimal === ',' ? '.' : ',', '', $t);
            $t = str_replace(',', '.', $t);
        } elseif ($virgula !== false || $ponto !== false) {
            $sinal = $virgula !== false ? ',' : '.';
            $partes = explode($sinal, $t);
            $ultima = end($partes);
            if (count($partes) === 2 && strlen($ultima) <= 2) {
                $t = $partes[0] . '.' . $ultima;
            } elseif (strlen($ultima) === 3) {
                $t = implode('', $partes);
            } else {
                return null;
            }
        }
        if (preg_match('/^\d+(\.\d{1,2})?$/', $t) !== 1) {
            return null;
        }
        $valor = round((float) $t, 2);

        return $negativo ? -$valor : $valor;
    }

    /** Data em dd/mm/aaaa, dd/mm/aa, dd-mm-aaaa, dd.mm.aaaa ou aaaa-mm-dd, com ou sem hora. Devolve ISO. */
    public static function data(string $texto): ?string
    {
        $t = trim($texto);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $t, $m) === 1) {
            [$ano, $mes, $dia] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('~^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{2}|\d{4})(?:\D|$)~', $t, $m) === 1) {
            [$dia, $mes, $ano] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            if ($ano < 100) {
                $ano += 2000;
            }
        } else {
            return null;
        }

        return checkdate($mes, $dia, $ano) ? sprintf('%04d-%02d-%02d', $ano, $mes, $dia) : null;
    }

    private static function dataOfx(string $texto): ?string
    {
        if (preg_match('/^(\d{4})(\d{2})(\d{2})/', $texto, $m) !== 1) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? sprintf('%s-%s-%s', $m[1], $m[2], $m[3]) : null;
    }

    private static function tag(string $texto, string $tag): string
    {
        return preg_match('~<' . $tag . '>\s*([^<\r\n]*)~i', $texto, $m) === 1 ? html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_XML1, 'UTF-8') : '';
    }

    /** @param list<string> $linhas */
    private static function separador(array $linhas): string
    {
        $melhor = ';';
        $maior = 0;
        foreach ([';', "\t", ',', '|'] as $candidato) {
            $total = 0;
            foreach ($linhas as $linha) {
                $total += count(str_getcsv($linha, $candidato, '"', '')) - 1;
            }
            if ($total > $maior) {
                $maior = $total;
                $melhor = $candidato;
            }
        }

        return $melhor;
    }

    /**
     * Acha a linha de cabeçalho e as colunas. Sem cabeçalho, usa a primeira linha com data e valor.
     *
     * @param list<list<string>> $tabela
     *
     * @return array{0: ?array<string, int>, 1: int}
     */
    private static function colunas(array $tabela): array
    {
        $padroes = [
            'data' => '/^(data|dt|date)\b/',
            'descricao' => '/(historico|descricao|lancamento|detalhe|memo|description|estabelecimento)/',
            'documento' => '/(documento|^doc\b|^n[o.]?\s*doc|referencia|^numero)/',
            'credito' => '/(credito|entrada)/',
            'debito' => '/(debito|saida)/',
            'natureza' => '/^(tipo|natureza|d\/c|c\/d|deb\/cred)$/',
            'valor' => '/^(valor|vlr|amount|quantia|montante)/',
        ];
        foreach (array_slice($tabela, 0, 30, true) as $indice => $celulas) {
            $achadas = [];
            foreach ($celulas as $coluna => $celula) {
                $nome = self::semAcento($celula);
                if ($nome === '' || str_contains($nome, 'saldo')) {
                    continue;
                }
                foreach ($padroes as $campo => $padrao) {
                    if (!isset($achadas[$campo]) && preg_match($padrao, $nome) === 1) {
                        $achadas[$campo] = $coluna;
                        break;
                    }
                }
            }
            if (isset($achadas['data']) && (isset($achadas['valor']) || (isset($achadas['credito']) && isset($achadas['debito'])))) {
                if (isset($achadas['valor'])) {
                    unset($achadas['credito'], $achadas['debito']);
                }

                return [$achadas, $indice + 1];
            }
        }
        foreach (array_slice($tabela, 0, 30, true) as $indice => $celulas) {
            $data = null;
            $valor = null;
            $descricao = null;
            foreach ($celulas as $coluna => $celula) {
                if ($data === null && self::data($celula) !== null) {
                    $data = $coluna;
                } elseif ($coluna !== $data && self::valor($celula) !== null) {
                    $valor = $coluna;
                } elseif ($descricao === null && preg_match('/\pL/u', $celula) === 1) {
                    $descricao = $coluna;
                }
            }
            if ($data !== null && $valor !== null) {
                return [array_filter(['data' => $data, 'valor' => $valor, 'descricao' => $descricao], static fn ($c) => $c !== null), $indice];
            }
        }

        return [null, 0];
    }

    private static function emUtf8(string $conteudo): string
    {
        if (str_starts_with($conteudo, "\xEF\xBB\xBF")) {
            $conteudo = substr($conteudo, 3);
        }

        return mb_check_encoding($conteudo, 'UTF-8') ? $conteudo : mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
    }

    private static function texto(string $texto, int $tamanho): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $texto)), 0, $tamanho);
    }

    private static function semAcento(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $sem = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return $sem === false ? $texto : $sem;
    }
}
