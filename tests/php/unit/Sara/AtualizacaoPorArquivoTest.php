<?php

declare(strict_types=1);

use ChurchCRM\Sara\Sistema\AtualizacaoPorArquivo;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::true(AtualizacaoPorArquivo::aceita('7.9.0.30', '7.9.0.29'));
Assert::true(AtualizacaoPorArquivo::aceita('7.9.0.29', '7.9.0.29'));
Assert::false(AtualizacaoPorArquivo::aceita('7.9.0.28', '7.9.0.29'));
Assert::true(AtualizacaoPorArquivo::aceita('7.10.0.1', '7.9.0.29'));

function criarZip(array $arquivos): string
{
    $caminho = tempnam(sys_get_temp_dir(), 'sara') . '.zip';
    $zip = new ZipArchive();
    $zip->open($caminho, ZipArchive::CREATE);
    foreach ($arquivos as $nome => $conteudo) {
        $zip->addFromString($nome, $conteudo);
    }
    $zip->close();

    return $caminho;
}

$bom = criarZip(['churchcrm/composer.json' => '{"version":"7.9.0.30"}']);
Assert::same('7.9.0.30', AtualizacaoPorArquivo::versaoDoPacote($bom));
$semVersao = criarZip(['churchcrm/composer.json' => '{"name":"x"}']);
Assert::null(AtualizacaoPorArquivo::versaoDoPacote($semVersao));
$outro = criarZip(['qualquer.txt' => 'oi']);
Assert::null(AtualizacaoPorArquivo::versaoDoPacote($outro));
$invalido = tempnam(sys_get_temp_dir(), 'sara');
file_put_contents($invalido, 'não é zip');
Assert::null(AtualizacaoPorArquivo::versaoDoPacote($invalido));
foreach ([$bom, $semVersao, $outro, $invalido] as $f) {
    @unlink($f);
}

$naRaiz = criarZip(['composer.json' => '{"version":"7.9.0.37"}', 'index.php' => '<?php']);
Assert::same('7.9.0.37', AtualizacaoPorArquivo::versaoDoPacote($naRaiz));
@unlink($naRaiz);
