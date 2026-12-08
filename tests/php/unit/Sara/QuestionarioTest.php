<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\Questionario;
use ChurchCRM\Sara\Pesquisa\QuestionarioService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$perguntas = QuestionarioService::normalizarPerguntas([
    ['id' => 'a1', 'tipo' => 'unica', 'titulo' => '  Frequência  ', 'obrigatoria' => true, 'opcoes' => ['Sempre', ' ', 'Às vezes', 'Sempre']],
    ['id' => 'a1', 'tipo' => 'multipla', 'titulo' => 'Áreas', 'opcoes' => ['Louvor', 'Mídia', 'Infantil']],
    ['tipo' => 'escala', 'titulo' => 'Acolhimento', 'obrigatoria' => 'true', 'rotuloMin' => 'Pouco', 'opcoes' => ['ignorada', 'ignorada 2']],
    ['tipo' => 'nps', 'titulo' => 'Recomendaria?'],
    ['tipo' => 'texto', 'titulo' => 'Profissão', 'rotuloMin' => 'ignorado'],
    ['tipo' => 'paragrafo', 'titulo' => 'Comentários'],
    ['tipo' => 'data', 'titulo' => 'Batismo'],
]);
Assert::count(7, $perguntas);
Assert::same('a1', $perguntas[0]['id']);
Assert::notSame('a1', $perguntas[1]['id']);
Assert::count(7, array_unique(array_column($perguntas, 'id')));
Assert::same('Frequência', $perguntas[0]['titulo']);
Assert::same(['Sempre', 'Às vezes'], $perguntas[0]['opcoes']);
Assert::same([], $perguntas[2]['opcoes']);
Assert::true($perguntas[2]['obrigatoria']);
Assert::same('Pouco', $perguntas[2]['rotuloMin']);
Assert::same('', $perguntas[4]['rotuloMin']);

Assert::exception(static fn () => QuestionarioService::normalizarPerguntas([['tipo' => 'upload', 'titulo' => 'x']]), InvalidArgumentException::class, 'A pergunta 1 tem um tipo desconhecido.');
Assert::exception(static fn () => QuestionarioService::normalizarPerguntas([['tipo' => 'texto', 'titulo' => '  ']]), InvalidArgumentException::class, 'Escreva o texto da pergunta 1.');
Assert::exception(static fn () => QuestionarioService::normalizarPerguntas([['tipo' => 'unica', 'titulo' => 'x', 'opcoes' => ['só']]]), InvalidArgumentException::class, 'Dê pelo menos duas opções à pergunta 1.');
Assert::exception(static fn () => QuestionarioService::normalizarPerguntas(array_fill(0, 51, ['tipo' => 'texto', 'titulo' => 'x'])), InvalidArgumentException::class);

[$p1, $p2, $p3, $p4, $p5, $p6, $p7] = array_column($perguntas, 'id');
$respostas = QuestionarioService::validarRespostas($perguntas, [
    $p1 => 'Às vezes',
    $p2 => ['Mídia', 'Inventada', 'Louvor'],
    $p3 => '4',
    $p4 => '0',
    $p5 => "  Professora \n de música ",
    $p6 => '',
    $p7 => '2015-02-30',
]);
Assert::same([$p1 => 'Às vezes', $p2 => ['Louvor', 'Mídia'], $p3 => 4, $p4 => 0, $p5 => 'Professora de música'], $respostas);
Assert::exception(static fn () => QuestionarioService::validarRespostas($perguntas, [$p3 => '4']), InvalidArgumentException::class, 'Responda: Frequência');
Assert::exception(static fn () => QuestionarioService::validarRespostas($perguntas, [$p1 => 'Nunca', $p3 => '4']), InvalidArgumentException::class, 'Responda: Frequência');
Assert::exception(static fn () => QuestionarioService::validarRespostas($perguntas, [$p1 => 'Sempre', $p3 => '6']), InvalidArgumentException::class, 'Responda: Acolhimento');
Assert::exception(static fn () => QuestionarioService::validarRespostas($perguntas, [$p1 => 'Sempre', $p3 => '3.5']), InvalidArgumentException::class, 'Responda: Acolhimento');
Assert::exception(static fn () => QuestionarioService::validarRespostas([$perguntas[5]], []), InvalidArgumentException::class, 'Responda pelo menos uma pergunta.');

Assert::same(['nome' => '', 'email' => '', 'telefone' => '', 'consentiu' => false], QuestionarioService::validarIdentificacao('anonimo', ['nome' => 'Ana', 'email' => 'ana@exemplo.com', 'consentimento' => '1']));
Assert::same(['nome' => '', 'email' => '', 'telefone' => '', 'consentiu' => false], QuestionarioService::validarIdentificacao('opcional', []));
Assert::same(['nome' => 'Ana', 'email' => 'ana@exemplo.com', 'telefone' => '', 'consentiu' => true], QuestionarioService::validarIdentificacao('opcional', ['nome' => ' Ana ', 'email' => 'ana@exemplo.com', 'consentimento' => '1']));
Assert::exception(static fn () => QuestionarioService::validarIdentificacao('opcional', ['nome' => 'Ana']), InvalidArgumentException::class, 'Para enviar seu nome e contato, marque que concorda com o uso dos seus dados.');
Assert::exception(static fn () => QuestionarioService::validarIdentificacao('obrigatoria', ['nome' => 'Ana', 'consentimento' => '1']), InvalidArgumentException::class, 'Deixe um telefone ou e-mail.');
Assert::exception(static fn () => QuestionarioService::validarIdentificacao('obrigatoria', ['email' => 'ana@exemplo.com', 'consentimento' => '1']), InvalidArgumentException::class, 'Diga seu nome.');
Assert::exception(static fn () => QuestionarioService::validarIdentificacao('opcional', ['email' => 'ana@', 'consentimento' => '1']), InvalidArgumentException::class, 'Confira o e-mail: ele parece incompleto.');

$cabecalho = QuestionarioService::normalizarCabecalho(['titulo' => 'Censo de Membros 2027!', 'status' => 'publicado', 'identificacao' => 'x', 'encerraEm' => '2027-13-01']);
Assert::same('censo-de-membros-2027', $cabecalho['slug']);
Assert::same('rascunho', $cabecalho['status']);
Assert::same('opcional', $cabecalho['identificacao']);
Assert::same('', $cabecalho['encerraEm']);
Assert::same('avaliacao-do-retiro', QuestionarioService::normalizarCabecalho(['titulo' => 'x', 'slug' => 'Avaliação do Retiro'])['slug']);
Assert::exception(static fn () => QuestionarioService::normalizarCabecalho(['titulo' => ' ']), InvalidArgumentException::class, 'Dê um título ao questionário.');

$agora = new DateTimeImmutable('2027-03-10 12:00:00');
Assert::true(QuestionarioService::aceitaRespostas((new Questionario())->setStatus('aberto'), $agora));
Assert::true(QuestionarioService::aceitaRespostas((new Questionario())->setStatus('aberto')->setEncerraEm(new DateTime('2027-03-10 23:59:59')), $agora));
Assert::false(QuestionarioService::aceitaRespostas((new Questionario())->setStatus('aberto')->setEncerraEm(new DateTime('2027-03-09 23:59:59')), $agora));
Assert::false(QuestionarioService::aceitaRespostas((new Questionario())->setStatus('rascunho'), $agora));
Assert::false(QuestionarioService::aceitaRespostas((new Questionario())->setStatus('encerrado'), $agora));
