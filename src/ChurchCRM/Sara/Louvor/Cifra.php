<?php

namespace ChurchCRM\Sara\Louvor;

/**
 * Cifra de uma música: acordes numa linha acima da letra (como no Cifra Club) ou entre colchetes
 * no meio da letra ("[G]Grande é o [D]Senhor"). Transpõe para outro tom sem desalinhar a letra.
 */
final class Cifra
{
    private const SUSTENIDOS = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];

    private const BEMOIS = ['C', 'Db', 'D', 'Eb', 'E', 'F', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'];

    /** Tons que se escrevem com bemol. */
    private const TONS_COM_BEMOL = ['F', 'Bb', 'Eb', 'Ab', 'Db', 'Dm', 'Gm', 'Cm', 'Fm', 'Bbm', 'Ebm'];

    private const ACORDE = '/^([A-G])([#b]?)([^\s\/]*)(?:\/([A-G])([#b]?))?$/';

    /** Tom como a pessoa digita ("g", "Bb", "f#m"), ou vazio se não for um tom. */
    public static function normalizarTom(string $tom): string
    {
        $tom = trim($tom);
        if (preg_match('/^([a-gA-G])([#b]?)(m?)$/', $tom, $m) !== 1) {
            return '';
        }

        return strtoupper($m[1]) . $m[2] . $m[3];
    }

    public static function ehMenor(string $tom): bool
    {
        return str_ends_with(self::normalizarTom($tom), 'm');
    }

    /** Os 12 tons, maiores ou menores como o tom de referência. @return list<string> */
    public static function tons(string $referencia = 'C'): array
    {
        $menor = self::ehMenor($referencia);

        return array_map(
            static fn (string $sus, string $bem): string => (in_array($bem . ($menor ? 'm' : ''), self::TONS_COM_BEMOL, true) && $bem !== $sus ? $bem : $sus) . ($menor ? 'm' : ''),
            self::SUSTENIDOS,
            self::BEMOIS
        );
    }

    /** Distância em semitons de um tom para outro (0 a 11), ou null se algum não for tom. */
    public static function distancia(string $de, string $para): ?int
    {
        $a = self::indice(self::normalizarTom($de));
        $b = self::indice(self::normalizarTom($para));

        return $a === null || $b === null ? null : ($b - $a + 12) % 12;
    }

    public static function ehAcorde(string $texto): bool
    {
        return preg_match(self::ACORDE, $texto) === 1 && preg_match('/^[A-G][#b]?(?:m|maj|min|dim|aug|sus|add|[0-9()+\-º°M#b])*(?:\/[A-G][#b]?)?$/', $texto) === 1;
    }

    /** Uma linha só de acordes (e espaços), que fica acima da letra. */
    public static function ehLinhaDeAcordes(string $linha): bool
    {
        $partes = preg_split('/\s+/', trim($linha), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (isset($partes[0]) && str_ends_with($partes[0], ':') && mb_strlen($partes[0]) <= 20) {
            array_shift($partes);
        }
        if ($partes === []) {
            return false;
        }
        foreach ($partes as $parte) {
            if (!self::ehAcorde($parte) && !in_array($parte, ['|', '/', '-', 'x2', '(x2)', '%'], true)) {
                return false;
            }
        }

        return true;
    }

    public static function transporAcorde(string $acorde, int $semitons, bool $bemol = false): string
    {
        if (preg_match(self::ACORDE, $acorde, $m) !== 1) {
            return $acorde;
        }
        $nota = static function (string $letra, string $acidente) use ($semitons, $bemol): string {
            $indice = self::indice($letra . $acidente) ?? 0;

            return ($bemol ? self::BEMOIS : self::SUSTENIDOS)[($indice + $semitons % 12 + 12) % 12];
        };
        $resultado = $nota($m[1], $m[2]) . $m[3];
        if (($m[4] ?? '') !== '') {
            $resultado .= '/' . $nota($m[4], $m[5] ?? '');
        }

        return $resultado;
    }

    /**
     * A cifra transposta de um tom para outro. Nas linhas de acordes, cada acorde fica na mesma
     * coluna; se o novo nome é mais comprido, empurra o próximo só o necessário.
     */
    public static function transpor(string $cifra, string $de, string $para): string
    {
        $semitons = self::distancia($de, $para);
        if ($semitons === null || $semitons === 0) {
            return $cifra;
        }
        $bemol = in_array(self::normalizarTom($para), self::TONS_COM_BEMOL, true);
        $linhas = preg_split('/\R/u', $cifra) ?: [];
        foreach ($linhas as &$linha) {
            if (self::ehLinhaDeAcordes($linha)) {
                $linha = self::transporLinha($linha, $semitons, $bemol);
            } else {
                $linha = (string) preg_replace_callback('/\[([^\]\s]+)\]/', static fn (array $m): string => '[' . (self::ehAcorde($m[1]) ? self::transporAcorde($m[1], $semitons, $bemol) : $m[1]) . ']', $linha);
            }
        }

        return implode("\n", $linhas);
    }

    /**
     * Linhas para mostrar: cada uma diz se é de acordes, e a letra vem em pedaços de texto e de
     * acorde (os acordes entre colchetes).
     *
     * @return list<array{acordes: bool, partes: list<array{acorde: bool, texto: string}>}>
     */
    public static function linhas(string $cifra): array
    {
        $resultado = [];
        foreach (preg_split('/\R/u', rtrim($cifra)) ?: [] as $linha) {
            if (self::ehLinhaDeAcordes($linha)) {
                $resultado[] = ['acordes' => true, 'partes' => [['acorde' => true, 'texto' => rtrim($linha)]]];
                continue;
            }
            $partes = [];
            foreach (preg_split('/(\[[^\]\s]+\])/', $linha, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $pedaco) {
                $acorde = preg_match('/^\[([^\]\s]+)\]$/', $pedaco, $m) === 1 && self::ehAcorde($m[1]);
                $partes[] = ['acorde' => $acorde, 'texto' => $acorde ? $m[1] : $pedaco];
            }
            $resultado[] = ['acordes' => false, 'partes' => $partes];
        }

        return $resultado;
    }

    private static function transporLinha(string $linha, int $semitons, bool $bemol): string
    {
        $saida = '';
        preg_match_all('/\S+/', $linha, $achados, PREG_OFFSET_CAPTURE);
        foreach ($achados[0] as [$token, $coluna]) {
            $novo = self::ehAcorde($token) ? self::transporAcorde($token, $semitons, $bemol) : $token;
            $inicio = max($coluna, $saida === '' ? 0 : strlen($saida) + 1);
            $saida = str_pad($saida, $inicio) . $novo;
        }

        return $saida;
    }

    private static function indice(string $nota): ?int
    {
        $nota = rtrim($nota, 'm');
        $i = array_search($nota, self::SUSTENIDOS, true);
        if ($i === false) {
            $i = array_search($nota, self::BEMOIS, true);
        }

        return $i === false ? null : (int) $i;
    }
}
