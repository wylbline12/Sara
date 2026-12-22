<?php

declare(strict_types=1);

use ChurchCRM\Sara\Assistente\AssistenteService;
use ChurchCRM\Sara\Assistente\FalhaNoAssistente;
use ChurchCRM\Sara\Assistente\Modelo;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

/** Responde sempre a mesma coisa e guarda o último pedido. */
final class ModeloDeTeste implements Modelo
{
    public string $instrucoes = '';

    public string $pedido = '';

    /** @var array<string, mixed> */
    public array $esquema = [];

    /** @param array<string, mixed> $resposta */
    public function __construct(private readonly array $resposta)
    {
    }

    public function responder(string $instrucoes, string $pedido, array $esquema): array
    {
        $this->instrucoes = $instrucoes;
        $this->pedido = $pedido;
        $this->esquema = $esquema;

        return $this->resposta;
    }
}

$anotacoes = str_repeat('Deus amou o mundo de tal maneira que deu o seu Filho. ', 4);

// Resumo de pregação: a ficha e as anotações vão no pedido, a resposta volta limpa.
$modelo = new ModeloDeTeste(['resumo' => "  Um resumo.\r\nCom duas linhas.  ", 'post' => ['titulo' => str_repeat('T', 200), 'resumo' => 'Chamada', 'texto' => 'Texto do post']]);
$texto = (new AssistenteService($modelo, 'Igreja Teste'))->resumoDePregacao([
    'anotacoes' => $anotacoes,
    'titulo' => 'O amor de Deus',
    'passagem' => 'João 3.16',
    'pregador' => '',
]);
Assert::same("Um resumo.\nCom duas linhas.", $texto['resumo']);
Assert::same(150, mb_strlen($texto['post']['titulo']), 'título do post cabe no campo do blog');
Assert::contains('Igreja Teste', $modelo->instrucoes);
Assert::contains('Título: O amor de Deus', $modelo->pedido);
Assert::contains('Passagem: João 3.16', $modelo->pedido);
Assert::notContains('Pregador:', $modelo->pedido, 'campo vazio fica de fora');
Assert::contains("<material>\n" . trim($anotacoes), $modelo->pedido);
Assert::same(['resumo', 'post'], $modelo->esquema['required']);
Assert::false($modelo->esquema['additionalProperties']);

Assert::exception(
    fn () => (new AssistenteService(new ModeloDeTeste([]), 'Igreja'))->resumoDePregacao(['anotacoes' => 'curto']),
    InvalidArgumentException::class,
);

// Legendas: rede e tom desconhecidos caem no padrão, hashtags sem # e sem repetição, no máximo 3 opções.
$modelo = new ModeloDeTeste(['opcoes' => [
    ['texto' => 'Opção 1', 'hashtags' => ['#fé', 'fé', 'culto em família', '']],
    ['texto' => '', 'hashtags' => []],
    ['texto' => 'Opção 2', 'hashtags' => []],
    ['texto' => 'Opção 3', 'hashtags' => []],
    ['texto' => 'Opção 4', 'hashtags' => []],
]]);
$legendas = (new AssistenteService($modelo, 'Igreja'))->legendas(['assunto' => 'Culto da família domingo às 18h', 'rede' => 'tiktok', 'tom' => 'bravo']);
Assert::same(['Opção 1', 'Opção 2', 'Opção 3'], array_column($legendas, 'texto'));
Assert::same(['fé', 'cultoemfamília'], $legendas[0]['hashtags']);
Assert::contains('Instagram', $modelo->pedido);
Assert::contains('acolhedor', $modelo->pedido);

Assert::exception(
    fn () => (new AssistenteService(new ModeloDeTeste(['opcoes' => []]), 'Igreja'))->legendas(['assunto' => 'Retiro de jovens em março']),
    FalhaNoAssistente::class,
);

// Revisão de escala: propostas, alertas, vagas vazias e carga entram no pedido.
$modelo = new ModeloDeTeste(['resumo' => 'Ficou equilibrada.', 'atencao' => ['Ana está com 3', '', 'Cobrir o som'], 'mensagem' => 'Oi, equipe!']);
$revisao = (new AssistenteService($modelo, 'Igreja'))->revisaoDeEscala('Louvor', '2026-12-27', '2027-01-24', [
    'propostas' => [['data' => '2026-12-27', 'posicao' => 'Teclado', 'nome' => 'Ana Souza', 'conflitos' => [['regra' => 'limite', 'severidade' => 'alerta', 'mensagem' => 'Passa do limite mensal']]]],
    'lacunas' => [['data' => '2027-01-03', 'posicao' => 'Som', 'motivo' => 'Ninguém qualificado']],
    'carga' => [['nome' => 'Ana Souza', 'propostas' => 1, 'historico' => 2]],
]);
Assert::same(['Ana está com 3', 'Cobrir o som'], $revisao['atencao']);
Assert::same('Oi, equipe!', $revisao['mensagem']);
Assert::contains('"Louvor" de 2026-12-27 a 2027-01-24', $modelo->pedido);
Assert::contains('- 2026-12-27 · Teclado · Ana Souza (alerta: Passa do limite mensal)', $modelo->pedido);
Assert::contains('- 2027-01-03 · Som: Ninguém qualificado', $modelo->pedido);
Assert::contains('- Ana Souza: 1 nesta escala, 2 nas últimas semanas', $modelo->pedido);

Assert::exception(
    fn () => (new AssistenteService(new ModeloDeTeste([]), 'Igreja'))->revisaoDeEscala('Louvor', '2026-12-27', '2027-01-24', ['propostas' => [], 'lacunas' => [], 'carga' => []]),
    InvalidArgumentException::class,
);
