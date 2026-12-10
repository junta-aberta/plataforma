<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Notify;

use App\Core\Tenancy\TenantContext;
use DateTimeImmutable;
use DateTimeZone;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Notify\Service\Bus;
use Notify\Service\DefinitionRegistry;
use Notify\Service\Notifier;
use Notify\Service\TemplateLoader;
use Notify\Service\TemplateLocator;

/**
 * Notifications of the modules through nataphp/notify, always inside the
 * current freguesia.
 *
 * A module registers each notification in its bootstrap (register()) and
 * keeps its templates in `plugins/<Module>/templates/notifications/<key as
 * folders>/email/` (subject.txt, text.txt and html.html, which the Notify
 * requires but TenantMail does not use: TenantMailChannel builds the HTML).
 * send() goes at once, inside the freguesia of the request or of the
 * scheduled job, through our own bus: only the `email` channel, which is
 * TenantMailChannel, and no silent hours, so nothing waits for the Notify
 * worker (it would run outside any freguesia). The Notify ledger
 * (notify_notification_deliveries, scope_id = the freguesia) is internal: it
 * records each send and is purged after `Notify.keepDays`.
 */
final class Notifications {

/**
 * The notifier, built once.
 *
 * @var \Notify\Service\Notifier|null
 */
    private static ?Notifier $_notifier = null;

/**
 * Registers a notification (a Notify definition), sent by email.
 *
 * @param string $key Key, "<module>.<name>" (also the templates' folder).
 * @return void
 */
    public static function register(string $key): void {
        // The keys have dots: the whole list is written, never a dotted path.
        $definitions = (array)(Configure::read('Notify.definitions') ?: []);
        $definitions[$key] = ['defaultChannels' => ['email']];
        Configure::write('Notify.definitions', $definitions);
        self::$_notifier = null;
    }

/**
 * Sends a notification to a recipient with an `email` (a row of a module,
 * such as a subscription), at once.
 *
 * @param string $key Registered key.
 * @param \Nata\ORM\Entity $recipient Recipient (its table and id identify it in the ledger).
 * @param array<string, mixed> $vars Variables of the templates; `button` ({label, url}) is the main link.
 * @param string|null $contextModel What the notification is about (e.g. "Meetings"), for the ledger.
 * @param int|null $contextId Its id.
 * @return bool Sent.
 */
    public static function send(string $key, Entity $recipient, array $vars, ?string $contextModel = null, ?int $contextId = null): bool {
        $pending = self::notifier()->using($key)
            ->to($recipient)
            ->set($vars)
            ->noDedupe()
            ->scope((int)TenantContext::current()->id);
        if ($contextModel !== null && $contextId !== null) {
            $pending->context($contextModel, $contextId);
        }
        $report = $pending->send();

        return ($report['email']['status'] ?? null) === 'sent';
    }

/**
 * Deletes the ledger rows of the current freguesia older than
 * `Notify.keepDays` (retention job `notify.deliveries`).
 *
 * @return int Rows deleted.
 */
    public static function purgeDeliveries(): int {
        $before = new DateTimeImmutable(sprintf('-%d days', (int)Configure::read('Notify.keepDays')), new DateTimeZone('UTC'));

        return (int)TableRegistry::get('Notify.NotificationDeliveries')->deleteAll([
            'scope_id' => (int)TenantContext::current()->id,
            'created <' => $before->format('Y-m-d H:i:s'),
        ]);
    }

/**
 * The notifier: our bus, with the templates of the application and of each
 * module, and only the email channel.
 *
 * @return \Notify\Service\Notifier
 */
    public static function notifier(): Notifier {
        if (self::$_notifier === null) {
            $roots = [ROOT . 'templates' . DS . 'notifications' . DS];
            foreach (glob(ROOT . 'plugins' . DS . '*' . DS . 'templates' . DS . 'notifications', GLOB_ONLYDIR) ?: [] as $directory) {
                $roots[] = $directory . DS;
            }
            $bus = new Bus(new DefinitionRegistry(), new TemplateLoader(new TemplateLocator($roots)));
            $bus->registerChannel(new TenantMailChannel());
            self::$_notifier = new Notifier($bus);
        }

        return self::$_notifier;
    }

}
