<?php

declare(strict_types=1);

use ChurchCRM\Sara\Painel\ContasDoPainel;
use ChurchCRM\Sara\Painel\LayoutDoPainel;
use ChurchCRM\Sara\Painel\PainelService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$padrao = ['pa', 'fq', 'nc', 'ce', 'ln'];

Assert::same(['visiveis' => $padrao, 'ocultos' => []], LayoutDoPainel::aplicar($padrao, [], []), 'sem nada salvo vale a ordem padrão');
Assert::same(
    ['visiveis' => ['ln', 'pa', 'fq', 'ce'], 'ocultos' => ['nc']],
    LayoutDoPainel::aplicar($padrao, ['ln', 'pa', 'nc', 'fq', 'ce'], ['nc'])
);
Assert::same(
    ['visiveis' => ['ce', 'pa', 'fq', 'nc', 'ln'], 'ocultos' => []],
    LayoutDoPainel::aplicar($padrao, ['ce', 'xx', 'ce'], []),
    'código desconhecido some, repetido conta uma vez e os que faltam entram no fim na ordem padrão'
);
Assert::same(
    ['visiveis' => ['pa'], 'ocultos' => []],
    LayoutDoPainel::aplicar(['pa'], ['es', 'pa'], ['es']),
    'cartão que o usuário não pode mais ver não volta nem como oculto'
);

Assert::same(['fq', 'pa'], LayoutDoPainel::normalizar(['fq', 'pa', 'fq', 'zz', 7, ['x']], $padrao));
Assert::same([], LayoutDoPainel::normalizar('pa,fq', $padrao));

$todos = array_keys(PainelService::definicoes());
foreach ($todos as $codigo) {
    Assert::match('~^[a-z]{2}$~', $codigo);
}
Assert::same(47, strlen(LayoutDoPainel::empacotar(array_slice($todos, 0, 16))), "16 cartões cabem no valor de 50 caracteres");
$pacote = LayoutDoPainel::empacotar(['pa', 'fq', 'nc']);
Assert::same('pa,fq,nc', $pacote);
Assert::same(['pa', 'fq', 'nc'], LayoutDoPainel::desempacotar($pacote));
Assert::same([], LayoutDoPainel::desempacotar(''));
Assert::same(['pa'], LayoutDoPainel::desempacotar('pa,<b>,PA,abc'));
Assert::true(strlen(LayoutDoPainel::empacotar(array_fill(0, 20, 'ab'))) <= 50, 'o valor nunca passa de 50 caracteres');

$ids = array_column(PainelService::definicoes(), 'id');
Assert::same(count($ids), count(array_unique($ids)), 'cada cartão tem um id próprio na página');

$hoje = new DateTimeImmutable('2026-12-23');
$presencas = [
    ['dia' => '2026-12-21', 'pessoa' => 1],
    ['dia' => '2026-12-21', 'pessoa' => 1],
    ['dia' => '2026-12-20', 'pessoa' => 2],
    ['dia' => '2026-12-10', 'pessoa' => 3],
    ['dia' => '2026-11-20', 'pessoa' => 1],
    ['dia' => '2026-11-10', 'pessoa' => 4],
    ['dia' => '2026-12-24', 'pessoa' => 9],
];
$f = ContasDoPainel::frequencia($presencas, $hoje);
Assert::same(3, $f['atual'], 'cada pessoa conta uma vez nos últimos 30 dias, e o futuro não entra');
Assert::same(2, $f['anterior']);
Assert::same(50.0, $f['variacao']);
Assert::count(ContasDoPainel::SEMANAS, $f['semanas']);
Assert::same('2026-12-17', $f['semanas'][7]['inicio']->format('Y-m-d'), 'a última semana termina hoje');
Assert::same(2, $f['semanas'][7]['pessoas']);
Assert::same(1, $f['semanas'][6]['pessoas']);

$doRamo = ContasDoPainel::frequencia($presencas, $hoje, [1, 4]);
Assert::same(1, $doRamo['atual'], 'líder restrito só conta quem ele pode ver');
Assert::same(2, $doRamo['anterior']);
Assert::true(ContasDoPainel::diasDeHistorico() >= 7 * ContasDoPainel::SEMANAS);

Assert::true(ContasDoPainel::ehDizimo('Dízimos'));
Assert::true(ContasDoPainel::ehDizimo('DIZIMO'));
Assert::true(ContasDoPainel::ehDizimo('Fundo de dízimo e ofertas'));
Assert::false(ContasDoPainel::ehDizimo('Ofertas'));
Assert::false(ContasDoPainel::ehDizimo(''));

$fundos = ContasDoPainel::porFundo([
    ['fundo' => 'Dízimo', 'valor' => 100.5],
    ['fundo' => 'Ofertas', 'valor' => 300.0],
    ['fundo' => 'Dízimo', 'valor' => 50.0],
]);
Assert::same(150.5, $fundos['dizimos']);
Assert::true($fundos['temFundo']);
Assert::same(['Ofertas' => 300.0, 'Dízimo' => 150.5], $fundos['porFundo']);
Assert::false(ContasDoPainel::porFundo([['fundo' => 'Ofertas', 'valor' => 10.0]])['temFundo']);

Assert::same(-2, ContasDoPainel::diasAte(new DateTimeImmutable('2026-12-21'), $hoje));
Assert::same(0, ContasDoPainel::diasAte(new DateTimeImmutable('2026-12-23 18:00'), $hoje));
Assert::same(7, ContasDoPainel::diasAte(new DateTimeImmutable('2026-12-30'), $hoje));

Assert::same('MS', PainelService::iniciais('maria da silva'));
Assert::same('J', PainelService::iniciais('João'));
