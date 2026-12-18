<?php

declare(strict_types=1);

use ChurchCRM\Sara\Venda\Licenca;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$par = sodium_crypto_sign_keypair();
$publica = base64_encode(sodium_crypto_sign_publickey($par));
$privada = sodium_crypto_sign_secretkey($par);
$b64 = static fn (string $t): string => rtrim(strtr(base64_encode($t), '+/', '-_'), '=');
$emitir = static function (array $dados, string $chave) use ($b64): string {
    $json = json_encode($dados, JSON_UNESCAPED_UNICODE);

    return $b64($json) . '.' . $b64(sodium_crypto_sign_detached($json, $chave));
};
$hoje = new DateTimeImmutable('2026-06-10');
$dados = ['v' => 1, 'cliente' => 'Igreja Teste', 'plano' => 'completo', 'expira' => '2026-12-31'];
$token = $emitir($dados, $privada);

$estado = Licenca::estado($token, $hoje, $publica);
Assert::same('ativa', $estado['situacao']);
Assert::same('completo', $estado['plano']);
Assert::true(Licenca::tem('cantina', $estado));
Assert::true(Licenca::tem('revisao', $estado), 'Revisão de Vidas vem no Completo');

$antigo = Licenca::estado($emitir(['plano' => 'rede'] + $dados, $privada), $hoje, $publica);
Assert::same('ativa', $antigo['situacao'], 'licença do antigo plano Rede continua valendo');
Assert::same(Licenca::MODULOS_DO_PLANO['completo'], $antigo['modulos']);
Assert::same(['essencial', 'completo'], Licenca::PLANOS_A_VENDA);

$essencial = Licenca::estado($emitir(['plano' => 'essencial'] + $dados, $privada), $hoje, $publica);
Assert::false(Licenca::tem('cantina', $essencial));

$tolerancia = Licenca::estado($token, new DateTimeImmutable('2027-01-10'), $publica);
Assert::same('tolerancia', $tolerancia['situacao']);
Assert::true(Licenca::tem('cantina', $tolerancia));

$vencida = Licenca::estado($token, new DateTimeImmutable('2027-02-01'), $publica);
Assert::same('vencida', $vencida['situacao']);
Assert::false(Licenca::tem('cantina', $vencida));

[$corpo, $assin] = explode('.', $token);
$adulterado = $b64(json_encode(['plano' => 'rede'] + $dados)) . '.' . $assin;
Assert::same('invalida', Licenca::estado($adulterado, $hoje, $publica)['situacao']);
Assert::null(Licenca::verificar($adulterado, $publica));

$outra = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());
Assert::null(Licenca::verificar($emitir($dados, $outra), $publica));
Assert::null(Licenca::verificar('lixo', $publica));
Assert::null(Licenca::verificar($emitir(['plano' => 'inexistente'] + $dados, $privada), $publica));
Assert::null(Licenca::verificar($emitir(['expira' => 'amanhã'] + $dados, $privada), $publica));

$interno = Licenca::estado('', $hoje, $publica);
Assert::same('sem-licenca', $interno['situacao']);
Assert::true(Licenca::tem('revisao', $interno));

Assert::same('cantina', Licenca::moduloDoEndereco('/cantina'));
Assert::same('cantina', Licenca::moduloDoEndereco('/cantina/relatorio'));
Assert::null(Licenca::moduloDoEndereco('/rede'), 'a rede de equipes vale em todos os planos');
Assert::null(Licenca::moduloDoEndereco('/indicadores'));
Assert::same('revisao', Licenca::moduloDoEndereco('/revisao/3'));
Assert::null(Licenca::moduloDoEndereco('/cantinaextra'));
Assert::null(Licenca::moduloDoEndereco('/licenca'));
