<?php

declare(strict_types=1);

use ChurchCRM\Config\Menu\Menu;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::null(Menu::secaoDe('Dashboard'), 'o Painel fica acima das áreas');
Assert::null(Menu::secaoDe('meu-plugin'), 'menu de plugin segue na área anterior');
Assert::same(Menu::secaoDe('People'), Menu::secaoDe('Groups'));
Assert::same(Menu::secaoDe('Ministries'), Menu::secaoDe('Calendar'));
Assert::same(Menu::secaoDe('Deposits'), Menu::secaoDe('Fundraiser'));
Assert::same(Menu::secaoDe('Consolidacao'), Menu::secaoDe('Revisao'), 'o funil da Revisão fica junto da consolidação');
Assert::same(Menu::secaoDe('Admin'), Menu::secaoDe('Assinaturas'));
Assert::notSame(Menu::secaoDe('People'), Menu::secaoDe('Ministries'));
Assert::notSame(Menu::secaoDe('Reports'), Menu::secaoDe('Admin'));
