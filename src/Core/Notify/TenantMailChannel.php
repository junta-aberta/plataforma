<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Notify;

use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use Notify\Core\ChannelInterface;
use Notify\Core\NonRetryableChannelException;
use Notify\Core\NotificationDefinition;
use Notify\Core\RecipientAddress;

/**
 * The `email` channel of nataphp/notify for the platform: every email goes
 * through TenantMail (the freguesia's name and colour, replies to the
 * junta, and nothing to visitors of a demonstration freguesia). The body is
 * the template's text.txt, one paragraph per block separated by a blank
 * line (TenantMail makes the HTML); the main link is the `button` variable
 * ({label, url}). A failure is never retried by the Notify worker, which runs
 * outside any freguesia: it is a failed row of the ledger, and in the log.
 */
final class TenantMailChannel implements ChannelInterface {

/**
 * Channel name.
 *
 * @return string
 */
    public function name(): string {
        return 'email';
    }

/**
 * Sends the rendered email to the recipient.
 *
 * @param \Notify\Core\RecipientAddress $to Recipient.
 * @param array<string, mixed> $payload Rendered payload (subject, text, html).
 * @param \Notify\Core\NotificationDefinition $definition Definition.
 * @param array<string, mixed> $context Context (vars: the button).
 * @return string|null
 * @throws \Notify\Core\NonRetryableChannelException No address, a demonstration freguesia, or the email failed.
 */
    public function sendNow(RecipientAddress $to, array $payload, NotificationDefinition $definition, array $context): ?string {
        $email = trim((string)($to->email ?? ''));
        if ($email === '') {
            throw new NonRetryableChannelException('Missing recipient email.', 'email', 'missing_recipient');
        }
        if (TenantContext::current()->demo && !TenantMail::isManagementAccount($email)) {
            throw new NonRetryableChannelException('Demonstration freguesia: emails only reach management accounts.', 'email', 'demonstration');
        }
        $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', (string)($payload['text'] ?? '')) ?: [])));
        $button = $context['vars']['button'] ?? null;
        $button = is_array($button) && isset($button['label'], $button['url']) ? ['label' => (string)$button['label'], 'url' => (string)$button['url']] : null;
        if (!TenantMail::send($email, trim((string)($payload['subject'] ?? '')), $paragraphs, $button)) {
            throw new NonRetryableChannelException('The email was not sent (see the log).', 'email', 'mailer_error');
        }

        return null;
    }

}
