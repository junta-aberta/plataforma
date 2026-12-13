<?php
/**
 * Census module (censos): bootstrap.
 *
 * The entries in the public and management menus and the link of the home
 * page, only when the junta has written the numbers. No personal data: only
 * totals of the freguesia.
 *
 * @license EUPL-1.2
 */

use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('freguesia', 'census', 70, 'Censos e números', '/censos');
    Configure::write('Features.adminUrls.census', '/gestao/censos');
    Configure::write('Features.adminGroups.census', 'freguesia');

    HomeLinks::register('census', 'census', 87, function (): array {
        if (TableRegistry::get('Census.CensusFigures')->find()->count() === 0) {
            return [];
        }

        return [['label' => 'A freguesia em números', 'description' => 'População, idades, famílias e alojamentos, dos Censos do INE.', 'url' => '/censos']];
    });
