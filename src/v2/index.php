<?php

require_once __DIR__ . '/../Include/LoadConfigs.php';

use ChurchCRM\Slim\MvcAppFactory;

$app = MvcAppFactory::create('/v2');

// Register routes
require __DIR__ . '/routes/common/mvc-helper.php';
require __DIR__ . '/routes/search.php';
require __DIR__ . '/routes/root.php';
require __DIR__ . '/routes/painel.php';
require __DIR__ . '/routes/onboarding.php';
require __DIR__ . '/routes/acessos.php';
require __DIR__ . '/routes/rede.php';
require __DIR__ . '/routes/cantina.php';
require __DIR__ . '/routes/site.php';
require __DIR__ . '/routes/pessoas.php';
require __DIR__ . '/routes/questionarios.php';
require __DIR__ . '/routes/consolidacao.php';
require __DIR__ . '/routes/celulas.php';
require __DIR__ . '/routes/contribuicoes.php';
require __DIR__ . '/routes/eventos.php';
require __DIR__ . '/routes/infantil.php';
require __DIR__ . '/routes/louvor.php';
require __DIR__ . '/routes/recursos.php';
require __DIR__ . '/routes/discipulado.php';
require __DIR__ . '/routes/oracao.php';
require __DIR__ . '/routes/gabinete.php';
require __DIR__ . '/routes/financeiro.php';
require __DIR__ . '/routes/indicadores.php';
require __DIR__ . '/routes/privacidade.php';
require __DIR__ . '/routes/licenca.php';
require __DIR__ . '/routes/assinaturas.php';
require __DIR__ . '/routes/revisao.php';

$app->add(new \ChurchCRM\Slim\Middleware\ModuloDoPlanoMiddleware());

$app->run();
