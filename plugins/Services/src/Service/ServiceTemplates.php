<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Service;

use App\Core\Content\Slugs;
use Services\Model\Table\Services as ServicesTable;
use LogicException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Ready-made services (config/service_templates.php): the junta adds one to its
 * catalog in one step, already with its description, deadline and online form,
 * and then edits it like any other service. A template is only data and is
 * offered once per tenant (services.template); the service starts hidden, so
 * that the junta reviews it before publishing.
 */
class ServiceTemplates {

/**
 * Every template: key => its values (see config/service_templates.php).
 *
 * @return array<string, array>
 */
    public static function all(): array {
        return require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'service_templates.php';
    }

/**
 * The templates offered to the juntas that the tenant has not used yet: key =>
 * its values. A template with `'offered' => false` stays in the file, with its
 * tests, but is not offered.
 *
 * @return array<string, array>
 */
    public static function available(): array {
        return array_filter(self::_unused(), fn (array $template) => ($template['offered'] ?? true) !== false);
    }

/**
 * Every template the tenant has not used yet, offered or not: key => its values.
 *
 * @return array<string, array>
 */
    private static function _unused(): array {
        $used = array_map(fn ($service) => (string)$service->template, TableRegistry::get('Services.Services')->find()
            ->where(['Services.template IS NOT' => null])->toArray());

        return array_diff_key(self::all(), array_flip($used));
    }

/**
 * Creates the service of a template, hidden, with the fields of its form.
 *
 * @param string $key Key of a template the tenant has not used yet (offered
 *   or not: the junta only adds the offered ones, through available()).
 * @return \Nata\ORM\Entity The service.
 * @throws \LogicException An unknown or already used template.
 */
    public static function create(string $key): Entity {
        $template = self::_unused()[$key] ?? null;
        if ($template === null) {
            throw new LogicException(sprintf('Service template "%s" is unknown or already used.', $key));
        }
        $services = TableRegistry::get('Services.Services');
        $values = array_diff_key($template, array_flip(['fields', 'note', 'offered']));
        $slug = Slugs::unique($services, (string)$values['title']);
        if (in_array($slug, ServicesTable::RESERVED_SLUGS, true)) {
            $slug = Slugs::unique($services, $values['title'] . ' servico');
        }
        $service = $services->save(['template' => $key, 'slug' => $slug, 'published' => 0] + $values);

        $fields = TableRegistry::get('Services.ServiceFields');
        foreach ((array)$template['fields'] as $position => $field) {
            $fields->save(['service_id' => (int)$service->id, 'position' => $position + 1] + $field + ['options' => null, 'description' => null]);
        }

        return $service;
    }

}
