<?php

declare(strict_types=1);

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Sistema\CacheDeConfiguracoes;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

SystemURLs::init('', [], APP_ROOT);

$pasta = sys_get_temp_dir() . '/cache-config-' . bin2hex(random_bytes(6));
$valores = ['sChurchName' => 'Igreja Videira', 'plugin.gravatar.enabled' => '1', 'sSMTPPass' => null];

CacheDeConfiguracoes::configurar('sara_teste', '1.0.0', $pasta, false);
Assert::null(CacheDeConfiguracoes::ler(), 'sem cópia guardada, lê do banco');

$geracao = CacheDeConfiguracoes::geracao();
Assert::match('~^[0-9a-f]{16}$~', (string) $geracao);
CacheDeConfiguracoes::guardar($valores, $geracao);
Assert::same($valores, CacheDeConfiguracoes::ler(), 'a cópia guardada volta igual, inclusive null');

$arquivos = glob($pasta . '/config-*.json');
Assert::count(1, $arquivos);
Assert::same(0600, fileperms($arquivos[0]) & 0777, 'a cópia tem senhas: só o dono do processo lê');
Assert::true(is_file($pasta . '/.htaccess'));

CacheDeConfiguracoes::invalidar();
Assert::null(CacheDeConfiguracoes::ler(), 'uma gravação em config_cfg descarta a cópia');

$lidaAntes = CacheDeConfiguracoes::geracao();
CacheDeConfiguracoes::invalidar();
CacheDeConfiguracoes::guardar(['sChurchName' => 'valor antigo'], $lidaAntes);
Assert::null(CacheDeConfiguracoes::ler(), 'quem leu o banco antes de uma gravação não guarda o valor antigo');

CacheDeConfiguracoes::guardar($valores, CacheDeConfiguracoes::geracao());
CacheDeConfiguracoes::configurar('sara_teste', '1.0.1', $pasta, false);
Assert::null(CacheDeConfiguracoes::ler(), 'uma versão nova do sistema relê o banco');

CacheDeConfiguracoes::configurar('outro_banco', '1.0.0', $pasta, false);
Assert::null(CacheDeConfiguracoes::ler(), 'cada banco tem a sua cópia');

CacheDeConfiguracoes::configurar('sara_teste', '1.0.0', $pasta, false);
$arquivo = glob($pasta . '/config-*.json')[0];
$entrada = json_decode((string) file_get_contents($arquivo), true);
Assert::same($valores, CacheDeConfiguracoes::ler());
$entrada['em'] = time() - CacheDeConfiguracoes::VALIDADE_EM_SEGUNDOS - 1;
file_put_contents($arquivo, json_encode($entrada));
Assert::null(CacheDeConfiguracoes::ler(), 'uma cópia vencida é descartada');

file_put_contents($arquivo, '{corrompido');
Assert::null(CacheDeConfiguracoes::ler(), 'um arquivo estragado volta ao banco');

$bloqueada = $pasta . '/arquivo-comum';
file_put_contents($bloqueada, '');
CacheDeConfiguracoes::configurar('sara_teste', '1.0.0', $bloqueada . '/cache', false);
Assert::null(CacheDeConfiguracoes::geracao(), 'sem pasta gravável não há cache');
CacheDeConfiguracoes::guardar($valores, null);
CacheDeConfiguracoes::invalidar();
Assert::null(CacheDeConfiguracoes::ler());

SystemConfig::initFromStoredValues($valores + ['bRetiredByAnUpgrade' => '1']);
Assert::same('Igreja Videira', SystemConfig::getValue('sChurchName'));
Assert::true(SystemConfig::getBooleanValue('plugin.gravatar.enabled'), 'um plugin é lido da memória, sem consulta');
Assert::same('', SystemConfig::getValue('plugin.mailchimp.enabled'), 'plugin sem linha guardada continua vazio');
Assert::exception(static fn () => SystemConfig::getValue('bRetiredByAnUpgrade'), Exception::class);

SystemConfig::rememberStoredRow('plugin.mailchimp.enabled', '1');
Assert::true(SystemConfig::getBooleanValue('plugin.mailchimp.enabled'), 'uma gravação no mesmo pedido aparece na leitura');
SystemConfig::forgetStoredRow('plugin.gravatar.enabled');
Assert::false(SystemConfig::getBooleanValue('plugin.gravatar.enabled'), 'uma linha apagada some da leitura');

SystemConfig::init([]);
Assert::same('', SystemConfig::getValue('plugin.gravatar.enabled'), 'banco lido sem linhas de plugin');
