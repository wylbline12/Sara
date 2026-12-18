<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidas;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\RedeDeDiscipulado;

/**
 * Os números da Revisão de Vidas: até onde as pessoas chegam no funil, como cada edição se saiu
 * e quais redes trazem mais gente. Contam só os candidatos que o usuário pode ver.
 */
final class IndicadoresDaRevisaoService
{
    public function __construct(private readonly RevisaoDeVidasService $revisao = new RevisaoDeVidasService())
    {
    }

    /**
     * Quantas pessoas chegaram a cada etapa: quem está em "ficha" passou por todas as anteriores.
     * Quem desistiu conta até a etapa em que parou.
     *
     * @param list<string> $etapas a etapa atual de cada candidato
     *
     * @return array<string, int>
     */
    public static function alcancados(array $etapas): array
    {
        $ordem = array_flip(RevisaoDeVidasService::ETAPAS);
        $contagem = array_fill_keys(RevisaoDeVidasService::ETAPAS, 0);
        foreach ($etapas as $etapa) {
            if (!isset($ordem[$etapa])) {
                continue;
            }
            foreach (RevisaoDeVidasService::ETAPAS as $i => $nome) {
                if ($i <= $ordem[$etapa]) {
                    ++$contagem[$nome];
                }
            }
        }

        return $contagem;
    }

    /** Porcentagem inteira, ou null quando não há base. */
    public static function taxa(int $parte, int $todo): ?int
    {
        return $todo === 0 ? null : (int) round(100 * $parte / $todo);
    }

    /**
     * A qual rede cada pessoa pertence: a cabeça e todos abaixo dela apontam para a cabeça.
     *
     * @param array<int, list<int>> $filhos  discipulador => discípulos diretos
     * @param list<int>             $cabecas quem encabeça cada rede
     *
     * @return array<int, int> pessoa => cabeça
     */
    public static function redePorPessoa(array $filhos, array $cabecas): array
    {
        $mapa = [];
        foreach ($cabecas as $cabeca) {
            $mapa[$cabeca] = $cabeca;
            foreach (RedeDeDiscipulado::descendentes($filhos, $cabeca) as $pessoa) {
                $mapa[$pessoa] ??= $cabeca;
            }
        }

        return $mapa;
    }

    /**
     * As redes de quem olha: os discípulos diretos dele; para quem não tem discípulos (a
     * secretaria, o Master), os discípulos diretos do topo da rede.
     *
     * @param array<int, list<int>> $filhos
     * @param list<int>             $raizes
     *
     * @return list<int>
     */
    public static function cabecas(array $filhos, array $raizes, int $eu): array
    {
        if (($filhos[$eu] ?? []) !== []) {
            return $filhos[$eu];
        }
        $cabecas = [];
        foreach ($raizes as $raiz) {
            array_push($cabecas, ...($filhos[$raiz] ?? []));
        }

        return array_values(array_unique($cabecas));
    }

    /**
     * Uma linha por edição, da mais nova para a mais antiga.
     *
     * @return list<array{evento: RevisaoDeVidas, indicados: int, inscritos: int, chegaram: int, desistiram: int, conversao: ?int}>
     */
    public function porEdicao(): array
    {
        $porEvento = [];
        foreach (CandidatoDaRevisaoQuery::create()->find() as $c) {
            $porEvento[(int) $c->getRevisaoId()][] = $c;
        }
        $linhas = [];
        foreach ($this->revisao->eventos() as $evento) {
            $candidatos = $porEvento[(int) $evento->getId()] ?? [];
            $inscritos = count(array_filter($candidatos, static fn (CandidatoDaRevisao $c): bool => $c->getEtapa() === RevisaoDeVidasService::INSCRITO && !$c->getDesistiu()));
            $linhas[] = [
                'evento' => $evento,
                'indicados' => count($candidatos),
                'inscritos' => $inscritos,
                'chegaram' => count(array_filter($candidatos, static fn (CandidatoDaRevisao $c): bool => $c->getCheckinEm() !== null)),
                'desistiram' => count(array_filter($candidatos, static fn (CandidatoDaRevisao $c): bool => (bool) $c->getDesistiu())),
                'conversao' => self::taxa($inscritos, count($candidatos)),
            ];
        }
        usort($linhas, static fn (array $a, array $b): int => strcmp((string) $b['evento']->getInicio('Y-m-d'), (string) $a['evento']->getInicio('Y-m-d')));

        return $linhas;
    }

    /** @return list<CandidatoDaRevisao> */
    public function candidatos(RevisaoDeVidas $evento): array
    {
        return iterator_to_array(CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->find(), false);
    }

    /**
     * Indicados e inscritos de uma edição por rede de quem olha. A chave 0 junta quem é
     * acompanhado por quem olha ou por alguém fora das redes.
     *
     * @return array<int, array{indicados: int, inscritos: int}>
     */
    public function porRede(RevisaoDeVidas $evento, int $eu): array
    {
        $filhos = RedeDeDiscipulado::filhosDaIgreja(IgrejaContexto::id());
        $mapa = self::redePorPessoa($filhos, self::cabecas($filhos, RedeDeDiscipulado::raizes(IgrejaContexto::id()), $eu));
        $redes = [];
        foreach ($this->candidatos($evento) as $c) {
            $rede = $mapa[(int) $c->getLiderId()] ?? 0;
            $redes[$rede] ??= ['indicados' => 0, 'inscritos' => 0];
            ++$redes[$rede]['indicados'];
            if ($c->getEtapa() === RevisaoDeVidasService::INSCRITO && !$c->getDesistiu()) {
                ++$redes[$rede]['inscritos'];
            }
        }
        uasort($redes, static fn (array $a, array $b): int => [$b['inscritos'], $b['indicados']] <=> [$a['inscritos'], $a['indicados']]);

        return $redes;
    }
}
