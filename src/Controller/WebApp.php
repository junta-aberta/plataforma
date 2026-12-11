<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Features\Features;
use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Core\Theme\AppIcons;
use App\Core\Theme\TenantColors;

/**
 * The tenant's site as an installable app (a progressive web app): the
 * manifest with the name, the colour and the coat of arms of the freguesia,
 * and a service worker that only shows a page of its own when there is no
 * connection. Everything is served by the installation: no push service nor
 * script of third parties.
 *
 * The service worker keeps nothing but the "no connection" page and what it
 * needs to be drawn (the stylesheet, the fonts, the coat of arms), fetched
 * without the session cookie: a page with personal data never goes to the
 * cache of the device. Every other request goes to the network as before.
 */
class WebApp extends App {

/**
 * Path of the page shown without a connection.
 *
 * @var string
 */
    public const OFFLINE_PATH = '/sem-ligacao';

/**
 * Prefixes taken out of a tenant's name for the short name under the icon
 * ("Freguesia de Vale Exemplo" → "Vale Exemplo").
 *
 * @var string
 */
    private const NAME_PREFIX = '/^(junta\s+de\s+)?(uni[aã]o\s+das\s+freguesias|freguesia)\s+d[aeo]s?\s+/iu';

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['manifest', 'serviceWorker', 'offline']);

        return $result;
    }

/**
 * The web app manifest (/manifest.webmanifest).
 *
 * @return \Nata\Http\Response
 */
    public function manifest() {
        $this->autoRender = false;
        $tenant = TenantContext::current();
        $manifest = [
            'id' => '/',
            'name' => (string)$tenant->name,
            'short_name' => self::shortName((string)$tenant->name),
            'description' => sprintf('Notícias, agenda, serviços e contactos da %s.', $tenant->name),
            'lang' => 'pt-PT',
            'dir' => 'ltr',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => TenantColors::WHITE,
            'theme_color' => self::themeColor($tenant),
            'icons' => AppIcons::forTenant($tenant),
        ];
        $this->response->type('application/manifest+json');
        $this->response->header('Cache-Control', 'public, max-age=3600');
        $this->response->body((string)json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return $this->response;
    }

/**
 * The service worker (/sw.js, at the root so that it covers the whole site).
 * Its version changes with the files it keeps, the templates of the page, the
 * data of the tenant and its features (the header and the footer), so a new one replaces the old copies.
 *
 * @return \Nata\Http\Response
 */
    public function serviceWorker() {
        $this->autoRender = false;
        $tenant = TenantContext::current();
        $files = self::offlineFiles($tenant);
        $source = ROOT . 'resources' . DS . 'js' . DS . 'service-worker.js';
        $sources = [$source, ROOT . 'templates' . DS . 'http' . DS . 'layout.tpl', ROOT . 'templates' . DS . 'http' . DS . 'WebApp' . DS . 'offline.tpl'];
        $version = substr(sha1((string)json_encode($files) . (string)json_encode($tenant->toArray()) . (string)json_encode(Features::map()) . implode('', array_map('sha1_file', $sources))), 0, 12);
        $script = (string)file_get_contents($source);
        $script = strtr($script, [
            "'__VERSION__'" => json_encode($version),
            "'__OFFLINE_PATH__'" => json_encode(self::OFFLINE_PATH, JSON_UNESCAPED_SLASHES),
            "['__FILES__']" => json_encode($files, JSON_UNESCAPED_SLASHES),
        ]);
        $this->response->type('js');
        // Browsers check it again at least once a day; no-cache makes them ask every time.
        $this->response->header('Cache-Control', 'no-cache');
        $this->response->body($script);

        return $this->response;
    }

/**
 * The page shown by the service worker when a page cannot be opened for lack
 * of a connection (/sem-ligacao). The opening hours and the bar «agora» are
 * left out: "aberto agora", the weather and the next bus would be wrong on
 * the day the copy is read.
 *
 * @return void
 */
    public function offline(): void {
        $this->_title('Sem ligação à internet');
        $this->response->header('X-Robots-Tag', 'noindex');
    }

/**
 * The layout's variables; on the "no connection" page, without the opening
 * hours nor the bar «agora» (set by App::beforeRender()).
 *
 * @return mixed
 */
    public function beforeRender() {
        $result = parent::beforeRender();
        if ($this->request->params['action'] === 'offline') {
            $this->set('opening_hours', ['set' => false, 'open' => false, 'short' => '', 'note' => '', 'exceptions' => [], 'summary' => []]);
            $this->set('now_bar', null);
        }

        return $result;
    }

/**
 * Short name of a tenant for under the icon of the app: without "Freguesia
 * de", "União das Freguesias de", "Junta de Freguesia de".
 *
 * @param string $name Name of the tenant.
 * @return string
 */
    public static function shortName(string $name): string {
        $short = trim((string)preg_replace(self::NAME_PREFIX, '', $name));

        return $short !== '' ? $short : $name;
    }

/**
 * Colour of the browser's bar and of the app's title bar: the band of the
 * header (the primary colour, with the contrast of TenantColors).
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @return string #rrggbb
 */
    public static function themeColor(Tenant $tenant): string {
        $colors = TenantColors::calculate($tenant->primary_color, $tenant->secondary_color);

        return $colors['variables']['--tenant-primary'];
    }

/**
 * The files the "no connection" page needs, kept by the service worker: the
 * page, the stylesheet of this version, the fonts (only the Latin ones:
 * Portuguese needs no other) and the images of the layout.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @return array<int, string> Local paths.
 */
    public static function offlineFiles(Tenant $tenant): array {
        $files = [self::OFFLINE_PATH, '/css/app.css?v=' . App::assetVersion('css/app.css'), '/platform/simbolo-negativo.svg'];
        foreach (glob(ROOT . 'public' . DS . 'fonts' . DS . 'noto-sans' . DS . 'noto-sans-latin-[0-9]*.woff2') ?: [] as $font) {
            $files[] = '/fonts/noto-sans/' . basename($font);
        }
        if ((string)$tenant->coat_of_arms_path !== '') {
            $files[] = FileStorage::url((string)$tenant->coat_of_arms_path);
        }

        return $files;
    }

}
