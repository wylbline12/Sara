<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\InscricaoDoEvento;
use ChurchCRM\Sara\Eventos\InscricaoService;
use ChurchCRM\Sara\Site\SiteService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same(['valor' => 100.0, 'desconto' => 0.0], InscricaoService::calcular(100.0));
Assert::same(['valor' => 90.0, 'desconto' => 10.0], InscricaoService::calcular(100.0, InscricaoService::CUPOM_PERCENTUAL, 10.0));
Assert::same(['valor' => 0.0, 'desconto' => 80.0], InscricaoService::calcular(80.0, InscricaoService::CUPOM_PERCENTUAL, 150.0), 'percentual acima de 100 vira 100');
Assert::same(['valor' => 66.67, 'desconto' => 33.33], InscricaoService::calcular(100.0, InscricaoService::CUPOM_PERCENTUAL, 33.333));
Assert::same(['valor' => 75.0, 'desconto' => 25.0], InscricaoService::calcular(100.0, InscricaoService::CUPOM_VALOR, 25.0));
Assert::same(['valor' => 0.0, 'desconto' => 20.0], InscricaoService::calcular(20.0, InscricaoService::CUPOM_VALOR, 50.0), 'desconto em reais não passa do preço');
Assert::same(['valor' => 0.0, 'desconto' => 0.0], InscricaoService::calcular(0.0, InscricaoService::CUPOM_VALOR, 10.0));

Assert::same('JOVENS10', InscricaoService::normalizarCupom(' jovens10 '));
Assert::same('PRE-VENDA_2', InscricaoService::normalizarCupom('pré-venda_2!'));

Assert::same('Gratuito', InscricaoService::preco(0.0));
Assert::same('Cancelada', InscricaoService::nomeDoStatus(InscricaoService::CANCELADA));
Assert::same('Aguardando pagamento', InscricaoService::nomeDoStatus(InscricaoService::PENDENTE));

$evento = (new Event())->setEnd(new DateTimeImmutable('2026-12-20 22:00'))->setInActive(0);
$config = (new InscricaoDoEvento())->setAberta(true);
Assert::same('2026-12-20', InscricaoService::encerraEm($config, $evento)?->format('Y-m-d'), 'sem prazo próprio, vale o fim do evento');
$config->setEncerraEm(new DateTimeImmutable('2026-12-10 23:59:59'));
Assert::same('2026-12-10', InscricaoService::encerraEm($config, $evento)?->format('Y-m-d'));

$servico = new InscricaoService();
Assert::same('As inscrições para este evento não estão abertas.', $servico->motivoDeFechada(null, $evento));
Assert::same('As inscrições para este evento já encerraram.', $servico->motivoDeFechada($config, $evento, new DateTimeImmutable('2026-12-11')));
Assert::same('Este evento foi desativado.', $servico->motivoDeFechada($config, (clone $evento)->setInActive(1), new DateTimeImmutable('2026-12-01')));

Assert::true(SiteService::reservado('inscricao'));
Assert::true(SiteService::reservado('ingresso'));
