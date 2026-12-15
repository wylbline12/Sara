<?php

declare(strict_types=1);

use ChurchCRM\Sara\Backup\BackupsGuardados;
use ChurchCRM\Sara\Sistema\HistoricoDeAtualizacao;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$pasta = sys_get_temp_dir() . '/bkg_' . bin2hex(random_bytes(6));
mkdir($pasta);
foreach (['auto-20260101-000000.sql.gz' => 1000, 'auto-20260102-000000.sql.gz' => 2000, 'auto-20260103-000000.sql.gz' => 3000, 'manual-x.sql.gz' => 500] as $nome => $hora) {
    file_put_contents($pasta . '/' . $nome, 'x');
    touch($pasta . '/' . $nome, $hora);
}
file_put_contents($pasta . '/leia-me.txt', 'x');

Assert::same(['auto-20260103-000000.sql.gz', 'auto-20260102-000000.sql.gz', 'auto-20260101-000000.sql.gz', 'manual-x.sql.gz'], array_column(BackupsGuardados::listar($pasta), 'nome'));

Assert::true(BackupsGuardados::nomeValido('auto-1.sql.gz'));
Assert::false(BackupsGuardados::nomeValido('../etc/passwd'));
Assert::false(BackupsGuardados::nomeValido('a/b.sql'));
Assert::false(BackupsGuardados::nomeValido('.htaccess'));
Assert::null(BackupsGuardados::caminho('../x.sql', $pasta));
Assert::null(BackupsGuardados::caminho('nao-existe.sql', $pasta));

Assert::same(1, BackupsGuardados::podar(2, $pasta));
Assert::same(3, count(BackupsGuardados::listar($pasta)));
Assert::true(is_file($pasta . '/manual-x.sql.gz'));
Assert::same(1, BackupsGuardados::podar(0, $pasta), 'mesmo pedindo zero, mantém ao menos 1');
Assert::same(1, count(array_filter(BackupsGuardados::listar($pasta), fn ($b) => str_starts_with($b['nome'], 'auto-'))));
Assert::true(is_file($pasta . '/auto-20260103-000000.sql.gz'));

Assert::true(BackupsGuardados::apagar('manual-x.sql.gz', $pasta));
Assert::false(BackupsGuardados::apagar('manual-x.sql.gz', $pasta));

Assert::true(BackupsGuardados::precisaDeBackup(true, '2026-01-01', '2026-01-02'));
Assert::false(BackupsGuardados::precisaDeBackup(true, '2026-01-02', '2026-01-02'));
Assert::false(BackupsGuardados::precisaDeBackup(false, '', '2026-01-02'));

HistoricoDeAtualizacao::registrar('Master', '7.9.0.41', '7.9.0.42', true, '', $pasta);
HistoricoDeAtualizacao::registrar('Master', '7.9.0.42', '7.9.0.43', false, 'zip ruim', $pasta);
$h = HistoricoDeAtualizacao::ler(10, $pasta);
Assert::same('7.9.0.43', $h[0]['para']);
Assert::false($h[0]['ok']);
Assert::same(2, count($h));
