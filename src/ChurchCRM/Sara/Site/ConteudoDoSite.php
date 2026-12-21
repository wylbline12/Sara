<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\Pagina;
use ChurchCRM\model\ChurchCRM\VolunteerMinistry;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\DateTimeUtils;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * O que os blocos dinâmicos mostram: dados do sistema que já são públicos por escolha da igreja.
 * Eventos só entram quando estão numa agenda pública (com link de compartilhamento), porque o
 * calendário interno tem reuniões que não são para o site.
 */
final class ConteudoDoSite
{
    public const MAX_EVENTOS = 6;
    public const ULTIMOS_POSTS = 3;

    public function __construct(private readonly SiteService $site = new SiteService())
    {
    }

    private const MESES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    private const DIAS = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];

    /**
     * Blocos com os dados dinâmicos preenchidos; os demais passam como vieram.
     *
     * @param list<array<string, mixed>> $blocos
     *
     * @return list<array<string, mixed>>
     */
    public function preencher(int $igrejaId, array $blocos): array
    {
        $eventos = null;
        $ministerios = null;
        $posts = null;
        $sermoes = null;
        $celulas = null;
        foreach ($blocos as $i => $bloco) {
            if ($bloco['tipo'] === 'eventos') {
                $blocos[$i]['eventos'] = $eventos ??= $this->eventos($igrejaId);
            } elseif ($bloco['tipo'] === 'ministerios') {
                $blocos[$i]['ministerios'] = $ministerios ??= $this->ministerios($igrejaId);
            } elseif ($bloco['tipo'] === 'posts') {
                $posts ??= array_map($this->resumoDoPost(...), $this->site->postsPublicados($igrejaId, self::ULTIMOS_POSTS));
                $blocos[$i]['posts'] = $posts;
                $blocos[$i]['blog'] = SystemURLs::getRootPath() . '/blog';
            } elseif ($bloco['tipo'] === 'pregacoes') {
                $sermoes ??= array_map(SermaoService::paraTela(...), (new SermaoService())->publicadas($igrejaId, self::ULTIMOS_POSTS));
                $blocos[$i]['sermoes'] = $sermoes;
                $blocos[$i]['todas'] = SystemURLs::getRootPath() . '/pregacoes';
            } elseif ($bloco['tipo'] === 'celulas') {
                $blocos[$i]['celulas'] = $celulas ??= (new CelulaService())->noSite($igrejaId);
                $blocos[$i]['pontos'] = array_values(array_filter($celulas, static fn (array $c): bool => $c['lat'] !== null));
                $blocos[$i]['mapaJs'] = SystemURLs::assetVersioned('/skin/v2/site-celulas.min.js');
                $blocos[$i]['mapaCss'] = SystemURLs::assetVersioned('/skin/v2/site-celulas.min.css');
            } elseif ($bloco['tipo'] === 'video') {
                $blocos[$i]['player'] = Video::player((string) ($bloco['video'] ?? ''))['player'] ?? '';
            } elseif (str_starts_with($bloco['tipo'], 'formulario-')) {
                $blocos[$i]['formulario'] = substr($bloco['tipo'], strlen('formulario-'));
                $blocos[$i]['acao'] = SystemURLs::getRootPath() . '/formulario';
                $blocos[$i]['token'] = FormularioService::token();
                $blocos[$i]['privacidade'] = SystemURLs::getRootPath() . '/privacidade';
                if ($bloco['tipo'] === 'formulario-celula') {
                    $blocos[$i]['celulas'] = $celulas ??= (new CelulaService())->noSite($igrejaId);
                }
                if ($bloco['tipo'] === 'formulario-ministerio') {
                    $blocos[$i]['ministerios'] = $ministerios ??= $this->ministerios($igrejaId);
                }
            }
        }

        return $blocos;
    }

    /**
     * Próximos eventos ativos das agendas públicas da igreja, incluindo os que estão acontecendo.
     *
     * @return list<array{titulo: string, descricao: string, dia: string, mes: string, quando: string, iso: string, local: string, link: string}>
     */
    public function eventos(int $igrejaId, int $limite = self::MAX_EVENTOS): array
    {
        $agora = DateTimeUtils::getNowDateTime();
        $eventos = IgrejaContexto::semFiltro(fn () => EventQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByInActive(0)
            ->filterByEnd($agora, Criteria::GREATER_EQUAL)
            ->useCalendarEventQuery()
                ->useCalendarQuery()
                    ->filterByAccessToken(null, Criteria::ISNOTNULL)
                    ->filterByAccessToken('', Criteria::NOT_EQUAL)
                ->endUse()
            ->endUse()
            ->distinct()
            ->orderByStart()
            ->limit($limite)
            ->find());

        $lista = [];
        foreach ($eventos as $evento) {
            $lista[] = self::evento($evento);
        }

        return $lista;
    }

    /**
     * Ministérios ativos, com o pedido de voluntários quando o ministério está precisando.
     *
     * @return list<array{id: int, nome: string, descricao: string, precisa: bool, pedido: string}>
     */
    public function ministerios(int $igrejaId): array
    {
        $ministerios = IgrejaContexto::semFiltro(fn () => VolunteerMinistryQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByActive(true)
            ->orderByName()
            ->find());

        $lista = [];
        foreach ($ministerios as $ministerio) {
            /** @var VolunteerMinistry $ministerio */
            $lista[] = [
                'id' => (int) $ministerio->getId(),
                'nome' => (string) $ministerio->getName(),
                'descricao' => trim((string) $ministerio->getDescription()),
                'precisa' => (bool) $ministerio->getHelpWanted(),
                'pedido' => trim((string) $ministerio->getHelpWantedText()),
            ];
        }

        return $lista;
    }

    /** @return array{titulo: string, url: string, resumo: string, capa: string, data: string, iso: string} */
    public function resumoDoPost(Pagina $post): array
    {
        $data = $post->getPublicadoEm() ?? $post->getCriadoEm();

        return [
            'titulo' => (string) $post->getTitulo(),
            'url' => $this->site->urlDa($post),
            'resumo' => (string) ($post->getResumo() ?? ''),
            'capa' => (string) ($post->getCapa() ?? ''),
            'data' => $data instanceof \DateTimeInterface ? self::dataPorExtenso($data) : '',
            'iso' => $data instanceof \DateTimeInterface ? $data->format('Y-m-d') : '',
        ];
    }

    /** "8 de dezembro de 2026" */
    public static function dataPorExtenso(\DateTimeInterface $data): string
    {
        $meses = [
            gettext('janeiro'), gettext('fevereiro'), gettext('março'), gettext('abril'), gettext('maio'), gettext('junho'),
            gettext('julho'), gettext('agosto'), gettext('setembro'), gettext('outubro'), gettext('novembro'), gettext('dezembro'),
        ];

        return sprintf(gettext('%s de %s de %s'), $data->format('j'), $meses[(int) $data->format('n') - 1], $data->format('Y'));
    }

    /** @return array{titulo: string, descricao: string, dia: string, mes: string, quando: string, iso: string, local: string, link: string} */
    public static function evento(Event $evento): array
    {
        $inicio = $evento->getStart();
        $fim = $evento->getEnd();
        $local = '';
        $lugar = $evento->getLocationId() > 0 ? $evento->getLocation() : null;
        if ($lugar !== null) {
            $partes = [(string) $lugar->getLocationName()];
            if ($lugar->getShowAddress()) {
                $partes[] = trim((string) $lugar->getLocationAddress() . ', ' . (string) $lugar->getLocationCity(), ', ');
            }
            $local = implode(' · ', array_filter($partes));
        }

        return [
            'titulo' => (string) $evento->getTitle(),
            'descricao' => trim((string) $evento->getDesc()),
            'dia' => $inicio instanceof \DateTimeInterface ? $inicio->format('j') : '',
            'mes' => $inicio instanceof \DateTimeInterface ? self::MESES[(int) $inicio->format('n') - 1] : '',
            'quando' => self::quando($inicio, $fim),
            'iso' => $inicio instanceof \DateTimeInterface ? $inicio->format('Y-m-d\TH:i') : '',
            'local' => $local,
            'link' => Blocos::url((string) $evento->getURL()),
        ];
    }

    /** "sábado, 14h às 17h" ou "de 12 a 14 de mar" para eventos de mais de um dia. */
    public static function quando(?\DateTimeInterface $inicio, ?\DateTimeInterface $fim): string
    {
        if ($inicio === null) {
            return '';
        }
        $hora = static fn (\DateTimeInterface $d): string => $d->format('i') === '00' ? $d->format('G') . 'h' : $d->format('G\hi');
        if ($fim === null || $fim->format('Y-m-d') === $inicio->format('Y-m-d')) {
            $texto = self::DIAS[(int) $inicio->format('w')] . ', ' . $hora($inicio);

            return $fim !== null && $fim > $inicio ? $texto . ' ' . gettext('às') . ' ' . $hora($fim) : $texto;
        }
        $mesFim = self::MESES[(int) $fim->format('n') - 1];
        $mesInicio = self::MESES[(int) $inicio->format('n') - 1];

        return $mesInicio === $mesFim
            ? sprintf(gettext('de %s a %s de %s'), $inicio->format('j'), $fim->format('j'), $mesFim)
            : sprintf(gettext('de %s de %s a %s de %s'), $inicio->format('j'), $mesInicio, $fim->format('j'), $mesFim);
    }
}
