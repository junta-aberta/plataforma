<?php
/**
 * Census module (censos): bootstrap.
 *
 * The entries in the public and management menus (only in the menu, never on
 * the home page: config/surfaces.php). No personal data: only totals of the
 * freguesia.
 *
 * @license EUPL-1.2
 */

use App\Core\Navigation\PublicMenu;
use Nata\Core\Configure;

    PublicMenu::add('freguesia', 'census', 70, 'Censos e números', '/censos');
    Configure::write('Features.adminUrls.census', '/gestao/censos');
    Configure::write('Features.adminGroups.census', 'freguesia');
