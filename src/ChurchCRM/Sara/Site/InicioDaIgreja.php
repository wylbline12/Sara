<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\model\ChurchCRM\EventTypeQuery;
use ChurchCRM\model\ChurchCRM\Site;

/**
 * A página inicial completa que a igreja ganha enquanto não monta a própria no editor do site:
 * apresentação, quem somos, cultos, fotos, ministérios, células, agenda, pregações, visita,
 * pedido de oração e contato. Os textos fixos são um ponto de partida; o resto vem do cadastro.
 * Seções sem dados não aparecem, nem no menu.
 */
final class InicioDaIgreja
{
    public const MAX_FOTOS = 8;
    private const LARGURA_MINIMA = 800;

    private const DIAS = [
        'Sunday' => 0, 'Monday' => 1, 'Tuesday' => 2, 'Wednesday' => 3, 'Thursday' => 4, 'Friday' => 5, 'Saturday' => 6,
    ];

    public function __construct(private readonly SiteService $site = new SiteService())
    {
    }

    /**
     * @return array{blocos: list<array<string, mixed>>, fotos: list<array{url: string, alt: string}>, ancoras: list<array{titulo: string, url: string, slug: string, externo: bool}>}
     */
    public function montar(Site $site, int $igrejaId, string $nome): array
    {
        $fotos = $this->fotos($igrejaId, (string) $site->getLogo());
        $descricao = trim((string) $site->getDescricao());
        $blocos = [
            [
                'tipo' => 'destaque',
                'ancora' => 'inicio',
                'titulo' => $nome,
                'subtitulo' => $descricao !== '' ? $descricao : gettext('Uma igreja em células, de portas abertas para você e para a sua família. Venha nos visitar!'),
                'imagem' => $fotos[0]['url'] ?? '',
                'botaoTexto' => gettext('Planeje a sua visita'),
                'botaoLink' => '#contato',
            ],
            [
                'tipo' => 'texto',
                'ancora' => 'sobre',
                'menu' => gettext('Quem somos'),
                'titulo' => gettext('Quem somos'),
                'texto' => sprintf(gettext("%s é uma família que vive o evangelho em comunidade: nos cultos de celebração e, durante a semana, nas células, pequenos grupos que se reúnem nas casas para orar, estudar a Bíblia e cuidar uns dos outros.\n\nAqui ninguém caminha sozinho. Cada pessoa é acompanhada de perto por um líder, do primeiro contato aos próximos passos de fé, até também cuidar de outras vidas."), $nome),
            ],
            [
                'tipo' => 'horarios',
                'ancora' => 'cultos',
                'menu' => gettext('Cultos'),
                'titulo' => gettext('Cultos e encontros'),
                'itens' => self::horarios(),
            ],
            [
                'tipo' => 'ministerios',
                'ancora' => 'ministerios',
                'menu' => gettext('Ministérios'),
                'titulo' => gettext('Ministérios'),
                'texto' => gettext('Cada ministério é uma forma de servir. Encontre o seu lugar.'),
                'botaoTexto' => gettext('Quero servir'),
                'botaoLink' => '#formulario-ministerio',
            ],
            [
                'tipo' => 'celulas',
                'ancora' => 'celulas',
                'menu' => gettext('Células'),
                'titulo' => gettext('Células'),
                'texto' => gettext('Durante a semana a igreja se reúne nas casas. Escolha a célula mais perto de você.'),
                'botaoTexto' => gettext('Quero participar de uma célula'),
                'botaoLink' => '#formulario-celula',
            ],
            [
                'tipo' => 'eventos',
                'ancora' => 'agenda',
                'menu' => gettext('Agenda'),
                'titulo' => gettext('Próximos eventos'),
                'texto' => '',
            ],
            [
                'tipo' => 'pregacoes',
                'ancora' => 'pregacoes',
                'menu' => gettext('Pregações'),
                'titulo' => gettext('Últimas pregações'),
                'texto' => '',
            ],
            [
                'tipo' => 'posts',
                'ancora' => 'blog',
                'titulo' => gettext('Notícias'),
                'texto' => '',
            ],
            [
                'tipo' => 'formulario-visitante',
                'ancora' => 'formulario-visitante',
                'titulo' => gettext('Primeira vez por aqui?'),
                'texto' => gettext('Deixe o seu contato. Alguém da igreja vai falar com você, tirar as suas dúvidas e esperar por você no culto.'),
            ],
            [
                'tipo' => 'formulario-celula',
                'ancora' => 'formulario-celula',
                'titulo' => gettext('Quero participar de uma célula'),
                'texto' => gettext('Escolha uma célula ou peça ajuda para escolher. O líder vai entrar em contato.'),
            ],
            [
                'tipo' => 'formulario-ministerio',
                'ancora' => 'formulario-ministerio',
                'titulo' => gettext('Quero servir'),
                'texto' => gettext('Escolha o ministério e deixe o seu contato.'),
            ],
            [
                'tipo' => 'formulario-oracao',
                'ancora' => 'formulario-oracao',
                'menu' => gettext('Oração'),
                'titulo' => gettext('Pedido de oração'),
                'texto' => gettext('Conte como podemos orar por você. O pedido pode ser anônimo.'),
            ],
            [
                'tipo' => 'contato',
                'ancora' => 'contato',
                'menu' => gettext('Contato'),
                'titulo' => gettext('Venha nos visitar'),
                'texto' => gettext('Será uma alegria receber você.'),
                'mapa' => true,
            ],
        ];

        $blocos = array_values(array_filter(
            (new ConteudoDoSite($this->site))->preencher($igrejaId, $blocos),
            self::temConteudo(...)
        ));

        $ancoras = [];
        foreach ($blocos as $bloco) {
            if (isset($bloco['menu'])) {
                $ancoras[] = ['titulo' => $bloco['menu'], 'url' => '#' . $bloco['ancora'], 'slug' => '', 'externo' => false];
            }
            if ($bloco['ancora'] === 'sobre' && count($fotos) > 1) {
                $ancoras[] = ['titulo' => gettext('Fotos'), 'url' => '#fotos', 'slug' => '', 'externo' => false];
            }
        }

        return ['blocos' => $blocos, 'fotos' => count($fotos) > 1 ? $fotos : [], 'ancoras' => $ancoras];
    }

    /** Um bloco que mostraria só o título fica de fora, e o formulário de um bloco que saiu também. */
    private static function temConteudo(array $bloco): bool
    {
        return match ($bloco['tipo']) {
            'horarios' => $bloco['itens'] !== [],
            'ministerios', 'formulario-ministerio' => ($bloco['ministerios'] ?? []) !== [],
            'celulas', 'formulario-celula' => ($bloco['celulas'] ?? []) !== [],
            'eventos' => ($bloco['eventos'] ?? []) !== [],
            'pregacoes' => ($bloco['sermoes'] ?? []) !== [],
            'posts' => ($bloco['posts'] ?? []) !== [],
            default => true,
        };
    }

    /**
     * Os tipos de evento semanais ativos (Eventos → Tipos de evento) viram os horários de culto,
     * na ordem da semana a partir de domingo.
     *
     * @return list<array{dia: string, hora: string, descricao: string}>
     */
    public static function horarios(): array
    {
        $tipos = EventTypeQuery::create()
            ->filterByActive(1)
            ->filterByDefRecurType('weekly')
            ->find();
        $itens = [];
        foreach ($tipos as $tipo) {
            $dia = self::DIAS[(string) $tipo->getDefRecurDOW()] ?? null;
            if ($dia === null) {
                continue;
            }
            $hora = $tipo->getDefStartTime();
            $hora = $hora instanceof \DateTimeInterface ? $hora : \DateTimeImmutable::createFromFormat('H:i:s', (string) $hora);
            $itens[] = [
                'ordem' => $dia * 10000 + ($hora instanceof \DateTimeInterface ? (int) $hora->format('Hi') : 0),
                'dia' => self::nomeDoDia($dia),
                'hora' => $hora instanceof \DateTimeInterface ? ($hora->format('i') === '00' ? $hora->format('G') . 'h' : $hora->format('G\hi')) : '',
                'descricao' => self::nomeDoTipo((string) $tipo->getName()),
            ];
        }
        usort($itens, static fn (array $a, array $b): int => $a['ordem'] <=> $b['ordem']);

        return array_map(static fn (array $item): array => ['dia' => $item['dia'], 'hora' => $item['hora'], 'descricao' => $item['descricao']], $itens);
    }

    /** Os nomes que a instalação cria em inglês aparecem em português no site. */
    private static function nomeDoTipo(string $nome): string
    {
        return match ($nome) {
            'Church Service' => gettext('Culto de celebração'),
            'Sunday School' => gettext('Escola bíblica'),
            default => $nome,
        };
    }

    private static function nomeDoDia(int $dia): string
    {
        return [
            gettext('Domingo'), gettext('Segunda-feira'), gettext('Terça-feira'), gettext('Quarta-feira'),
            gettext('Quinta-feira'), gettext('Sexta-feira'), gettext('Sábado'),
        ][$dia];
    }

    /**
     * Fotos da biblioteca de imagens do site, as mais recentes primeiro. Só entram as deitadas e
     * grandes o bastante para o fundo do destaque, e nunca o logotipo.
     *
     * @return list<array{url: string, alt: string}>
     */
    private function fotos(int $igrejaId, string $logo): array
    {
        $midias = new MidiaService();
        $fotos = [];
        foreach ($midias->lista($igrejaId) as $midia) {
            if (count($fotos) >= self::MAX_FOTOS) {
                break;
            }
            if ((int) $midia->getLargura() < self::LARGURA_MINIMA || (int) $midia->getLargura() <= (int) $midia->getAltura()
                || ($logo !== '' && str_contains($logo, (string) $midia->getArquivo()))) {
                continue;
            }
            $fotos[] = ['url' => $midias->url($midia), 'alt' => (string) ($midia->getAlt() ?? '')];
        }

        return $fotos;
    }
}
