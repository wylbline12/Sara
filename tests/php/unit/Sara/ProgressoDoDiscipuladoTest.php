<?php

declare(strict_types=1);

use ChurchCRM\Sara\Discipulado\DiscipuladoService;
use ChurchCRM\Sara\Discipulado\Progresso;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$d = static fn (string $dia): DateTimeImmutable => new DateTimeImmutable($dia);

$nada = new Progresso([10, 11, 12], []);
Assert::same(0, $nada->feitas());
Assert::same(0, $nada->percentual());
Assert::same(10, $nada->proxima(), 'a primeira etapa na ordem da trilha');
Assert::false($nada->completa());
Assert::null($nada->concluidaEm());

$foraDeOrdem = new Progresso([10, 11, 12], [12 => $d('2026-03-01')]);
Assert::same(1, $foraDeOrdem->feitas());
Assert::same(33, $foraDeOrdem->percentual(), 'arredonda para baixo');
Assert::same(10, $foraDeOrdem->proxima(), 'a próxima é a primeira que falta, não a seguinte à última feita');

$retirada = new Progresso([10, 11], [10 => $d('2026-01-05'), 99 => $d('2026-01-01'), 11 => $d('2026-02-10')]);
Assert::same(2, $retirada->feitas(), 'etapa retirada da trilha não conta');
Assert::true($retirada->completa());
Assert::same('2026-02-10', $retirada->concluidaEm()?->format('Y-m-d'), 'conclusão é o dia da última etapa, mesmo feita fora de ordem');
Assert::same(100, $retirada->percentual());

Assert::false((new Progresso([], []))->completa(), 'trilha sem etapas nunca está completa');
Assert::same(0, (new Progresso([], []))->percentual());

Assert::same(DiscipuladoService::CONCLUIDA, $retirada->statusDepois(DiscipuladoService::ANDAMENTO));
Assert::same(DiscipuladoService::DESISTIU, $retirada->statusDepois(DiscipuladoService::DESISTIU), 'desistência só muda por decisão de alguém');
Assert::same(DiscipuladoService::ANDAMENTO, $foraDeOrdem->statusDepois(DiscipuladoService::CONCLUIDA), 'desfazer uma etapa reabre a caminhada');
Assert::same(DiscipuladoService::PAUSADA, $foraDeOrdem->statusDepois(DiscipuladoService::PAUSADA));

$etapas = DiscipuladoService::etapasDoFormulario([
    'etapa_id' => ['5', '0', '5', ''],
    'etapa_nome' => ['  Encontro ', '', 'Estudo', 'Batismo'],
    'etapa_descricao' => ['a', 'b', 'c'],
]);
Assert::same([
    ['id' => 5, 'nome' => 'Encontro', 'descricao' => 'a'],
    ['id' => 0, 'nome' => 'Estudo', 'descricao' => 'c'],
    ['id' => 0, 'nome' => 'Batismo', 'descricao' => ''],
], $etapas, 'linhas em branco somem e um id repetido vira etapa nova');
