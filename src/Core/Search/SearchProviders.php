<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Search;

use App\Core\Features\Surfaces;
use App\Core\Features\Features;
use Closure;
use Normalizer;

/**
 * Search of the public content (/pesquisa). The core does not know the
 * modules: each one registers in its bootstrap how to search its public
 * content, and only the providers of the features enabled for the tenant run.
 *
 * A provider gets the words typed and a limit and returns results
 * {title, url, excerpt, date}; it only searches what is public (its finder),
 * in the current tenant.
 */
class SearchProviders {

/**
 * Providers: type => {label, feature, provider}.
 *
 * @var array<string, array{label: string, feature: string, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the search of a type of content.
 *
 * @param string $type Type, in the query string (e.g. 'noticias').
 * @param string $label Name of the type (pt-PT, e.g. 'Notícias').
 * @param string $feature Feature that must be enabled.
 * @param \Closure $provider fn(array $words, int $limit): array<int, array{title: string, url: string, excerpt: string|null, date: mixed}>.
 * @return void
 */
    public static function register(string $type, string $label, string $feature, Closure $provider): void {
        if (!Surfaces::admit($feature, Surfaces::SEARCH, $type)) {
            return;
        }
        self::$_providers[$type] = ['label' => $label, 'feature' => $feature, 'provider' => $provider];
    }

/**
 * Types searchable in the current tenant: type => label.
 *
 * @return array<string, string>
 */
    public static function types(): array {
        $types = [];
        foreach (self::$_providers as $type => $definition) {
            if (Features::enabled($definition['feature'])) {
                $types[$type] = $definition['label'];
            }
        }

        return $types;
    }

/**
 * Searches the current tenant.
 *
 * @param string $text Text typed.
 * @param string|null $type Only this type (null: all).
 * @param int $limit Results per type.
 * @return array<string, array{label: string, results: array}> Type => results (only types with results).
 */
    public static function search(string $text, ?string $type, int $limit): array {
        $words = self::words($text);
        if ($words === []) {
            return [];
        }
        $groups = [];
        foreach (self::types() as $providerType => $label) {
            if ($type !== null && $type !== $providerType) {
                continue;
            }
            $results = (self::$_providers[$providerType]['provider'])($words, $limit);
            if ($results !== []) {
                $groups[$providerType] = ['label' => $label, 'results' => $results];
            }
        }

        return $groups;
    }

/**
 * Words of a search: at least 2 characters each, at most 6 words.
 *
 * @param string $text Text typed.
 * @return array<int, string>
 */
    public static function words(string $text): array {
        $words = preg_split('/\s+/u', trim(mb_substr($text, 0, 200))) ?: [];
        $words = array_values(array_filter($words, fn (string $word) => mb_strlen($word) >= 2));

        return array_slice(array_values(array_unique($words)), 0, 6);
    }

/**
 * Conditions for "every word in at least one of the columns", with the LIKE
 * wildcards of the words escaped. For a module's query: `->andWhere(...)`.
 *
 * @param array<int, string> $words Words.
 * @param array<int, string> $columns Columns (Alias.column).
 * @return array
 */
    public static function conditions(array $words, array $columns): array {
        $conditions = [];
        foreach ($words as $word) {
            $pattern = '%' . addcslashes($word, '%_\\') . '%';
            $any = [];
            foreach ($columns as $column) {
                $any[] = [$column . ' LIKE' => $pattern];
            }
            $conditions[] = ['OR' => $any];
        }

        return $conditions;
    }

/**
 * Whether a text has every word, as conditions() matches in the database
 * (anywhere in the text, case and accents ignored): for what a provider
 * generates instead of reading from a column (a date written out, a name made
 * of several columns).
 *
 * @param array<int, string> $words Words of the search.
 * @param string $text Text.
 * @return bool
 */
    public static function matchesAll(array $words, string $text): bool {
        $haystack = self::_fold($text);
        foreach ($words as $word) {
            if (!str_contains($haystack, self::_fold((string)$word))) {
                return false;
            }
        }

        return true;
    }

/**
 * A short excerpt of a text (plain), around nothing in particular: the start.
 *
 * @param string|null $text Text.
 * @param int $length Maximum length.
 * @return string|null
 */
    public static function excerpt(?string $text, int $length = 200): ?string {
        $text = trim((string)preg_replace('/\s+/u', ' ', (string)$text));
        if ($text === '') {
            return null;
        }

        return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length - 1)) . '…' : $text;
    }

/**
 * Removes every provider (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

/**
 * A text in lower case and without accents, to compare as the collation of
 * the database does.
 *
 * @param string $text Text.
 * @return string
 */
    private static function _fold(string $text): string {
        $decomposed = (string)Normalizer::normalize(mb_strtolower($text), Normalizer::FORM_D);

        return (string)preg_replace('/\p{Mn}+/u', '', $decomposed);
    }

}
