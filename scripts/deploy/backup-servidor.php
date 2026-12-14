<?php

/**
 * Backup feito no servidor da Hostinger antes de cada deploy automático.
 *
 * Roda pelo SSH (php backup-servidor.php <pasta do site> <pasta dos backups>).
 * Lê os dados do banco do Include/Config.php do site sem carregar o SARA,
 * grava o banco (mysqldump) e os arquivos do site em .tar.gz e mantém só
 * os 5 backups mais recentes de cada tipo. Sai com erro se algo falhar,
 * e aí o deploy para antes de mexer no site.
 */

if ($argc !== 3) {
    fwrite(STDERR, "Uso: php backup-servidor.php <pasta do site> <pasta dos backups>\n");
    exit(2);
}

$site = rtrim($argv[1], '/');
$destino = rtrim($argv[2], '/');
$config = $site . '/Include/Config.php';

if (!is_file($config)) {
    fwrite(STDERR, "Não achei $config. Confira HOSTINGER_PASTA_SITE.\n");
    exit(1);
}

$texto = (string) file_get_contents($config);
$valores = [];
foreach (['sSERVERNAME', 'dbPort', 'sUSER', 'sPASSWORD', 'sDATABASE'] as $nome) {
    if (preg_match('/^\$' . $nome . "\s*=\s*'((?:[^'\\\\]|\\\\.)*)'\s*;/m", $texto, $m) === 1) {
        $valores[$nome] = stripcslashes($m[1]);
    }
}
foreach (['sSERVERNAME', 'sUSER', 'sPASSWORD', 'sDATABASE'] as $obrigatorio) {
    if (($valores[$obrigatorio] ?? '') === '') {
        fwrite(STDERR, "Config.php sem \$$obrigatorio.\n");
        exit(1);
    }
}

if (!is_dir($destino) && !mkdir($destino, 0700, true)) {
    fwrite(STDERR, "Não consegui criar $destino.\n");
    exit(1);
}

$quando = date('Ymd-His');
$arquivoBanco = "$destino/banco-$quando.sql.gz";
$arquivoSite = "$destino/site-$quando.tar.gz";

// A senha vai por variável de ambiente para não aparecer na lista de processos.
putenv('MYSQL_PWD=' . $valores['sPASSWORD']);
$porta = ($valores['dbPort'] ?? '') !== '' ? ' -P ' . escapeshellarg($valores['dbPort']) : '';
$comando = 'set -o pipefail; mysqldump --single-transaction --routines --no-tablespaces'
    . ' -h ' . escapeshellarg($valores['sSERVERNAME']) . $porta
    . ' -u ' . escapeshellarg($valores['sUSER'])
    . ' ' . escapeshellarg($valores['sDATABASE'])
    . ' | gzip > ' . escapeshellarg($arquivoBanco);
passthru('bash -c ' . escapeshellarg($comando), $saida);
putenv('MYSQL_PWD');
if ($saida !== 0 || !is_file($arquivoBanco) || filesize($arquivoBanco) < 100) {
    @unlink($arquivoBanco);
    fwrite(STDERR, "Falhou o backup do banco.\n");
    exit(1);
}
chmod($arquivoBanco, 0600);

passthru('tar -czf ' . escapeshellarg($arquivoSite) . ' -C ' . escapeshellarg($site) . ' .', $saida);
if ($saida !== 0) {
    @unlink($arquivoSite);
    fwrite(STDERR, "Falhou o backup dos arquivos do site.\n");
    exit(1);
}
chmod($arquivoSite, 0600);

foreach (['banco-*.sql.gz', 'site-*.tar.gz'] as $padrao) {
    $lista = glob("$destino/$padrao") ?: [];
    rsort($lista);
    foreach (array_slice($lista, 5) as $velho) {
        unlink($velho);
    }
}

echo "Backup pronto: $arquivoBanco e $arquivoSite\n";
