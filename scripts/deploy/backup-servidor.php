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

// A Hostinger desativa exec, passthru, system e shell_exec; proc_open continua liberado.
function rodar(array $comando, array $ambiente = []): int
{
    $processo = proc_open($comando, [0 => ['file', '/dev/null', 'r'], 1 => STDOUT, 2 => STDERR], $tubos, null, $ambiente + getenv());
    return is_resource($processo) ? proc_close($processo) : 1;
}

$porta = ($valores['dbPort'] ?? '') !== '' ? ' -P ' . escapeshellarg($valores['dbPort']) : '';
$comando = 'set -o pipefail; mysqldump --single-transaction --routines --no-tablespaces'
    . ' -h ' . escapeshellarg($valores['sSERVERNAME']) . $porta
    . ' -u ' . escapeshellarg($valores['sUSER'])
    . ' ' . escapeshellarg($valores['sDATABASE'])
    . ' | gzip > ' . escapeshellarg($arquivoBanco);
// A senha vai por variável de ambiente para não aparecer na lista de processos.
$saida = rodar(['bash', '-c', $comando], ['MYSQL_PWD' => $valores['sPASSWORD']]);
if ($saida !== 0 || !is_file($arquivoBanco) || filesize($arquivoBanco) < 100) {
    @unlink($arquivoBanco);
    fwrite(STDERR, "Falhou o backup do banco.\n");
    exit(1);
}
chmod($arquivoBanco, 0600);

if (rodar(['tar', '-czf', $arquivoSite, '-C', $site, '.']) !== 0) {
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
