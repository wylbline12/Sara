<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\Backup\BackupJob;
use ChurchCRM\Backup\BackupType;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Backup\BackupsGuardados;
use ChurchCRM\Sara\Sistema\HistoricoDeAtualizacao;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/system/backups', function (RouteCollectorProxy $group): void {
    $group->get('', 'verBackupsGuardados');
    $group->post('/agora', 'fazerBackupAgora')->add(new CSRFMiddleware());
    $group->post('/ajustes', 'ajustarBackupAutomatico')->add(new CSRFMiddleware());
    $group->get('/baixar/{nome}', 'baixarBackupGuardado');
    $group->post('/apagar/{nome}', 'apagarBackupGuardado')->add(new CSRFMiddleware());
});

function verBackupsGuardados(Request $request, Response $response): Response
{
    $flash = FlashService::take();
    $erro = '';
    $backups = $historico = [];
    try {
        $backups = BackupsGuardados::listar();
        $historico = HistoricoDeAtualizacao::ler(10);
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }

    return (new PhpRenderer(__DIR__ . '/../views/'))->render($response, 'backups.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Backups do servidor'),
        'sPageSubtitle'       => gettext('Backups guardados fora do site, o automático diário e o histórico de atualizações'),
        'aBreadcrumbs'        => PageHeader::breadcrumbs([
            [gettext('Admin'), '/admin/'],
            [gettext('Backups do servidor')],
        ]),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'erro'                => $erro,
        'backups'             => $backups,
        'historico'           => $historico,
        'automatico'          => SystemConfig::getBooleanValue('bBackupAutomatico'),
        'retencao'            => (int) SystemConfig::getValue('iBackupRetencao'),
        'ultimoResultado'     => (string) SystemConfig::getValue('sUltimoBackupResultado'),
    ]);
}

function fazerBackupAgora(Request $request, Response $response): Response
{
    try {
        $trabalho = new BackupJob('manual-' . date('Ymd-His'), (string) BackupType::GZSQL);
        if (!$trabalho->execute()) {
            throw new \RuntimeException(gettext('O backup não terminou.'));
        }
        BackupsGuardados::guardar($trabalho);
        FlashService::set(gettext('Backup feito e guardado no servidor.'));
    } catch (\Throwable $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/admin/system/backups');
}

function ajustarBackupAutomatico(Request $request, Response $response): Response
{
    $dados = (array) $request->getParsedBody();
    SystemConfig::setValue('bBackupAutomatico', empty($dados['automatico']) ? '0' : '1');
    SystemConfig::setValue('iBackupRetencao', (string) max(1, min(60, (int) ($dados['retencao'] ?? 7))));
    FlashService::set(gettext('Ajustes salvos.'));

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/admin/system/backups');
}

function baixarBackupGuardado(Request $request, Response $response, array $args): Response
{
    $caminho = BackupsGuardados::caminho((string) $args['nome']);
    if ($caminho === null) {
        throw new HttpNotFoundException($request);
    }
    $nome = basename($caminho);

    return $response
        ->withHeader('Content-Type', 'application/octet-stream')
        ->withHeader('Content-Disposition', 'attachment; filename="' . $nome . '"')
        ->withHeader('Content-Length', (string) filesize($caminho))
        ->withHeader('Cache-Control', 'private, no-store')
        ->withBody(new \Slim\Psr7\Stream(fopen($caminho, 'rb')));
}

function apagarBackupGuardado(Request $request, Response $response, array $args): Response
{
    FlashService::set(BackupsGuardados::apagar((string) $args['nome']) ? gettext('Backup apagado.') : gettext('Backup não encontrado.'), 'success');

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/admin/system/backups');
}
