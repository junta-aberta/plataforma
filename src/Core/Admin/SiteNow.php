<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Admin;

use App\Core\Features\Features;
use Closure;

/**
 * «No site agora» on the home of the management area: what the visitors of
 * the site see now that the junta has to keep up to date (the notices in
 * force, the highlight, the pharmacy rota), one line each. Each module
 * registers `SiteNow::register(name, feature, position, fn (): ?array)`, which
 * returns null (nothing to say) or `label` («Avisos ativos»), `text` (the
 * link: «3 avisos»), `url`, optionally `detail` (after the link: «2 saem esta
 * semana») and `warning` (in bold, the thing to do: «atualizar até 19 dez.»).
 */
class SiteNow {

/**
 * Registered providers: name => definition.
 *
 * @var array<string, array{feature: string, position: int, provider: \Closure}>
 */
    private static array $_providers = [];

/**
 * Registers the provider of a module.
 *
 * @param string $name Unique name (e.g. 'notices').
 * @param string $feature Feature that enables it.
 * @param int $position Order (lower first).
 * @param \Closure $provider fn (): ?array.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, Closure $provider): void {
        self::$_providers[$name] = ['feature' => $feature, 'position' => $position, 'provider' => $provider];
    }

/**
 * The lines of the current tenant, by position.
 *
 * @return array<int, array{label: string, text: string, url: string, detail: string|null, warning: string|null}>
 */
    public static function lines(): array {
        $providers = self::$_providers;
        uasort($providers, fn (array $one, array $other): int => $one['position'] <=> $other['position']);

        $lines = [];
        foreach ($providers as $definition) {
            if (!Features::enabled($definition['feature'])) {
                continue;
            }
            $line = ($definition['provider'])();
            if ($line === null) {
                continue;
            }
            $lines[] = [
                'label' => (string)$line['label'],
                'text' => (string)$line['text'],
                'url' => (string)$line['url'],
                'detail' => isset($line['detail']) && $line['detail'] !== '' ? (string)$line['detail'] : null,
                'warning' => isset($line['warning']) && $line['warning'] !== '' ? (string)$line['warning'] : null,
            ];
        }

        return $lines;
    }

/**
 * Forgets every provider (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_providers = [];
    }

}
