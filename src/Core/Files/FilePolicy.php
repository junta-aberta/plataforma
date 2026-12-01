<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Files;

use Nata\Http\Request;
use Nata\ORM\Entity;

/**
 * Who may download the private files of each category.
 *
 * Each domain registers the policy of its categories in its bootstrap
 * (e.g. 'atestados' => only the applicant and the staff). Without a registered
 * policy, access is denied.
 */
class FilePolicy {

/**
 * Policies per category.
 *
 * @var array<string, callable>
 */
    private static array $_policies = [];

/**
 * Registers the policy of a category.
 *
 * @param string $category Category (e.g. 'atestados').
 * @param callable $policy fn(Entity $file, Request $request): bool
 * @return void
 */
    public static function register(string $category, callable $policy): void {
        self::$_policies[$category] = $policy;
    }

/**
 * Removes the policy of a category (tests).
 *
 * @param string $category Category.
 * @return void
 */
    public static function unregister(string $category): void {
        unset(self::$_policies[$category]);
    }

/**
 * Whether the request may download the file.
 *
 * @param \Nata\ORM\Entity $file File (already of the request's tenant).
 * @param \Nata\Http\Request $request Request.
 * @return bool
 */
    public static function allows(Entity $file, Request $request): bool {
        $policy = self::$_policies[(string)$file->category] ?? null;
        if ($policy === null) {
            return false;
        }

        return $policy($file, $request) === true;
    }

}
