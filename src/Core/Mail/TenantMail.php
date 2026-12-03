<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Mail;

use App\Core\Auth\Email;
use App\Core\Auth\Roles;
use App\Core\Tenancy\TenantContext;
use App\Core\Theme\TenantColors;
use Nata\Core\Configure;
use Nata\Email\Mailer;
use Nata\Log\Log;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * Emails of the current tenant, sent right away (no queue).
 *
 * The sender is Mail.fromAddress with the tenant's name as the sender's name;
 * replies go to the tenant's email (Reply-To). Every email has a plain-text and
 * an HTML body. The HTML uses what every mail client renders: tables and
 * inline styles, the tenant's name in its primary colour (with AA contrast,
 * TenantColors) and no images (many clients block them). Pattern of appontece's
 * Mail service.
 *
 * In a demonstration freguesia (tenants.demo) only the management accounts
 * receive emails: whoever tries the public forms gets nothing (the band on the
 * site says nothing is handled there), so the demonstration never mails strangers.
 */
class TenantMail {

/**
 * Page background, text and secondary text colours of the HTML body.
 *
 * @var string
 */
    public const BACKGROUND = '#f3f4f6';

/**
 * Text colour.
 *
 * @var string
 */
    public const TEXT = '#1a1a1a';

/**
 * Secondary text colour.
 *
 * @var string
 */
    public const MUTED = '#4b5563';

/**
 * Sends an email of the current tenant.
 *
 * @param string $to Recipient address.
 * @param string $subject Subject.
 * @param array<int, string> $paragraphs Paragraphs of the body (plain text; escaped in the HTML).
 * @param array{label: string, url: string}|null $button Main link, shown as a button (and in full in the text body).
 * @param string|null $replyTo Reply-To (default: the tenant's email).
 * @return bool Sent (a failure is logged, never thrown).
 */
    public static function send(string $to, string $subject, array $paragraphs, ?array $button = null, ?string $replyTo = null): bool {
        $tenant = TenantContext::current();
        if ($tenant->demo && !self::isManagementAccount($to)) {
            Log::write('info', 'Email not sent (demonstration freguesia): ' . self::_oneLine($subject));

            return false;
        }
        $text = implode("\n\n", $paragraphs);
        $html = '';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p style="margin:0 0 16px;white-space:pre-line">' . self::escape($paragraph) . '</p>';
        }
        if ($button !== null) {
            $text .= "\n\n" . $button['label'] . ":\n" . $button['url'];
            $html .= self::_button($button['label'], $button['url']);
        }
        $text .= "\n\n--\n" . $tenant->name;

        try {
            $mailer = new Mailer('default');
            $mailer->from((string)Configure::read('Mail.fromAddress'), (string)$tenant->name);
            $mailer->to($to);
            $replyTo = $replyTo ?? (string)$tenant->email;
            if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL) !== false) {
                $mailer->replyTo($replyTo);
            }
            $mailer->subject(self::_oneLine($subject));
            $mailer->send([
                'text' => $text,
                'html' => self::layout($html),
            ]);
            if ($mailer->hasError()) {
                Log::write('error', 'Email failed: ' . implode('; ', array_map('strval', (array)$mailer->getError())));

                return false;
            }
        } catch (Throwable $throwable) {
            Log::write('error', 'Email failed: ' . $throwable->getMessage());

            return false;
        }

        return true;
    }

/**
 * Whether an email belongs to an active management account of the current
 * tenant (the only recipients of the emails of a demonstration freguesia).
 *
 * @param string $email Recipient.
 * @return bool
 */
    public static function isManagementAccount(string $email): bool {
        $user = TableRegistry::get('Auth.Users')->find()
            ->select(['Users.id'])
            ->where(['Users.email' => Email::normalize($email), 'Users.active' => 1])
            ->first();

        return $user !== null && array_intersect(Roles::forUser((int)$user->id), Roles::MANAGEMENT) !== [];
    }

/**
 * Absolute address of a path on the current tenant's domain.
 *
 * @param string $path Path, starting with /.
 * @return string URL.
 */
    public static function url(string $path): string {
        return 'https://' . TenantContext::current()->domain . $path;
    }

/**
 * Wraps a body in the email layout: the tenant's name on its primary colour,
 * the body in a white card.
 *
 * @param string $html Body (HTML).
 * @return string Full HTML.
 */
    public static function layout(string $html): string {
        $tenant = TenantContext::current();
        $colors = TenantColors::calculate($tenant->primary_color, $tenant->secondary_color)['variables'];
        $primary = $colors['--tenant-primary'] ?? '#2b363c';
        $onPrimary = $colors['--tenant-primary-contrast'] ?? '#ffffff';
        $font = 'font-family:Arial,Helvetica,sans-serif';

        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" bgcolor="' . self::BACKGROUND . '" style="background:' . self::BACKGROUND . '">'
            . '<tr><td align="center" style="padding:24px 12px">'
            . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="560" style="width:100%;max-width:560px">'
            . '<tr><td bgcolor="' . $primary . '" style="background:' . $primary . ';padding:16px 24px;border-radius:12px 12px 0 0;' . $font . ';font-size:20px;font-weight:700;color:' . $onPrimary . '">'
            . self::escape($tenant->name)
            . '</td></tr>'
            . '<tr><td bgcolor="#ffffff" style="background:#ffffff;border-radius:0 0 12px 12px;padding:24px;' . $font . ';font-size:15px;line-height:1.5;color:' . self::TEXT . '">'
            . $html
            . '</td></tr>'
            . '</table>'
            . '</td></tr></table>';
    }

/**
 * Escapes for HTML.
 *
 * @param mixed $value Value.
 * @return string
 */
    public static function escape($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

/**
 * Button of the main link, in the tenant's primary colour.
 *
 * @param string $label Text.
 * @param string $url Address.
 * @return string HTML.
 */
    private static function _button(string $label, string $url): string {
        $tenant = TenantContext::current();
        $colors = TenantColors::calculate($tenant->primary_color, $tenant->secondary_color)['variables'];
        $primary = $colors['--tenant-primary'] ?? '#2b363c';
        $onPrimary = $colors['--tenant-primary-contrast'] ?? '#ffffff';

        return '<p style="margin:8px 0 16px"><a href="' . self::escape($url) . '" style="display:inline-block;background:' . $primary . ';color:' . $onPrimary . ';text-decoration:none;font-weight:700;padding:12px 20px;border-radius:8px">'
            . self::escape($label) . '</a></p>'
            . '<p style="margin:0 0 16px;color:' . self::MUTED . ';font-size:13px">Se o botão não funcionar, copie este endereço para o navegador:<br>' . self::escape($url) . '</p>';
    }

/**
 * A subject on one line (any whitespace run, line breaks included, becomes a space).
 *
 * @param string $subject Subject.
 * @return string
 */
    private static function _oneLine(string $subject): string {
        return trim((string)preg_replace('/\s+/u', ' ', $subject));
    }

}
