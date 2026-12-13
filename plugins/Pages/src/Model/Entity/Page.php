<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pages\Model\Entity;

use App\Core\Files\HasPhotosTrait;
use Nata\ORM\Entity;

/**
 * An institutional page, with its photos (HasPhotosTrait).
 */
class Page extends Entity {

    use HasPhotosTrait;

/**
 * The sections of the main menu a page can be the page of (`menu_section`):
 * key of PublicMenu::GROUPS => the label of its entry.
 *
 * @var array<string, string>
 */
    public const MENU_SECTIONS = [
        'freguesia' => 'Sobre a freguesia',
        'junta' => 'Sobre a junta',
    ];

}
