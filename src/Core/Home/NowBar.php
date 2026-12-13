<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Surfaces;
use App\Core\Features\Features;
use App\Core\Navigation\PublicMenu;
use App\Core\Tenancy\TenantContext;
use Closure;
use LogicException;

/**
 * The bar «agora» of every page, right after the main menu
 * (shared/_now_bar.tpl): what changes from hour to hour, without scrolling.
 * First the junta (always, when it has opening hours: open, closed or closed
 * today, from the hours, the holidays and the special days), then what the
 * modules register, by position: the temperature now and the pharmacy on
 * duty (the next buses do not fit: they are on /autocarros). Each item is one link to its page. Nothing rotates or updates by itself:
 * it is computed when the page loads.
 *
 * The core never depends on a module: each module registers its item in its
 * own bootstrap (`NowBar::register()`), with a provider that returns null when
 * there is nothing to show or:
 * - `url`, `icon` (shared/_icon.tpl), `sr` (what a screen reader hears first,
 *   «Farmácia de serviço: »);
 * - `lead` (bold), `text` (underlined on hover), `tail` (after « · »), `note`
 *   (small, after the tail: the cost of a call), `sr_text` (only for screen
 *   readers: the sky when a warning takes its place);
 * - `shrink`: when the line is too short on the computer, whose `text`
 *   gives way (with an ellipsis, never below a width that still reads):
 *   `first`, then `last` (the pharmacy's name);
 *   without it, the item is never cut (the phone number, the minutes);
 * - `mobile`: `inline` (on the first line of the phone, beside the junta) or
 *   `more` (behind «Mais», in a row with `label`);
 * - `alert` (optional): `level` (yellow, orange, red), `label` («Aviso
 *   amarelo: chuva») and `until` («até às 18h00»): a badge on the computer and
 *   a second line, always visible, on the phone.
 */
class NowBar {

/**
 * Where an item goes on the phone.
 *
 * @var array<int, string>
 */
    public const MOBILE = ['inline', 'more'];

/**
 * Which text gives way first when the line is too short (computer).
 *
 * @var array<int, string>
 */
    public const SHRINK = ['first', 'last'];

/**
 * Levels of an alert (the colours of the IPMA's warnings).
 *
 * @var array<int, string>
 */
    public const ALERT_LEVELS = ['yellow', 'orange', 'red'];

/**
 * Registered items: name => definition.
 *
 * @var array<string, array{feature: string, position: int, provider: \Closure}>
 */
    private static array $_items = [];

/**
 * Registers the item of a module.
 *
 * @param string $name Unique name (e.g. 'pharmacies').
 * @param string $feature Feature that enables it.
 * @param int $position Order in the bar (lower first; the junta is always first).
 * @param \Closure $provider fn (): ?array, the item (see the class) or null.
 * @return void
 */
    public static function register(string $name, string $feature, int $position, Closure $provider): void {
        if (!Surfaces::admit($feature, Surfaces::NOW, $name)) {
            return;
        }
        self::$_items[$name] = ['feature' => $feature, 'position' => $position, 'provider' => $provider];
    }

/**
 * The bar of the current tenant: the junta (null without opening hours), the
 * items of the enabled modules, the alert of the first item that has one and
 * whether the phone needs «Mais». Null when there is nothing at all. The
 * item of the page being shown is `current` (aria-current, no arrow: on
 * /tempo, the temperature).
 *
 * @param string $currentPath Path of the request.
 * @return array{junta: array|null, items: array<int, array>, alert: array|null, has_more: bool}|null
 * @throws \LogicException An item with an unknown place or alert level.
 */
    public static function forCurrentTenant(string $currentPath = ''): ?array {
        $definitions = array_filter(self::$_items, fn (array $definition) => Features::enabled($definition['feature']));
        uasort($definitions, fn (array $first, array $second) => $first['position'] <=> $second['position']);
        $items = [];
        $alert = null;
        foreach ($definitions as $name => $definition) {
            $item = ($definition['provider'])();
            if ($item === null) {
                continue;
            }
            $item = self::_normalise((string)$name, $item);
            $item['current'] = PublicMenu::isCurrent($item['url'], $currentPath);
            $alert ??= $item['alert'] === null ? null : $item['alert'] + ['url' => $item['url']];
            $items[] = $item;
        }
        $junta = TenantContext::current()->openingHours()->now();
        if ($junta === null && $items === []) {
            return null;
        }
        if ($junta !== null) {
            // On the phone the word comes first: «Aberta · fecha às 12h30».
            $junta['word_start'] = mb_strtoupper(mb_substr($junta['word'], 0, 1)) . mb_substr($junta['word'], 1);
        }

        return [
            'junta' => $junta,
            'items' => $items,
            'alert' => $alert,
            'has_more' => array_filter($items, fn (array $item) => $item['mobile'] === 'more') !== [],
        ];
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_items = [];
    }

/**
 * An item with every key, checked.
 *
 * @param string $name Name of the item.
 * @param array $item Item of a provider.
 * @return array
 * @throws \LogicException Unknown place on the phone, shrink or alert level.
 */
    private static function _normalise(string $name, array $item): array {
        $mobile = (string)($item['mobile'] ?? 'more');
        if (!in_array($mobile, self::MOBILE, true)) {
            throw new LogicException(sprintf('Unknown place of the item %s: %s', $name, $mobile));
        }
        $shrink = isset($item['shrink']) ? (string)$item['shrink'] : null;
        if ($shrink !== null && !in_array($shrink, self::SHRINK, true)) {
            throw new LogicException(sprintf('Unknown shrink of the item %s: %s', $name, $shrink));
        }
        $alert = $item['alert'] ?? null;
        if ($alert !== null && !in_array($alert['level'] ?? null, self::ALERT_LEVELS, true)) {
            throw new LogicException(sprintf('Unknown alert level of the item %s', $name));
        }
        $text = fn (string $key): ?string => isset($item[$key]) && (string)$item[$key] !== '' ? (string)$item[$key] : null;

        return [
            'name' => $name,
            'url' => (string)$item['url'],
            'icon' => (string)$item['icon'],
            'sr' => (string)($item['sr'] ?? ''),
            'lead' => $text('lead'),
            'text' => $text('text'),
            'tail' => $text('tail'),
            'note' => $text('note'),
            'sr_text' => $text('sr_text'),
            'label' => (string)($item['label'] ?? ''),
            'mobile' => $mobile,
            'shrink' => $shrink,
            'alert' => $alert === null ? null : ['level' => (string)$alert['level'], 'label' => (string)$alert['label'], 'until' => (string)($alert['until'] ?? '')],
        ];
    }

}
