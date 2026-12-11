<?php

[$zipPath, $target] = array_slice($argv, 1, 2) + [null, null];

if ($zipPath === null || $target === null) {
    fwrite(STDERR, "uso: php -- <pacote.zip> <pasta do site>\n");
    exit(2);
}
if (!is_file($zipPath)) {
    fwrite(STDERR, "Pacote não encontrado no servidor: $zipPath\n");
    exit(1);
}
if (!is_dir($target) || !is_writable($target)) {
    fwrite(STDERR, "A pasta do site não existe ou não aceita escrita: $target\n");
    exit(1);
}
if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "O PHP do servidor não tem a extensão zip.\n");
    exit(1);
}

$zip = new ZipArchive();
if ($zip->open($zipPath) !== true) {
    fwrite(STDERR, "Não foi possível abrir o pacote: $zipPath\n");
    exit(1);
}
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    if (substr($name, 0, 1) === '/' || preg_match('#(^|/)\.\.(/|$)#', $name)) {
        fwrite(STDERR, "Caminho inválido no pacote: $name\n");
        exit(1);
    }
}
$count = $zip->numFiles;
if (!$zip->extractTo($target)) {
    fwrite(STDERR, "Falha ao extrair o pacote em $target\n");
    exit(1);
}
$zip->close();
unlink($zipPath);

echo "$count arquivos extraídos em $target\n";
