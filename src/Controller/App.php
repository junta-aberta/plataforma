<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Controller\Traits\AuthUser;
use App\Controller\Traits\FormRendering;
use App\Core\Auth\Roles;
use App\Core\Auth\UserSession;
use App\Core\Content\OpenGraph;
use App\Core\Content\PhoneNumbers;
use App\Core\Features\Features;
use App\Core\Home\NowBar;
use App\Core\Http\PageNumbers;
use App\Core\Hours\OpeningHours;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use App\Core\Streets\StreetMap;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantAdministration;
use App\Core\Tenancy\TenantContext;
use App\Core\Theme\SiteThemes;
use App\Core\Theme\TenantColors;
use Nata\Controller\Controller;
use Nata\Core\Configure;
use Nata\Form\Form;
use Nata\Log\Log;
use Nata\ORM\Query;

/**
 * Base controller of every page (of the application and of the modules).
 *
 * Gives the views the tenant of the request ($tenant), the enabled features
 * ($features), the CSS variables of the tenant's colours ($tenant_css), the
 * style of the site ($site_theme, SiteThemes) and the opening hours.
 *
 * Authentication is NataPHP's Auth component: every action requires a
 * logged-in user unless its controller lists it in $this->Auth->allow() (in its
 * beforeFilter(), after the parent's). The rules of the accounts (tenant,
 * expiry, active account) are applied by the AuthUser trait before the Auth
 * component checks the action.
 */
class App extends Controller {

    use AuthUser;
    use FormRendering;

/**
 * View helpers added to Nata's defaults (Content: dates and paragraphs;
 * Images: public images in the size of each use).
 *
 * @var array<int, string>
 */
    public $helpers = ['Content', 'Images'];

/**
 * What the page adds to its Open Graph tags (_openGraph()).
 *
 * @var array
 */
    protected array $_openGraph = [];

/**
 * Session key of the message shown once after an action (saved, sent, deleted).
 *
 * @var string
 */
    public const FLASH_KEY = 'Flash.message';

/**
 * Before each action: pages depend on the tenant, never on a shared cache;
 * the Auth component (login at /entrar) and the authenticated user.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $this->response->header('Cache-Control', 'private, no-cache');
        if (TenantContext::current()->demo) {
            // Demonstration freguesia: never in the search engines.
            $this->response->header('X-Robots-Tag', 'noindex, nofollow');
        }
        $this->loadComponent('Auth', [
            'sessionKey' => UserSession::USER_KEY,
            'loginAction' => [
                'plugin' => null,
                'prefix' => false,
                'controller' => 'auth',
                'action' => 'login',
            ],
            'logoutAction' => [
                'plugin' => null,
                'prefix' => false,
                'controller' => 'auth',
                'action' => 'logout',
            ],
        ]);
        // Before the Auth component checks the action: an expired session is logged out here.
        $this->getAuthUser();

        return parent::beforeFilter();
    }

/**
 * Before rendering the view: the tenant's identity and features (not in the
 * JSON answer to an AJAX form submission, which only carries the form).
 *
 * @return mixed
 */
    public function beforeRender() {
        if ($this->_rendersJson()) {
            return parent::beforeRender();
        }
        $tenant = TenantContext::current();
        if (empty($this->title)) {
            $this->title((string)$tenant->name);
        }
        $this->set(self::tenantViewVars($tenant, (string)$this->request->here));
        // The bar «agora» of the public pages (never the management's).
        $this->set('now_bar', ($this->request->params['prefix'] ?? null) === 'admin' ? null : NowBar::forCurrentTenant((string)$this->request->here));
        $titles = (array)$this->title;
        $this->set('open_graph', OpenGraph::tags($tenant, (string)$this->request->here, count($titles) > 1 ? (string)$titles[0] : '', (string)($this->get('description') ?? ''), $this->_openGraph));
        $this->set('csrf_token', (string)($this->request->params['_csrfToken'] ?? ''));
        $user = $this->getAuthUser();
        $this->set('auth_user', $user);
        $userRoles = $user === null ? [] : Roles::forUser((int)$user->id);
        // A management account gets "Gestão" in the header instead of "Balcão digital".
        $this->set('auth_is_management', array_intersect(Roles::MANAGEMENT, $userRoles) !== []);
        $preview = self::themePreview((string)$this->request->query('estilo'), $userRoles);
        if ($preview !== null) {
            $this->set('site_theme', $preview);
            $this->set('theme_preview', SiteThemes::THEMES[$preview]['label']);
        }
        if ($user !== null) {
            $this->Form->get('Auth/Logout', ['action' => '/sair']);
        }

        return parent::beforeRender();
    }

/**
 * Message shown once on the next page (e.g. "Notícia guardada.", "Pedido enviado.").
 *
 * @param string $message Message (pt-PT).
 * @return void
 */
    protected function _putFlash(string $message): void {
        $this->request->getSession()->write(self::FLASH_KEY, $message);
    }

/**
 * The pending message, removed from the session.
 *
 * @return string|null
 */
    protected function _takeFlash(): ?string {
        $session = $this->request->getSession();
        $message = $session->read(self::FLASH_KEY);
        $session->delete(self::FLASH_KEY);

        return is_string($message) && $message !== '' ? $message : null;
    }

/**
 * View variables with the tenant's identity, used by the public layout (also
 * by the error pages of a tenant).
 *
 * The menu is grouped by subject (PublicMenu): the modules of the enabled
 * features add their entries to the groups in their bootstraps.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant of the request.
 * @param string $currentPath Path of the request (marks the current menu entry).
 * @return array<string, mixed>
 */
    public static function tenantViewVars(Tenant $tenant, string $currentPath = ''): array {
        $colors = TenantColors::calculate($tenant->primary_color, $tenant->secondary_color);

        return [
            'tenant' => $tenant,
            'search_enabled' => SearchProviders::types() !== [],
            'tenant_css' => TenantColors::css($colors['variables']),
            'theme_color' => $colors['variables']['--tenant-primary'],
            'site_theme' => SiteThemes::resolve($tenant->site_theme),
            'theme_preview' => null,
            'features' => Features::map(),
            'menu' => PublicMenu::forCurrentTenant($currentPath),
            'is_home' => $currentPath === '/',
            'current_path' => $currentPath,
            'opening_hours' => $tenant->openingHours()->display(7),
            'junta_json_ld' => self::juntaJsonLd($tenant),
            'social_links' => $tenant->socialLinks(),
            'footer_address' => $tenant->addressLines(),
            'footer_map_url' => self::mapUrl($tenant),
            'footer_phone_note' => self::phoneNoteSentence((string)$tenant->phone),
            'maintainer' => self::maintainer(),
            'css_version' => self::assetVersion('css/app.css'),
            'asset_versions' => self::scriptVersions(),
        ];
    }

/**
 * The junta as schema.org structured data (GovernmentOffice: contacts,
 * opening hours and the pages on social networks as sameAs, the ones of the
 * footer), for search engines; null when it has neither opening hours nor
 * social networks.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @return string|null JSON-LD.
 */
    public static function juntaJsonLd(Tenant $tenant): ?string {
        $hours = $tenant->openingHours()->schemaOrg();
        if ($hours === [] && $tenant->socialLinks() === []) {
            return null;
        }
        $address = (string)$tenant->address !== '' ? array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => (string)$tenant->address,
            'addressLocality' => (string)$tenant->concelho,
            'addressCountry' => 'PT',
        ]) : null;

        return OpeningHours::jsonLd([
            '@type' => 'GovernmentOffice',
            'name' => (string)$tenant->name,
            'url' => TenantAdministration::siteUrl($tenant),
            'telephone' => (string)$tenant->phone,
            'email' => (string)$tenant->email,
            'address' => $address,
            'sameAs' => array_column($tenant->socialLinks(), 'url'),
        ] + $hours);
    }

/**
 * The style to preview (?estilo=<key>, from the list of styles in the
 * management): only for a junta admin, who can choose it, and only a style of
 * the list; anyone else always sees the style chosen.
 *
 * @param string $requested Value of ?estilo.
 * @param array<int, string> $roles Roles of the logged-in user (none: [] ).
 * @return string|null The style, or null for no preview.
 */
    public static function themePreview(string $requested, array $roles): ?string {
        if (!SiteThemes::isValid($requested) || !in_array(Roles::JUNTA_ADMIN, $roles, true)) {
            return null;
        }

        return $requested;
    }

/**
 * A link to the address of the junta on OpenStreetMap (only a link: no map,
 * script or request from the page), for «ver no mapa» in the footer.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @return string|null Null without an address.
 */
    public static function mapUrl(Tenant $tenant): ?string {
        $address = trim((string)$tenant->address);
        if ($address === '') {
            return null;
        }
        $query = $tenant->concelho ? $address . ', ' . $tenant->concelho : $address;

        return 'https://www.openstreetmap.org/search?query=' . rawurlencode($query);
    }

/**
 * The cost note of a phone number as a sentence, for the footer: «Chamada
 * para a rede fixa nacional», «Chamada gratuita».
 *
 * @param string $number Number.
 * @return string|null Null when the kind of number is not known.
 */
    public static function phoneNoteSentence(string $number): ?string {
        $note = $number === '' ? null : PhoneNumbers::note($number);
        if ($note === null) {
            return null;
        }

        return str_starts_with($note, 'rede') ? 'Chamada para a ' . $note : 'Chamada gratuita';
    }

/**
 * Who maintains the sites of this installation (Installation.maintainer), for
 * the footer after the attribution to Junta Aberta; the link only when it is
 * an http(s) address.
 *
 * @return array{name: string, url: string|null}|null Null when not configured.
 */
    public static function maintainer(): ?array {
        $name = trim((string)Configure::read('Installation.maintainer.name'));
        if ($name === '') {
            return null;
        }
        $url = trim((string)Configure::read('Installation.maintainer.url'));
        $isWebAddress = filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1;

        return ['name' => $name, 'url' => $isWebAddress ? $url : null];
    }

/**
 * Versions of the scripts of templates/http/shared/_scripts.tpl.
 *
 * @return array<string, string>
 */
    public static function scriptVersions(): array {
        return [
            'i18n' => self::assetVersion('i18n/pt.js'),
            'nata' => self::assetVersion('nata/nata.min.js'),
            'nata_form' => self::assetVersion('nata/nata.form.min.js'),
            'app_js' => self::assetVersion('js/junta-aberta.js'),
        ];
    }

/**
 * Puts the freguesia's map on the page, when it has one (`street_map`, the
 * configuration of templates/http/shared/_street_map.tpl, as JSON, and
 * `street_map_versions`); otherwise `street_map` is null and the page shows
 * no map.
 *
 * @param array{0: float, 1: float}|null $point [lng, lat] of a pin to show (read-only map), or null.
 * @param array<int, array> $points Pins to show (read-only map), each with `point` ([lng, lat]),
 *   `title`, `label` and `url` (the page it links to), or [].
 * @return void
 */
    protected function _streetMap(?array $point = null, array $points = []): void {
        $config = StreetMap::pageConfig();
        if ($config !== null) {
            $config['assets'] = [
                'maplibre' => '/map/maplibre-gl.mjs?v=' . self::assetVersion('map/maplibre-gl.mjs'),
                'style' => '/map/style.json?v=' . self::assetVersion('map/style.json'),
            ];
            if ($point !== null) {
                $config['point'] = $point;
            }
            if ($points !== []) {
                $config['points'] = array_values($points);
            }
        }
        $this->set([
            'street_map' => $config === null ? null : (string)json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'street_map_versions' => [
                'css' => self::assetVersion('map/maplibre-gl.css'),
                'pmtiles' => self::assetVersion('map/pmtiles.js'),
                'script' => self::assetVersion('js/street-map.js'),
            ],
        ]);
    }

/**
 * Version of an asset in public/ (its modification time), so that the URL
 * changes with every change and the asset can be cached for a year.
 *
 * @param string $path Path relative to public/.
 * @return string
 */
    public static function assetVersion(string $path): string {
        $file = ROOT . 'public' . DS . str_replace('/', DS, $path);

        return is_file($file) ? (string)filemtime($file) : '0';
    }

/**
 * Paginates a query of the public pages and returns the rows; the view gets
 * `$pagination` (see _pagination()) for `shared/_pagination.tpl`.
 *
 * @param \Nata\ORM\Query $query Query (already scoped by tenant).
 * @param int $perPage Rows per page.
 * @return array<int, \Nata\ORM\Entity>
 * @throws \NotFoundException A page beyond the last one.
 */
    protected function _paginatePublic(Query $query, int $perPage = 10): array {
        $this->paginate = ['limit' => $perPage, 'maxLimit' => $perPage, 'whitelist' => ['page']];
        $rows = $this->paginate($query)->toArray();
        $this->set('pagination', $this->_pagination($query->repository()->alias()));

        return $rows;
    }

/**
 * Pagination data for the views, from what paginate() left in the request.
 *
 * @param string $alias Alias of the paginated table.
 * @return array{page: int, pages: int, total: int, previous: int|null, next: int|null, numbers: array<int, int|null>, path: string, query: string}
 */
    protected function _pagination(string $alias): array {
        $paging = $this->request->paging[$alias] ?? [];
        $page = (int)($paging['page'] ?? 1);
        $pages = max(1, (int)($paging['pageCount'] ?? 1));

        return [
            'page' => $page,
            'pages' => $pages,
            'total' => (int)($paging['count'] ?? 0),
            'previous' => !empty($paging['prevPage']) ? $page - 1 : null,
            'next' => !empty($paging['nextPage']) ? $page + 1 : null,
            'numbers' => PageNumbers::window($page, $pages),
            'path' => (string)parse_url((string)$this->request->here(), PHP_URL_PATH),
            'query' => '',
        ];
    }

/**
 * Turns on the bot trap of a public form (NataPHP's botProtection, with the
 * options of Configure 'BotProtection': for visitors who are not signed in, a
 * hidden trap field, a signed minimum time and a signed id spent by the first
 * valid submission) and says whether this submission fell into it. Call it
 * right after Form->get(), before isValid() and before the form is shown.
 *
 * A trapped submission is answered as if it had worked (the page the visitor
 * would see after sending), with nothing saved nor sent, so the bot neither
 * retries nor studies the trap; the reason goes to the log.
 *
 * @param \Nata\Form\Form $form Public form.
 * @param string $name Name of the form in the log (e.g. "requests.send").
 * @return bool Whether the submission is a bot's.
 */
    protected function _trapsBot(Form $form, string $name): bool {
        // A signed-in user has already shown they are not a bot: no trap
        $form->botProtection($this->getAuthUser() === null ? (array)Configure::read('BotProtection') : false);
        if (!$form->isTrapped()) {
            return false;
        }
        Log::write('info', sprintf('Bot trapped (%s): %s, tenant %d, signals: %s', $name, (string)$form->trapReason(), (int)TenantContext::current()->id, implode(', ', (array)$form->botSignals()) ?: 'none'));

        return true;
    }

/**
 * Redirects (303 after a POST; an AJAX form submission gets 201 and Nata-Location).
 *
 * @param string $url Path.
 * @return \Nata\Http\Response
 */
    protected function _redirectTo(string $url) {
        $this->redirect($url, 303, false);

        return $this->response;
    }

/**
 * Page title: "<page> · <tenant>".
 *
 * @param string $page Title of the page.
 * @return void
 */
    protected function _title(string $page): void {
        $this->title($page, (string)TenantContext::current()->name);
    }

/**
 * What the page adds to its Open Graph tags (OpenGraph::tags(): type, title,
 * description, image, published_time); the rest are the freguesia's defaults.
 *
 * @param array $page Values.
 * @return void
 */
    protected function _openGraph(array $page): void {
        $this->_openGraph = $page + $this->_openGraph;
    }

}
