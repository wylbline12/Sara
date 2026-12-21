<?php

namespace ChurchCRM\Sara\Site;

/**
 * Os tipos de bloco de uma página e os campos de cada um. Tudo que chega do editor passa por
 * normalizar(): campos desconhecidos somem, textos são aparados e cortados no tamanho, e endereços
 * só ficam quando são http(s), mailto, tel ou um caminho do próprio site.
 */
final class Blocos
{
    public const MAX_BLOCOS = 60;

    private const CURTO = 150;
    private const MEDIO = 300;
    private const LONGO = 5000;
    private const MAX_ITENS = 20;

    /**
     * Tipos de bloco na ordem do menu "Adicionar bloco".
     *
     * @return array<string, array{nome: string, ajuda?: string, campos: array<string, array<string, mixed>>}>
     */
    public static function catalogo(): array
    {
        return [
            'destaque' => [
                'nome' => gettext('Destaque'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'subtitulo' => ['rotulo' => gettext('Subtítulo'), 'tipo' => 'area'],
                    'imagem' => ['rotulo' => gettext('Imagem de fundo'), 'tipo' => 'imagem'],
                    'botaoTexto' => ['rotulo' => gettext('Texto do botão'), 'tipo' => 'texto'],
                    'botaoLink' => ['rotulo' => gettext('Link do botão'), 'tipo' => 'url'],
                ],
            ],
            'texto' => [
                'nome' => gettext('Texto'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'longo'],
                ],
            ],
            'imagem' => [
                'nome' => gettext('Imagem'),
                'campos' => [
                    'imagem' => ['rotulo' => gettext('Imagem'), 'tipo' => 'imagem'],
                    'alt' => ['rotulo' => gettext('Descrição da imagem'), 'tipo' => 'texto'],
                    'legenda' => ['rotulo' => gettext('Legenda'), 'tipo' => 'texto'],
                ],
            ],
            'texto-imagem' => [
                'nome' => gettext('Texto com imagem'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'longo'],
                    'imagem' => ['rotulo' => gettext('Imagem'), 'tipo' => 'imagem'],
                    'alt' => ['rotulo' => gettext('Descrição da imagem'), 'tipo' => 'texto'],
                    'lado' => ['rotulo' => gettext('Imagem do lado'), 'tipo' => 'opcao', 'opcoes' => ['direita' => gettext('Direito'), 'esquerda' => gettext('Esquerdo')]],
                    'botaoTexto' => ['rotulo' => gettext('Texto do botão'), 'tipo' => 'texto'],
                    'botaoLink' => ['rotulo' => gettext('Link do botão'), 'tipo' => 'url'],
                ],
            ],
            'galeria' => [
                'nome' => gettext('Galeria de fotos'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                    'fotos' => [
                        'rotulo' => gettext('Fotos'),
                        'tipo' => 'lista',
                        'adicionar' => gettext('Adicionar foto'),
                        'itens' => [
                            'imagem' => ['rotulo' => gettext('Foto'), 'tipo' => 'imagem'],
                            'alt' => ['rotulo' => gettext('Descrição da foto'), 'tipo' => 'texto'],
                        ],
                    ],
                ],
            ],
            'video' => [
                'nome' => gettext('Vídeo'),
                'ajuda' => gettext('Cole o link de um vídeo do YouTube ou do Vimeo.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                    'video' => ['rotulo' => gettext('Link do vídeo'), 'tipo' => 'url'],
                ],
            ],
            'cartoes' => [
                'nome' => gettext('Cartões'),
                'ajuda' => gettext('Uma grade de cartões com imagem, título e texto: valores da igreja, pastores, depoimentos, próximos passos.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                    'cartoes' => [
                        'rotulo' => gettext('Cartões'),
                        'tipo' => 'lista',
                        'adicionar' => gettext('Adicionar cartão'),
                        'itens' => [
                            'imagem' => ['rotulo' => gettext('Imagem'), 'tipo' => 'imagem'],
                            'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                            'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                            'link' => ['rotulo' => gettext('Link'), 'tipo' => 'url'],
                        ],
                    ],
                ],
            ],
            'perguntas' => [
                'nome' => gettext('Perguntas frequentes'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'perguntas' => [
                        'rotulo' => gettext('Perguntas'),
                        'tipo' => 'lista',
                        'adicionar' => gettext('Adicionar pergunta'),
                        'itens' => [
                            'pergunta' => ['rotulo' => gettext('Pergunta'), 'tipo' => 'texto'],
                            'resposta' => ['rotulo' => gettext('Resposta'), 'tipo' => 'area'],
                        ],
                    ],
                ],
            ],
            'chamada' => [
                'nome' => gettext('Chamada para ação'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                    'botaoTexto' => ['rotulo' => gettext('Texto do botão'), 'tipo' => 'texto'],
                    'botaoLink' => ['rotulo' => gettext('Link do botão'), 'tipo' => 'url'],
                ],
            ],
            'horarios' => [
                'nome' => gettext('Horários de culto'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'itens' => [
                        'rotulo' => gettext('Horários'),
                        'tipo' => 'lista',
                        'adicionar' => gettext('Adicionar horário'),
                        'itens' => [
                            'dia' => ['rotulo' => gettext('Dia'), 'tipo' => 'texto', 'max' => 40, 'exemplo' => gettext('Domingo')],
                            'hora' => ['rotulo' => gettext('Hora'), 'tipo' => 'texto', 'max' => 20, 'exemplo' => '19h'],
                            'descricao' => ['rotulo' => gettext('Descrição'), 'tipo' => 'texto', 'max' => 100, 'exemplo' => gettext('Culto')],
                        ],
                    ],
                ],
            ],
            'contato' => [
                'nome' => gettext('Contato e endereço'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                    'endereco' => ['rotulo' => gettext('Endereço'), 'tipo' => 'texto', 'exemplo' => gettext('Vazio, usa o endereço do cadastro da igreja')],
                    'telefone' => ['rotulo' => gettext('Telefone'), 'tipo' => 'texto', 'exemplo' => gettext('Vazio, usa o telefone do cadastro da igreja')],
                    'email' => ['rotulo' => gettext('E-mail'), 'tipo' => 'texto', 'exemplo' => gettext('Vazio, usa o e-mail do cadastro da igreja')],
                    'mapa' => ['rotulo' => gettext('Mostrar link para o mapa'), 'tipo' => 'sim'],
                ],
            ],
            'eventos' => [
                'nome' => gettext('Próximos eventos'),
                'ajuda' => gettext('Mostra os próximos eventos das agendas públicas (as que têm link de compartilhamento). Eventos de agendas internas não aparecem.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                ],
            ],
            'posts' => [
                'nome' => gettext('Últimos posts do blog'),
                'ajuda' => gettext('Mostra os três posts publicados mais recentes, com link para o blog.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                ],
            ],
            'pregacoes' => [
                'nome' => gettext('Últimas pregações'),
                'ajuda' => gettext('Mostra as três pregações publicadas mais recentes, com link para todas.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                ],
            ],
            'ministerios' => [
                'nome' => gettext('Ministérios'),
                'ajuda' => gettext('Lista os ministérios ativos com a descrição do cadastro. Os que pedem voluntários aparecem marcados.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                    'botaoTexto' => ['rotulo' => gettext('Texto do botão'), 'tipo' => 'texto'],
                    'botaoLink' => ['rotulo' => gettext('Link do botão'), 'tipo' => 'url'],
                ],
            ],
            'celulas' => [
                'nome' => gettext('Células'),
                'ajuda' => gettext('Lista as células marcadas para aparecer no site, com bairro, dia e horário, e um mapa com a região aproximada de cada uma. O endereço das casas nunca aparece.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                    'botaoTexto' => ['rotulo' => gettext('Texto do botão'), 'tipo' => 'texto'],
                    'botaoLink' => ['rotulo' => gettext('Link do botão'), 'tipo' => 'url'],
                ],
            ],
            'formulario-visitante' => [
                'nome' => gettext('Formulário: sou visitante'),
                'ajuda' => gettext('Nome, telefone ou e-mail e como conheceu a igreja. As mensagens chegam em Site da igreja → Mensagens.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                ],
            ],
            'formulario-oracao' => [
                'nome' => gettext('Formulário: pedido de oração'),
                'ajuda' => gettext('O pedido pode ser anônimo, e a pessoa pode pedir que só o pastor leia. As mensagens chegam em Site da igreja → Mensagens.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                ],
            ],
            'formulario-contato' => [
                'nome' => gettext('Formulário: contato'),
                'ajuda' => gettext('Nome, telefone ou e-mail e a mensagem. As mensagens chegam em Site da igreja → Mensagens.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                ],
            ],
            'formulario-celula' => [
                'nome' => gettext('Formulário: quero participar de uma célula'),
                'ajuda' => gettext('A pessoa escolhe uma das células do site, ou pede ajuda para escolher, e deixa o contato. As mensagens chegam em Site da igreja → Mensagens. Use "#formulario-celula" como link do botão do bloco Células.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                ],
            ],
            'formulario-ministerio' => [
                'nome' => gettext('Formulário: quero servir'),
                'ajuda' => gettext('A pessoa escolhe um dos ministérios ativos e deixa o contato. As mensagens chegam em Site da igreja → Mensagens.'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
                ],
            ],
        ];
    }

    /**
     * Opções que todo bloco tem, além dos campos do tipo: nome no menu, identificador para links
     * (#identificador) e esconder sem apagar.
     *
     * @return array<string, array{rotulo: string, tipo: string, ajuda?: string}>
     */
    public static function comuns(): array
    {
        return [
            'menu' => ['rotulo' => gettext('Nome no menu'), 'tipo' => 'texto', 'ajuda' => gettext('Preenchido, o menu do site ganha um link que rola a página até este bloco.')],
            'ancora' => ['rotulo' => gettext('Identificador para links'), 'tipo' => 'ancora', 'ajuda' => gettext('Um botão com o link #identificador leva até este bloco. Só letras minúsculas, números e hífens.')],
            'oculto' => ['rotulo' => gettext('Esconder do site'), 'tipo' => 'sim', 'ajuda' => gettext('O bloco continua guardado e aparece só na pré-visualização.')],
        ];
    }

    /**
     * @param mixed $blocos o que veio do editor
     *
     * @return list<array<string, mixed>> blocos válidos, cada um com 'tipo'
     */
    public static function normalizar(mixed $blocos): array
    {
        if (!is_array($blocos)) {
            return [];
        }
        $catalogo = self::catalogo();
        $resultado = [];
        foreach (array_values($blocos) as $bloco) {
            if (count($resultado) >= self::MAX_BLOCOS) {
                break;
            }
            $tipo = is_array($bloco) ? ($bloco['tipo'] ?? null) : null;
            if (!is_string($tipo) || !isset($catalogo[$tipo])) {
                continue;
            }
            $limpo = ['tipo' => $tipo];
            foreach ($catalogo[$tipo]['campos'] as $campo => $definicao) {
                $limpo[$campo] = self::campo($definicao, $bloco[$campo] ?? null);
            }
            $menu = self::texto($bloco['menu'] ?? '', 40);
            $ancora = self::ancora($bloco['ancora'] ?? '');
            if ($ancora === '' && $menu !== '') {
                $ancora = self::ancora(SiteService::slug($menu));
            }
            // Só o que foi preenchido fica guardado: os blocos antigos e os novos continuam iguais.
            $limpo += array_filter([
                'menu' => $menu,
                'ancora' => $ancora,
                'oculto' => filter_var($bloco['oculto'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ]);
            $resultado[] = $limpo;
        }

        return $resultado;
    }

    /** Um endereço que pode ir num href ou src, ou '' quando não é seguro. */
    public static function url(mixed $valor): string
    {
        $url = self::texto($valor, 500);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^/(?!/)#', $url) === 1 || preg_match('/^#[A-Za-z][\w-]*$/', $url) === 1) {
            return $url;
        }
        if (preg_match('#^(https?://[^\s/]+|mailto:|tel:)#i', $url) === 1) {
            return $url;
        }

        return '';
    }

    /** Identificador de um bloco para links (#identificador): letras minúsculas, números e hífens. */
    public static function ancora(mixed $valor): string
    {
        $texto = strtolower(self::texto($valor, 60));
        $texto = preg_replace('/[^a-z0-9-]+/', '-', ltrim($texto, '#')) ?? '';
        $texto = trim(preg_replace('/-+/', '-', $texto) ?? '', '-');

        return preg_match('/^[a-z]/', $texto) === 1 ? $texto : '';
    }

    /** @param array<string, mixed> $definicao */
    private static function campo(array $definicao, mixed $valor): mixed
    {
        return match ($definicao['tipo']) {
            'texto' => self::texto($valor, (int) ($definicao['max'] ?? self::CURTO)),
            'area' => self::texto($valor, self::MEDIO, true),
            'longo' => self::texto($valor, self::LONGO, true),
            'url', 'imagem' => self::url($valor),
            'sim' => filter_var($valor, FILTER_VALIDATE_BOOLEAN),
            'opcao' => is_string($valor) && isset($definicao['opcoes'][$valor]) ? $valor : (string) array_key_first($definicao['opcoes']),
            'lista' => self::lista($definicao['itens'], $valor),
            default => '',
        };
    }

    private static function texto(mixed $valor, int $max, bool $multilinha = false): string
    {
        if (!is_string($valor) && !is_int($valor) && !is_float($valor)) {
            return '';
        }
        $texto = str_replace(["\r\n", "\r"], "\n", (string) $valor);
        $texto = preg_replace('/[^\P{C}\n\t]/u', '', $texto) ?? '';
        if (!$multilinha) {
            $texto = preg_replace('/\s+/u', ' ', $texto) ?? '';
        }

        return mb_substr(trim($texto), 0, $max);
    }

    /**
     * Itens de um campo de lista (horários, fotos, cartões, perguntas). Itens vazios saem.
     *
     * @param array<string, array<string, mixed>> $campos
     *
     * @return list<array<string, string>>
     */
    private static function lista(array $campos, mixed $valor): array
    {
        if (!is_array($valor)) {
            return [];
        }
        $itens = [];
        foreach (array_values($valor) as $item) {
            if (!is_array($item) || count($itens) >= self::MAX_ITENS) {
                continue;
            }
            $linha = [];
            foreach ($campos as $nome => $definicao) {
                $linha[$nome] = (string) self::campo($definicao, $item[$nome] ?? '');
            }
            if (implode('', $linha) !== '') {
                $itens[] = $linha;
            }
        }

        return $itens;
    }
}
