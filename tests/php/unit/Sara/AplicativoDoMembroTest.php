<?php

declare(strict_types=1);

use ChurchCRM\Sara\Aplicativo\AplicativoDoMembro;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('IB', AplicativoDoMembro::iniciais('Igreja Batista da Lagoinha'));
Assert::same('MS', AplicativoDoMembro::iniciais('Main St. Cathedral'));
Assert::same('AS', AplicativoDoMembro::iniciais('Assembleia'));
Assert::same('CV', AplicativoDoMembro::iniciais('Comunidade da Vila'));
Assert::same('S', AplicativoDoMembro::iniciais('  '));

Assert::same('Sede', AplicativoDoMembro::nomeCurto('Sede'));
Assert::same('Main St', AplicativoDoMembro::nomeCurto('Main St. Cathedral'));
Assert::same('Batista', AplicativoDoMembro::nomeCurto('Igreja Batista da Lagoinha'));
Assert::same('Sara Nossa', AplicativoDoMembro::nomeCurto('Comunidade Sara Nossa Terra'));
Assert::same('Presbiterian', AplicativoDoMembro::nomeCurto('Igreja Presbiteriana'));
