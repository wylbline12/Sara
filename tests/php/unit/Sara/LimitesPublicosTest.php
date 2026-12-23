<?php

declare(strict_types=1);

use ChurchCRM\Sara\Sistema\LimiteDePedidos;
use ChurchCRM\Sara\Sistema\LimitesPublicos;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$pasta = sys_get_temp_dir() . '/limites-' . bin2hex(random_bytes(6));
$limite = new LimiteDePedidos($pasta);
$agora = time();

for ($i = 1; $i <= 5; $i++) {
    Assert::same(0, $limite->contar('login', '203.0.113.7', 5, 60, $agora)['espera'], "o pedido $i passa");
}
$recusa = $limite->contar('login', '203.0.113.7', 5, 60, $agora + 10);
Assert::same(50, $recusa['espera'], 'o sexto espera o fim da janela');
Assert::true($recusa['primeiraRecusa']);
Assert::false($limite->contar('login', '203.0.113.7', 5, 60, $agora + 20)['primeiraRecusa'], 'só a primeira recusa é registrada no log');
Assert::same(40, $limite->contar('login', '203.0.113.7', 5, 60, $agora + 20)['espera'], 'recusas não esticam a janela');
Assert::same(0, $limite->contar('login', '198.51.100.2', 5, 60, $agora + 20)['espera'], 'outro endereço tem a própria conta');
Assert::same(0, $limite->contar('site', '203.0.113.7', 5, 60, $agora + 20)['espera'], 'outro balde tem a própria conta');
Assert::same(0, $limite->contar('login', '203.0.113.7', 5, 60, $agora + 60)['espera'], 'a janela acaba e a conta recomeça');

Assert::true(is_file($pasta . '/.htaccess'), 'a pasta não é servida');
foreach (glob($pasta . '/*.cnt') as $arquivo) {
    Assert::false(str_contains(basename($arquivo), '203.0.113.7'), 'o endereço não fica no nome do arquivo');
    touch($arquivo, $agora - 7200);
}
$limite->limpar($agora);
Assert::same([], glob($pasta . '/*.cnt'), 'contas paradas há mais de uma hora são apagadas');

$semPasta = new LimiteDePedidos('/proc/sem-permissao/limites');
for ($i = 1; $i <= 7; $i++) {
    Assert::same(0, $semPasta->contar('login', '203.0.113.7', 5, 60)['espera'], 'sem onde gravar, o pedido passa');
}

Assert::same(LimitesPublicos::BALDE_LOGIN, LimitesPublicos::balde('POST', 'session/begin', false));
Assert::same(LimitesPublicos::BALDE_LOGIN, LimitesPublicos::balde('POST', '/session/two-factor/', false));
Assert::same(LimitesPublicos::BALDE_LOGIN, LimitesPublicos::balde('POST', 'session/forgot-password/reset-request', false));
Assert::same(LimitesPublicos::BALDE_LOGIN, LimitesPublicos::balde('POST', 'api/public/user/login', false));
Assert::same(LimitesPublicos::BALDE_LOGIN, LimitesPublicos::balde('POST', 'api//public/user/%6Cogin', false), 'barras repetidas e escapes não escapam do limite');
Assert::null(LimitesPublicos::balde('GET', 'session/begin', false), 'abrir a tela de entrada não conta');
Assert::same(LimitesPublicos::BALDE_PORTAL, LimitesPublicos::balde('POST', 'portal/login/code', false));
Assert::same(LimitesPublicos::BALDE_INSCRICAO, LimitesPublicos::balde('POST', 'revisao/inscricao/12', true));
Assert::same(LimitesPublicos::BALDE_INSCRICAO, LimitesPublicos::balde('POST', 'revisao/ficha/AbCdEfGhIjKlMnOpQrStUvWxY/pagar', true));
Assert::same(LimitesPublicos::BALDE_INSCRICAO, LimitesPublicos::balde('POST', 'inscricao/7', true));
Assert::same(LimitesPublicos::BALDE_INSCRICAO, LimitesPublicos::balde('POST', 'formulario', true));
Assert::same(LimitesPublicos::BALDE_INSCRICAO, LimitesPublicos::balde('POST', 'api/public/register/family', false));
Assert::same(LimitesPublicos::BALDE_SITE, LimitesPublicos::balde('GET', 'revisao/inscricao/12', true), 'abrir o link de inscrição conta como página do site');
Assert::same(LimitesPublicos::BALDE_API, LimitesPublicos::balde('GET', 'api/public/data/countries', false));
Assert::same(LimitesPublicos::BALDE_SITE, LimitesPublicos::balde('GET', '', true));
Assert::same(LimitesPublicos::BALDE_SITE, LimitesPublicos::balde('HEAD', 'blog/natal', true));
Assert::null(LimitesPublicos::balde('POST', 'contribuir/aviso/mercadopago', true), 'aviso do provedor de pagamento nunca é barrado');
Assert::null(LimitesPublicos::balde('POST', 'assinaturas/aviso', true));
Assert::null(LimitesPublicos::balde('POST', 'api/public/csp-report', false));
Assert::null(LimitesPublicos::balde('GET', 'v2/dashboard', false), 'telas da equipe não têm este limite');
Assert::null(LimitesPublicos::balde('POST', 'api/persons/1/note', false), 'a API de quem entrou não tem este limite');

Assert::true(LimitesPublicos::enderecoPublico('203.0.113.7'));
Assert::true(LimitesPublicos::enderecoPublico('2804:14c::1'));
Assert::false(LimitesPublicos::enderecoPublico('127.0.0.1'), 'o próprio servidor não conta');
Assert::false(LimitesPublicos::enderecoPublico('172.18.0.1'), 'a rede interna (Docker, proxy não confiável) não conta');
Assert::false(LimitesPublicos::enderecoPublico('::1'));
Assert::false(LimitesPublicos::enderecoPublico(''));
