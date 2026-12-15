<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Sistema\HistoricoDeAtualizacao;
use ChurchCRM\Sara\Sistema\AtualizacaoPorArquivo;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Service\SystemService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Utils\VersionUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/system/atualizar', function (RouteCollectorProxy $group): void {
    $group->get('', 'verAtualizacaoPorArquivo');
    $group->post('', 'enviarAtualizacaoPorArquivo')->add(new CSRFMiddleware());
});

function verAtualizacaoPorArquivo(Request $request, Response $response): Response
{
    $flash = FlashService::take();

    return (new PhpRenderer(__DIR__ . '/../views/'))->render($response, 'atualizar.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Atualizar o sistema'),
        'sPageSubtitle'       => gettext('Envie o arquivo da nova versão; os dados são mantidos'),
        'aBreadcrumbs'        => PageHeader::breadcrumbs([
            [gettext('Admin'), '/admin/'],
            [gettext('Atualizar o sistema')],
        ]),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'versaoInstalada'     => VersionUtils::getInstalledVersion(),
        'limiteEnvio'         => SystemService::getMaxUploadFileSize(true),
    ]);
}

function enviarAtualizacaoPorArquivo(Request $request, Response $response): Response
{
    $dados = (array) $request->getParsedBody();
    $arquivo = $request->getUploadedFiles()['pacote'] ?? null;
    $destino = SystemURLs::getRootPath() . '/admin/system/atualizar';
    $temporario = null;
    $instalada = VersionUtils::getInstalledVersion();
    $registrar = static function (bool $ok, string $para, string $mensagem) use ($instalada): void {
        try {
            HistoricoDeAtualizacao::registrar(AuthenticationManager::getCurrentUser()->getUserName(), $instalada, $para, $ok, $mensagem);
        } catch (\Throwable) {
            // o histórico não pode impedir a atualização nem esconder o erro dela
        }
    };
    try {
        if (empty($dados['fiz_backup'])) {
            throw new \RuntimeException(gettext('Confirme que você baixou um backup antes de atualizar.'));
        }
        if ($arquivo === null || $arquivo->getError() !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(gettext('Não foi possível receber o arquivo. Confira o tamanho máximo de envio da hospedagem.'));
        }
        if (strtolower(pathinfo((string) $arquivo->getClientFilename(), PATHINFO_EXTENSION)) !== 'zip') {
            throw new \RuntimeException(gettext('Envie o arquivo .zip da versão.'));
        }
        $temporario = sys_get_temp_dir() . '/sara-envio-' . bin2hex(random_bytes(8)) . '.zip';
        $arquivo->moveTo($temporario);
        ob_start();
        $versao = AtualizacaoPorArquivo::aplicar($temporario);
        ob_end_clean();
        $registrar(true, $versao, '');
        FlashService::set(sprintf(gettext('Sistema atualizado para a versão %s. Seus dados foram mantidos.'), $versao));
    } catch (\Throwable $e) {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        $registrar(false, (string) (AtualizacaoPorArquivo::versaoDoPacote((string) $temporario) ?? '?'), $e->getMessage());
        FlashService::set($e->getMessage(), 'danger');
    } finally {
        if ($temporario !== null && is_file($temporario)) {
            @unlink($temporario);
        }
    }

    return SlimUtils::renderRedirect($response, $destino);
}
