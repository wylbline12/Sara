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
     * @return array<string, array{nome: string, ajuda?: string, campos: array<string, array{rotulo: string, tipo: string}>}>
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
                    'itens' => ['rotulo' => gettext('Horários'), 'tipo' => 'horarios'],
                ],
            ],
            'contato' => [
                'nome' => gettext('Contato e endereço'),
                'campos' => [
                    'titulo' => ['rotulo' => gettext('Título'), 'tipo' => 'texto'],
                    'texto' => ['rotulo' => gettext('Texto'), 'tipo' => 'area'],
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
                $limpo[$campo] = self::campo($definicao['tipo'], $bloco[$campo] ?? null);
            }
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

    private static function campo(string $tipo, mixed $valor): mixed
    {
        return match ($tipo) {
            'texto' => self::texto($valor, self::CURTO),
            'area' => self::texto($valor, self::MEDIO, true),
            'longo' => self::texto($valor, self::LONGO, true),
            'url', 'imagem' => self::url($valor),
            'sim' => filter_var($valor, FILTER_VALIDATE_BOOLEAN),
            'horarios' => self::horarios($valor),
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

    /** @return list<array{dia: string, hora: string, descricao: string}> */
    private static function horarios(mixed $valor): array
    {
        if (!is_array($valor)) {
            return [];
        }
        $itens = [];
        foreach (array_values($valor) as $item) {
            if (!is_array($item) || count($itens) >= self::MAX_ITENS) {
                continue;
            }
            $linha = [
                'dia' => self::texto($item['dia'] ?? '', 40),
                'hora' => self::texto($item['hora'] ?? '', 20),
                'descricao' => self::texto($item['descricao'] ?? '', 100),
            ];
            if ($linha['dia'] !== '' || $linha['hora'] !== '' || $linha['descricao'] !== '') {
                $itens[] = $linha;
            }
        }

        return $itens;
    }
}
