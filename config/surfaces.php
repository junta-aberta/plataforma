<?php
/**
 * Where each module may appear on the public site: feature => surfaces
 * (App\Core\Features\Surfaces).
 *
 * - home: the main blocks of the home page (its sections, the tasks under
 *   the title, the «Destaque» and «O que vem aí»);
 * - home_links: «Encontre também», the discreet links at the end of the
 *   home page;
 * - now: the bar «agora», on every public page;
 * - alerts: the notices of the next days, at the top of the home page;
 * - menu: the public menu;
 * - search: the search of the site.
 *
 * The platform decides it, the same for every freguesia (a junta only turns
 * modules on and off). A module registers on a surface only if it is listed
 * here: a registration elsewhere is refused (SurfacesTest). Every feature of
 * config/features.php has its line, so a new module decides where it
 * appears; an empty list is a module only for the management area, or one
 * that appears through another (the dog licences: the service «Licença de
 * canídeo» is in the catalog of the services).
 *
 * @license EUPL-1.2
 */

return [
    'highlights' => ['home'],
    'news' => ['home', 'menu', 'search'],
    'notices' => ['home', 'alerts', 'menu', 'search'],
    'events' => ['home', 'menu', 'search'],
    'documents' => ['home', 'menu', 'search'],
    'pages' => ['home_links', 'menu', 'search'],
    'orgaos' => ['home_links', 'menu', 'search'],
    'meetings' => ['home', 'home_links', 'menu', 'search'],
    'activity' => ['home', 'menu', 'search'],
    'indicators' => ['menu'],
    'services' => ['home', 'menu', 'search'],
    'directory' => ['home_links', 'menu', 'search'],
    'streets' => ['menu'],
    'appointments' => ['home', 'menu'],
    'whistleblowing' => ['menu'],
    'correspondence' => [],
    'acao_social' => [],
    'recruitment' => ['home_links', 'menu', 'search'],
    'places' => ['menu', 'search'],
    'associations' => ['menu', 'search'],
    'personalities' => ['menu', 'search'],
    'newsletter' => ['home_links', 'menu'],
    'census' => ['menu'],
    'dog_licences' => [],
    'citizen_space' => ['home_links', 'menu', 'search'],
    'requests' => ['home', 'menu'],
    'issues' => ['home', 'menu'],
    'cemetery' => ['home_links', 'menu', 'search'],
    'markets' => ['home', 'home_links', 'menu', 'search'],
    'allotments' => ['home_links', 'menu', 'search'],
    'giveaways' => ['home_links', 'menu', 'search'],
    'weather' => ['now', 'menu'],
    'inventory' => [],
    'outages' => ['home', 'home_links', 'alerts', 'menu'],
    'pharmacies' => ['now', 'menu'],
    'gallery' => ['home', 'menu', 'search'],
    'transit' => ['home_links', 'menu'],
];
