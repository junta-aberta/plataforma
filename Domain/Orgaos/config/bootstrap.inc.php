<?php
/**
 * Orgaos (the freguesia's governing bodies) module: bootstrap.
 *
 * Here the module registers what it needs in the core (e.g. the access
 * policies of its private files, FilePolicy::register()) and the path of its
 * entry in the public menu (the same path as its index route).
 *
 * @license EUPL-1.2
 */

use Nata\Core\Configure;

    Configure::write('Features.urls.orgaos', '/orgaos');
    Configure::write('Features.adminUrls.orgaos', '/gestao/orgaos');
