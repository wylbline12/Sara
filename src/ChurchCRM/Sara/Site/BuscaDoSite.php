<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\PaginaQuery;
use ChurchCRM\model\ChurchCRM\SermaoQuery;
use ChurchCRM\Sara\Busca\TermosDeBusca;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\DateTimeUtils;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Busca pública do site: só o que um visitante já pode ver (páginas e posts publicados, pregações
 * publicadas e eventos das agendas públicas). Cada palavra precisa aparecer no item.
 */
final class BuscaDoSite
{
    public const MINIMO = 2;
    private const POR_GRUPO = 8;

    public function __construct(private readonly SiteService $site = new SiteService())
    {
    }

    /** @return list<string> palavras com ao menos dois caracteres, no máximo cinco */
    public static function palavras(string $busca): array
    {
        return array_values(array_filter(
            TermosDeBusca::palavras(mb_substr($busca, 0, 100)),
            static fn (string $palavra): bool => mb_strlen($palavra) >= self::MINIMO
        ));
    }

    /**
     * @return list<array{chave: string, titulo: string, itens: list<array{titulo: string, url: string, resumo: string, data: string}>}>
     */
    public function buscar(int $igrejaId, string $busca): array
    {
        $palavras = self::palavras($busca);
        if ($palavras === []) {
            return [];
        }

        $grupos = [
            ['chave' => 'paginas', 'titulo' => gettext('Páginas'), 'itens' => $this->paginas($igrejaId, $palavras, SiteService::PAGINA)],
            ['chave' => 'posts', 'titulo' => gettext('Blog'), 'itens' => $this->paginas($igrejaId, $palavras, SiteService::POST)],
            ['chave' => 'pregacoes', 'titulo' => gettext('Pregações'), 'itens' => $this->pregacoes($igrejaId, $palavras)],
            ['chave' => 'eventos', 'titulo' => gettext('Agenda'), 'itens' => $this->eventos($igrejaId, $palavras)],
        ];

        return array_values(array_filter($grupos, static fn (array $grupo): bool => $grupo['itens'] !== []));
    }

    /** @param list<string> $palavras */
    private function paginas(int $igrejaId, array $palavras, string $tipo): array
    {
        $consulta = PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByTipo($tipo)
            ->filterByStatus(SiteService::PUBLICADA);
        foreach ($palavras as $i => $palavra) {
            $like = TermosDeBusca::like($palavra);
            $campos = [];
            foreach (['Titulo', 'Resumo', 'SeoDescricao', 'Blocos'] as $campo) {
                $consulta->condition("{$campo}{$i}", "Pagina.{$campo} LIKE ?", $like, \PDO::PARAM_STR);
                $campos[] = "{$campo}{$i}";
            }
            $consulta->where($campos, Criteria::LOGICAL_OR);
        }
        $encontradas = IgrejaContexto::semFiltro(fn () => $consulta
            ->orderByPublicadoEm(Criteria::DESC)
            ->orderByAtualizadoEm(Criteria::DESC)
            ->limit(self::POR_GRUPO)
            ->find());

        $itens = [];
        foreach ($encontradas as $pagina) {
            $post = $tipo === SiteService::POST;
            $data = $post ? ($pagina->getPublicadoEm() ?? $pagina->getCriadoEm()) : null;
            $itens[] = [
                'titulo' => (string) $pagina->getTitulo(),
                'url' => $this->site->urlDa($pagina),
                'resumo' => (string) ($pagina->getResumo() ?: $pagina->getSeoDescricao() ?: ''),
                'data' => $data instanceof \DateTimeInterface ? ConteudoDoSite::dataPorExtenso($data) : '',
            ];
        }

        return $itens;
    }

    /** @param list<string> $palavras */
    private function pregacoes(int $igrejaId, array $palavras): array
    {
        $consulta = SermaoQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(SiteService::PUBLICADA);
        foreach ($palavras as $i => $palavra) {
            $like = TermosDeBusca::like($palavra);
            $campos = [];
            foreach (['Titulo', 'Pregador', 'Serie', 'Passagem', 'Resumo'] as $campo) {
                $consulta->condition("{$campo}{$i}", "Sermao.{$campo} LIKE ?", $like, \PDO::PARAM_STR);
                $campos[] = "{$campo}{$i}";
            }
            $consulta->where($campos, Criteria::LOGICAL_OR);
        }
        $encontradas = IgrejaContexto::semFiltro(fn () => $consulta->orderByData(Criteria::DESC)->limit(self::POR_GRUPO)->find());

        $itens = [];
        foreach ($encontradas as $sermao) {
            $tela = SermaoService::paraTela($sermao);
            $itens[] = [
                'titulo' => $tela['titulo'],
                'url' => $tela['url'],
                'resumo' => implode(' · ', array_filter([$tela['pregador'], $tela['serie'], $tela['passagem']])),
                'data' => $tela['data'],
            ];
        }

        return $itens;
    }

    /** @param list<string> $palavras */
    private function eventos(int $igrejaId, array $palavras): array
    {
        $consulta = EventQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByInActive(0)
            ->filterByEnd(DateTimeUtils::getNowDateTime(), Criteria::GREATER_EQUAL);
        foreach ($palavras as $i => $palavra) {
            $like = TermosDeBusca::like($palavra);
            $consulta->condition("t{$i}", 'Event.Title LIKE ?', $like, \PDO::PARAM_STR)
                ->condition("d{$i}", 'Event.Desc LIKE ?', $like, \PDO::PARAM_STR)
                ->where(["t{$i}", "d{$i}"], Criteria::LOGICAL_OR);
        }
        $encontrados = IgrejaContexto::semFiltro(fn () => $consulta
            ->useCalendarEventQuery()
                ->useCalendarQuery()
                    ->filterByAccessToken(null, Criteria::ISNOTNULL)
                    ->filterByAccessToken('', Criteria::NOT_EQUAL)
                ->endUse()
            ->endUse()
            ->distinct()
            ->orderByStart()
            ->limit(self::POR_GRUPO)
            ->find());

        $itens = [];
        foreach ($encontrados as $evento) {
            $dados = ConteudoDoSite::evento($evento);
            $itens[] = [
                'titulo' => $dados['titulo'],
                'url' => $dados['link'],
                'resumo' => $dados['local'],
                'data' => $dados['quando'],
            ];
        }

        return $itens;
    }
}
