<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Account;

use App\Core\Features\Features;
use Closure;
use DateTimeInterface;

/**
 * "Os meus documentos" in the Balcão digital (/balcao/documentos): every
 * document the junta issued for an account (atestados, declarações...),
 * whatever module issued it.
 *
 * The core never depends on a module: each module that issues documents
 * registers a provider in its bootstrap (`AccountDocuments::register()`),
 * which returns the documents of an account of the current tenant: `title`,
 * `reference` (number), `issued_at` (UTC) and `url` (served by the Files
 * controller, which checks the FilePolicy).
 */
class AccountDocuments {

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'services').
 * @param string $feature Feature that enables it.
 * @param \Closure $provider fn (int $userId): array, the documents of the account.
 * @return void
 */
    public static function register(string $name, string $feature, Closure $provider): void {
        self::$_providers[$name] = ['feature' => $feature, 'provider' => $provider];
    }

/**
 * Documents of an account of the current tenant, newest first.
 *
 * @param int $userId Account.
 * @return array<int, array{title: string, reference: string, issued_at: mixed, url: string}>
 */
    public static function forUser(int $userId): array {
        $documents = [];
        foreach (self::$_providers as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            foreach (($definition['provider'])($userId) as $document) {
                $documents[] = [
                    'title' => (string)$document['title'],
                    'reference' => (string)($document['reference'] ?? ''),
                    'issued_at' => $document['issued_at'],
                    'url' => (string)$document['url'],
                ];
            }
        }
        usort($documents, fn (array $first, array $second) => self::_sortKey($second['issued_at']) <=> self::_sortKey($first['issued_at']));

        return $documents;
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

/**
 * Comparable value of a date (DateTimeInterface or "Y-m-d H:i:s").
 *
 * @param mixed $date Date.
 * @return string
 */
    private static function _sortKey(mixed $date): string {
        return $date instanceof DateTimeInterface ? $date->format('Y-m-d H:i:s') : (string)$date;
    }

}
