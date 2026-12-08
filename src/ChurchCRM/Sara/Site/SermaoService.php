<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Sermao;
use ChurchCRM\model\ChurchCRM\SermaoQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\DateTimeUtils;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;

/** Pregações do site: cadastro pelo painel e listas para /pregacoes. Toda consulta filtra pela igreja recebida. */
final class SermaoService
{
    public const POR_PAGINA = 12;

    /** @return list<Sermao> */
    public function todas(int $igrejaId): array
    {
        return iterator_to_array(IgrejaContexto::semFiltro(fn () => SermaoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->orderByData(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->find()));
    }

    /** @return list<Sermao> */
    public function publicadas(int $igrejaId, int $limite, int $pular = 0, string $serie = '', ?int $exceto = null): array
    {
        $consulta = $this->consultaPublicadas($igrejaId, $serie);
        if ($exceto !== null) {
            $consulta->filterById($exceto, Criteria::NOT_EQUAL);
        }

        return iterator_to_array(IgrejaContexto::semFiltro(fn () => $consulta
            ->orderByData(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->offset($pular)
            ->limit($limite)
            ->find()));
    }

    public function totalPublicadas(int $igrejaId, string $serie = ''): int
    {
        return IgrejaContexto::semFiltro(fn () => $this->consultaPublicadas($igrejaId, $serie)->count());
    }

    /** @return list<string> séries com pregações publicadas, da mais recente para a mais antiga */
    public function series(int $igrejaId): array
    {
        $series = [];
        foreach ($this->publicadas($igrejaId, 500) as $sermao) {
            $serie = trim((string) $sermao->getSerie());
            if ($serie !== '' && !in_array($serie, $series, true)) {
                $series[] = $serie;
            }
        }

        return $series;
    }

    public function publicada(int $igrejaId, string $slug): ?Sermao
    {
        return IgrejaContexto::semFiltro(fn () => $this->consultaPublicadas($igrejaId)->filterBySlug($slug)->findOne());
    }

    public function sermao(int $igrejaId, int $id): ?Sermao
    {
        $sermao = IgrejaContexto::semFiltro(fn () => SermaoQuery::create()->findPk($id));

        return $sermao !== null && (int) $sermao->getIgrejaId() === $igrejaId ? $sermao : null;
    }

    public static function url(Sermao $sermao): string
    {
        return SystemURLs::getRootPath() . '/pregacoes/' . $sermao->getSlug();
    }

    /**
     * @param array<string, mixed> $dados titulo, slug, data, pregador, serie, passagem, video, audio, resumo, capa, status
     *
     * @throws InvalidArgumentException com a mensagem para quem edita
     */
    public function salvar(int $igrejaId, ?int $id, array $dados, ?int $usuarioId): Sermao
    {
        $agora = new \DateTimeImmutable();
        $sermao = $id === null
            ? (new Sermao())->setIgrejaId($igrejaId)->setCriadoEm($agora)
            : ($this->sermao($igrejaId, $id) ?? throw new InvalidArgumentException(gettext('Pregação não encontrada.')));

        $titulo = self::texto($dados['titulo'] ?? '', 150);
        if ($titulo === '') {
            throw new InvalidArgumentException(gettext('Informe o título da pregação.'));
        }
        $data = DateTimeUtils::parseIsoDate($dados['data'] ?? '', 2000);
        if ($data === '') {
            throw new InvalidArgumentException(gettext('Informe a data da pregação.'));
        }
        $slug = SiteService::slug(is_string($dados['slug'] ?? null) && trim($dados['slug']) !== '' ? $dados['slug'] : $titulo);
        if ($slug === '') {
            throw new InvalidArgumentException(gettext('Endereço inválido. Use letras, números e hífens.'));
        }
        $repetida = IgrejaContexto::semFiltro(fn () => SermaoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterBySlug($slug)
            ->filterById((int) $sermao->getId(), Criteria::NOT_EQUAL)
            ->findOne());
        if ($repetida !== null) {
            throw new InvalidArgumentException(sprintf(gettext('Já existe uma pregação com o endereço /pregacoes/%s.'), $slug));
        }
        $video = trim((string) ($dados['video'] ?? ''));
        if ($video !== '' && Video::player($video) === null) {
            throw new InvalidArgumentException(gettext('O link do vídeo precisa ser de um vídeo do YouTube ou do Vimeo.'));
        }
        $audio = trim((string) ($dados['audio'] ?? ''));
        if ($audio !== '' && Video::audio($audio) === null) {
            throw new InvalidArgumentException(gettext('O link do áudio precisa começar com https://.'));
        }
        $capa = Blocos::url($dados['capa'] ?? '');

        $sermao->setTitulo($titulo)
            ->setSlug($slug)
            ->setData($data)
            ->setPregador(self::texto($dados['pregador'] ?? '', 120) ?: null)
            ->setSerie(self::texto($dados['serie'] ?? '', 120) ?: null)
            ->setPassagem(self::texto($dados['passagem'] ?? '', 120) ?: null)
            ->setVideo($video !== '' ? $video : null)
            ->setAudio($audio !== '' ? Blocos::url($audio) : null)
            ->setResumo(self::texto($dados['resumo'] ?? '', 5000) ?: null)
            ->setCapa($capa !== '' ? $capa : null)
            ->setStatus(($dados['status'] ?? '') === SiteService::PUBLICADA ? SiteService::PUBLICADA : SiteService::RASCUNHO)
            ->setAtualizadoEm($agora)
            ->setAtualizadoPor($usuarioId)
            ->save();
        CacheDoSite::limpar($igrejaId);

        return $sermao;
    }

    public function excluir(int $igrejaId, int $id): bool
    {
        $sermao = $this->sermao($igrejaId, $id);
        if ($sermao === null) {
            return false;
        }
        $sermao->delete();
        CacheDoSite::limpar($igrejaId);

        return true;
    }

    /** @return array{titulo: string, url: string, data: string, iso: string, pregador: string, serie: string, passagem: string, capa: string, player: string, audio: array{tipo: string, url: string}|null, video: string, resumo: string} */
    public static function paraTela(Sermao $sermao): array
    {
        $data = $sermao->getData();
        $player = Video::player((string) $sermao->getVideo());

        return [
            'titulo' => (string) $sermao->getTitulo(),
            'url' => self::url($sermao),
            'data' => $data instanceof \DateTimeInterface ? ConteudoDoSite::dataPorExtenso($data) : '',
            'iso' => $data instanceof \DateTimeInterface ? $data->format('Y-m-d') : '',
            'pregador' => (string) ($sermao->getPregador() ?? ''),
            'serie' => (string) ($sermao->getSerie() ?? ''),
            'passagem' => (string) ($sermao->getPassagem() ?? ''),
            'capa' => (string) ($sermao->getCapa() ?: ($player['miniatura'] ?? '')),
            'player' => $player['player'] ?? '',
            'audio' => Video::audio((string) $sermao->getAudio()),
            'video' => (string) ($sermao->getVideo() ?? ''),
            'resumo' => (string) ($sermao->getResumo() ?? ''),
        ];
    }

    private function consultaPublicadas(int $igrejaId, string $serie = ''): SermaoQuery
    {
        $consulta = SermaoQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(SiteService::PUBLICADA);
        if ($serie !== '') {
            $consulta->filterBySerie($serie);
        }

        return $consulta;
    }

    private static function texto(mixed $valor, int $max): string
    {
        return is_string($valor) ? mb_substr(trim($valor), 0, $max) : '';
    }
}
