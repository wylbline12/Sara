<?php

declare(strict_types=1);

use ChurchCRM\Sara\Consolidacao\ConsolidacaoService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$hoje = new DateTimeImmutable('2026-12-08 15:30');
$situacao = static fn (?string $data): string => ConsolidacaoService::situacaoDoContato($data === null ? null : new DateTimeImmutable($data), $hoje);

Assert::same('sem-data', $situacao(null));
Assert::same('atrasado', $situacao('2026-12-07'));
Assert::same('hoje', $situacao('2026-12-08'));
Assert::same('em-breve', $situacao('2026-12-09'));
Assert::same('em-breve', $situacao('2026-12-11'));
Assert::same('depois', $situacao('2026-12-12'));

Assert::same(['visitante', 'contato', 'integracao', 'membro'], ConsolidacaoService::ETAPAS);
foreach (ConsolidacaoService::ETAPAS as $etapa) {
    Assert::notSame($etapa, ConsolidacaoService::nomeDaEtapa($etapa));
}
foreach ([...ConsolidacaoService::TIPOS_DE_CONTATO, 'etapa'] as $tipo) {
    Assert::notSame('', ConsolidacaoService::nomeDoTipo($tipo));
}
