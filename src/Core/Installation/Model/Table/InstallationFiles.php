<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Installation\Model\Table;

use Nata\ORM\Table;

/**
 * Files common to every freguesia of the installation (App\Core\Installation\InstallationFiles):
 * global table (no tenant, no scoping), one row per registered key.
 */
class InstallationFiles extends Table {

/**
 * A new record is always inserted: only the primary key identifies an existing one.
 *
 * @var bool
 */
    protected $_matchUnique = false;

}
