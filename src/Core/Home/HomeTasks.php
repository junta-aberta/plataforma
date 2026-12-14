<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Home;

use App\Core\Features\Surfaces;
use App\Core\Features\Features;
use Closure;
use LogicException;

/**
 * Main tasks of the public home page ("pedir um atestado", "reportar uma
 * ocorrência"...), right below the header: what a resident usually comes to do.
 *
 * The core never depends on a module: each module registers its tasks in its
 * own bootstrap (`HomeTasks::register()`). The home page shows the tasks of the
 * enabled features, by position, at most LIMIT of them (one row of the grid on
 * a computer), and below them the link to the whole list of what the junta
 * does (`HomeTasks::registerOverview()`: «Ver todos os serviços da junta»),
 * which is not a task.
 */
class HomeTasks {

/**
 * Most tasks shown: one row of the grid from 1280 px.
 *
 * @var int
 */
    public const LIMIT = 4;

/**
 * Registered links to the whole list: name => definition.
 *
 * @var array<string, array{feature: string, label: string, url: string}>
 */
    private static array $_overviews = [];

/**
 * Icons a task may have (drawn by templates/http/shared/_icon.tpl).
 *
 * @var array<int, string>
 */
    public const ICONS = ['arrow', 'document', 'pin', 'grid', 'phone', 'calendar', 'person'];

/**
 * Registered tasks: name => definition.
 *
 * @var array<string, array{feature: string, position: int, label: string, description: string|\Closure, url: string, icon: string, visible: \Closure|null}>
 */
    private static array $_tasks = [];

/**
 * Registers a task of a module.
 *
 * @param string $name Unique name (e.g. 'services.documents').
 * @param string $feature Feature that enables it.
 * @param int $position Order on the page (lower first).
 * @param string $label What the resident does, as a verb (pt-PT: "Pedir um atestado").
 * @param string|\Closure $description One short sentence (pt-PT), or fn (): string to write it from the data of the tenant (e.g. the services of its catalog).
 * @param string $url Local path.
 * @param string $icon Icon of templates/http/shared/_icon.tpl (ICONS).
 * @param \Closure|null $visible fn (): bool, whether the current tenant has what the task needs (e.g. a service that issues documents); null: always.
 * @return void
 * @throws \LogicException Unknown icon.
 */
    public static function register(string $name, string $feature, int $position, string $label, string|Closure $description, string $url, string $icon = 'arrow', ?Closure $visible = null): void {
        if (!Surfaces::admit($feature, Surfaces::HOME, $name)) {
            return;
        }
        if (!in_array($icon, self::ICONS, true)) {
            throw new LogicException(sprintf('Unknown task icon: %s', $icon));
        }
        self::$_tasks[$name] = [
            'feature' => $feature,
            'position' => $position,
            'label' => $label,
            'description' => $description,
            'url' => $url,
            'icon' => $icon,
            'visible' => $visible,
        ];
    }

/**
 * Tasks of the enabled features of the current tenant, in order.
 *
 * @return array<int, array{name: string, label: string, description: string, url: string, icon: string}>
 */
    public static function forCurrentTenant(): array {
        $tasks = self::$_tasks;
        uasort($tasks, fn (array $first, array $second) => $first['position'] <=> $second['position']);

        $visible = [];
        foreach ($tasks as $name => $task) {
            if (Features::enabled($task['feature']) && ($task['visible'] === null || ($task['visible'])())) {
                $visible[] = ['name' => $name, 'label' => $task['label'], 'description' => $task['description'] instanceof Closure ? (string)($task['description'])() : $task['description'], 'url' => $task['url'], 'icon' => $task['icon']];
            }
        }

        return array_slice($visible, 0, self::LIMIT);
    }

/**
 * Registers the link to the whole list of what the junta does, shown below the
 * tasks (only the first one of an enabled feature).
 *
 * @param string $name Unique name (e.g. 'services.catalog').
 * @param string $feature Feature that enables it.
 * @param string $label Text of the link (pt-PT: "Ver todos os serviços da junta").
 * @param string $url Local path.
 * @return void
 */
    public static function registerOverview(string $name, string $feature, string $label, string $url): void {
        if (!Surfaces::admit($feature, Surfaces::HOME, $name)) {
            return;
        }
        self::$_overviews[$name] = ['feature' => $feature, 'label' => $label, 'url' => $url];
    }

/**
 * The link to the whole list for the current tenant, or null.
 *
 * @return array{label: string, url: string}|null
 */
    public static function overview(): ?array {
        foreach (self::$_overviews as $overview) {
            if (Features::enabled($overview['feature'])) {
                return ['label' => $overview['label'], 'url' => $overview['url']];
            }
        }

        return null;
    }

/**
 * Removes every registration (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_tasks = [];
        self::$_overviews = [];
    }

}
