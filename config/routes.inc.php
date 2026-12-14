<?php
/**
 * Application routes. The routes of each module are in
 * plugins/<Module>/config/routes.inc.php.
 *
 * Portuguese URLs map to English controllers; the management area (/gestao)
 * is a prefix and the platform administration is the root of its own host.
 *
 * @license EUPL-1.2
 */

namespace App\Config;

use App\Core\Site\SiteArea;
use App\Core\Tenancy\Middleware\ResolveTenant;
use Nata\Core\Configure;
use Nata\Routing\Router;

/**
 * Product site (junta-aberta.pt): the paths of the site plugin, mounted on its
 * own host (App\Core\Site\SiteArea; nothing without Site.host).
 */
    SiteArea::routes();

/**
 * Platform administration (EN prefix 'platform'): at the root of its own host
 * (Tenancy.platformHost), declared before the tenants' routes because some
 * paths are the same (/, /entrar, /sair); CheckArea recognises them by the
 * prefix and keeps them on that host. The old addresses /plataforma/... answer
 * with a permanent redirect to the same page without the prefix.
 */
    $platformHost = ResolveTenant::normalizeHost((string)Configure::read('Tenancy.platformHost'));
    if ($platformHost !== '') {
        Router::scope($platformHost, ['prefix' => 'platform'], function () {
            Router::connect('/', ['controller' => 'dashboard', 'action' => 'index']);
            Router::connect('/entrar', ['controller' => 'auth', 'action' => 'login']);
            Router::connect('/verificar', ['controller' => 'auth', 'action' => 'verify']);
            Router::connect('/configurar-2fa', ['controller' => 'auth', 'action' => 'setup2fa']);
            Router::connect('/sair', ['controller' => 'auth', 'action' => 'logout']);
            Router::connect('/freguesias', ['controller' => 'tenants', 'action' => 'index']);
            Router::connect('/freguesias/nova', ['controller' => 'tenants', 'action' => 'add']);
            Router::connect('/freguesias/:id', ['controller' => 'tenants', 'action' => 'view'], ['pass' => ['id'], 'id' => '[0-9]+']);
            Router::connect('/freguesias/:id/editar', ['controller' => 'tenants', 'action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
            Router::connect('/freguesias/:id/modulos', ['controller' => 'tenants', 'action' => 'features'], ['pass' => ['id'], 'id' => '[0-9]+']);
            Router::connect('/freguesias/:id/contas/nova', ['controller' => 'tenants', 'action' => 'invite'], ['pass' => ['id'], 'id' => '[0-9]+']);
            Router::connect('/freguesias/:id/estado', ['controller' => 'tenants', 'action' => 'state'], ['pass' => ['id'], 'id' => '[0-9]+']);
            Router::connect('/campanhas', ['controller' => 'campaigns', 'action' => 'index']);
            Router::connect('/auditoria', ['controller' => 'audit', 'action' => 'index']);
            Router::connect('/plataforma', ['controller' => 'auth', 'action' => 'oldAddress']);
            Router::connect('/plataforma/*', ['controller' => 'auth', 'action' => 'oldAddress']);
        });
    }
    unset($platformHost);

/**
 * Home page of the tenant.
 */
    Router::connect('/', ['controller' => 'home', 'action' => 'index']);
    Router::connect('/proximos-avisos', ['controller' => 'home', 'action' => 'notices']);
    Router::connect('/seccao/:slug', ['controller' => 'home', 'action' => 'section'], ['pass' => ['slug']]);
    Router::connect('/pesquisa', ['controller' => 'search', 'action' => 'index']);
    Router::connect('/acessibilidade', ['controller' => 'legal', 'action' => 'accessibility']);
    Router::connect('/privacidade', ['controller' => 'legal', 'action' => 'privacy']);
    Router::connect('/termos', ['controller' => 'legal', 'action' => 'terms']);
    Router::connect('/robots.txt', ['controller' => 'legal', 'action' => 'robots']);
    Router::connect('/manifest.webmanifest', ['controller' => 'web_app', 'action' => 'manifest']);
    Router::connect('/sw.js', ['controller' => 'web_app', 'action' => 'serviceWorker']);
    Router::connect('/sem-ligacao', ['controller' => 'web_app', 'action' => 'offline']);
    Router::connect('/balcao', ['controller' => 'account', 'action' => 'index']);
    Router::connect('/balcao/documentos', ['controller' => 'account', 'action' => 'documents']);
    Router::connect('/consultar-pedido', ['controller' => 'request_status', 'action' => 'index']);

/**
 * Accounts of the tenants.
 */
    Router::connect('/entrar', ['controller' => 'auth', 'action' => 'login']);
    Router::connect('/sair', ['controller' => 'auth', 'action' => 'logout']);
    Router::connect('/criar-conta', ['controller' => 'auth', 'action' => 'register']);
    Router::connect('/criar-conta/enviado', ['controller' => 'auth', 'action' => 'registerSent']);
    Router::connect('/definir-palavra-passe/:token', ['controller' => 'auth', 'action' => 'setPassword'], [
        'pass' => ['token'],
        'token' => '[A-Za-z0-9_-]{43}',
    ]);

/**
 * Management area of a tenant (PT url /gestao → EN prefix 'admin').
 */
    Router::scope('/gestao', ['prefix' => 'admin'], function () {
        Router::connect('/', ['controller' => 'dashboard', 'action' => 'index']);
        Router::connect('/freguesia', ['controller' => 'settings', 'action' => 'index']);
        Router::connect('/horario', ['controller' => 'hours', 'action' => 'index']);
        Router::connect('/horario/dias-especiais', ['controller' => 'hours', 'action' => 'specialDay']);
        Router::connect('/horario/dias-especiais/:id/apagar', ['controller' => 'hours', 'action' => 'deleteSpecialDay'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/informacao', ['controller' => 'information', 'action' => 'index']);
        Router::connect('/exportar', ['controller' => 'data_export', 'action' => 'index']);
        Router::connect('/exportar/:id/descarregar', ['controller' => 'data_export', 'action' => 'download'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/facebook', ['controller' => 'facebook', 'action' => 'index']);
        Router::connect('/facebook/ligar', ['controller' => 'facebook', 'action' => 'connect']);
        Router::connect('/facebook/retorno', ['controller' => 'facebook', 'action' => 'callback']);
        Router::connect('/facebook/escolher', ['controller' => 'facebook', 'action' => 'choose']);
        Router::connect('/facebook/desligar', ['controller' => 'facebook', 'action' => 'disconnect']);
        Router::connect('/utilizadores', ['controller' => 'users', 'action' => 'index']);
        Router::connect('/utilizadores/nova', ['controller' => 'users', 'action' => 'add']);
        Router::connect('/utilizadores/:id/editar', ['controller' => 'users', 'action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });

/**
 * Inbox (caixa de pedidos): every request that reached the junta, of the
 * modules that register a type (App\Core\Inbox\InboxTypes).
 */
    Router::connect('/gestao/pedidos', ['prefix' => 'admin', 'controller' => 'inbox', 'action' => 'index']);
    Router::connect('/gestao/pedidos/:id/atribuir-a-mim', ['prefix' => 'admin', 'controller' => 'inbox', 'action' => 'assignToMe'], ['pass' => ['id'], 'id' => '[0-9]+']);
    Router::connect('/gestao/pedidos/:id/lembrar', ['prefix' => 'admin', 'controller' => 'inbox', 'action' => 'remind'], ['pass' => ['id'], 'id' => '[0-9]+']);
Router::connect('/gestao/pedidos/:id/concluir', ['prefix' => 'admin', 'controller' => 'inbox', 'action' => 'conclude'], ['pass' => ['id'], 'id' => '[0-9]+']);

/**
 * Streets of the freguesia (core, feature 'streets').
 */
    Router::connect('/ruas', ['controller' => 'streets', 'action' => 'index', 'feature' => 'streets']);
    // The street nearest to a point of the map (the issue form): it depends on
    // the freguesia's map (freguesia_map), not on the list of /ruas.
    Router::connect('/mapa/rua', ['controller' => 'streets', 'action' => 'nearest']);
    Router::scope('/gestao/ruas', ['prefix' => 'admin', 'controller' => 'streets', 'feature' => 'streets'], function () {
        Router::connect('/', ['action' => 'index']);
        Router::connect('/nova', ['action' => 'add']);
        Router::connect('/importar', ['action' => 'import']);
        Router::connect('/:id/editar', ['action' => 'edit'], ['pass' => ['id'], 'id' => '[0-9]+']);
        Router::connect('/:id/apagar', ['action' => 'delete'], ['pass' => ['id'], 'id' => '[0-9]+']);
    });

/**
 * NataPHP's upload endpoints (Nata\Controller\Upload), for the images of the
 * editor element: the presigned URL (authorized by the field's signed token)
 * and the browser's PUT to the Local store (authorized by the URL's
 * signature). They write in the tenant's store (FileStorage::configureTextImagesStore()).
 */
    Router::connect('/upload/presigned-form-upload-url', ['controller' => 'upload', 'action' => 'presignedFormUploadUrl', '[method]' => 'POST']);
    Router::connect('/upload/presigned-put', ['controller' => 'upload', 'action' => 'presignedPut', '[method]' => 'PUT']);

/**
 * Private files: only through here (checks the tenant and the permission).
 */
    Router::connect('/ficheiros/:uuid', ['controller' => 'files', 'action' => 'serve'], [
        'pass' => ['uuid'],
        'uuid' => '[0-9a-fA-F-]{36}',
    ]);
