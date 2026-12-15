<?php

declare(strict_types=1);

use ChurchCRM\Sara\Backup\CofreDeBackup;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$dir = sys_get_temp_dir() . '/cofre_' . bin2hex(random_bytes(6));
mkdir($dir);
$senha = 'senha-bem-longa';

$original = $dir . '/original.sql';
file_put_contents($original, random_bytes(100) . str_repeat('membro;', 400000));
CofreDeBackup::cifrar($original, $dir . '/a.enc', $senha);
CofreDeBackup::decifrar($dir . '/a.enc', $dir . '/a.sql', $senha);
Assert::true(CofreDeBackup::estaCifrado($dir . '/a.enc'));
Assert::false(CofreDeBackup::estaCifrado($original));
Assert::same(hash_file('sha256', $original), hash_file('sha256', $dir . '/a.sql'));
Assert::false(str_contains((string) file_get_contents($dir . '/a.enc'), 'membro;'));

file_put_contents($dir . '/vazio.sql', '');
CofreDeBackup::cifrar($dir . '/vazio.sql', $dir . '/v.enc', $senha);
CofreDeBackup::decifrar($dir . '/v.enc', $dir . '/v.sql', $senha);
Assert::same('', file_get_contents($dir . '/v.sql'));

Assert::exception(
    fn () => CofreDeBackup::decifrar($dir . '/a.enc', $dir . '/errada.sql', 'outra-senha-longa'),
    RuntimeException::class
);
Assert::false(file_exists($dir . '/errada.sql'));

$bytes = (string) file_get_contents($dir . '/a.enc');
file_put_contents($dir . '/truncado.enc', substr($bytes, 0, strlen($bytes) - 100));
$adulterado = $bytes;
$adulterado[200] = $adulterado[200] === 'a' ? 'b' : 'a';
file_put_contents($dir . '/adulterado.enc', $adulterado);
foreach (['truncado', 'adulterado'] as $nome) {
    Assert::exception(
        fn () => CofreDeBackup::decifrar($dir . "/$nome.enc", $dir . "/$nome.sql", $senha),
        RuntimeException::class
    );
    Assert::false(file_exists($dir . "/$nome.sql"));
}

Assert::exception(fn () => CofreDeBackup::cifrar($original, $dir . '/c.enc', 'curta'), RuntimeException::class);
Assert::exception(fn () => CofreDeBackup::decifrar($original, $dir . '/d.sql', $senha), RuntimeException::class);

foreach (glob($dir . '/*') ?: [] as $f) {
    unlink($f);
}
rmdir($dir);
