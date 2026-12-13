<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Admin;

use App\Core\Cache\TenantCache;
use App\Core\Calendar\BusinessDays;
use App\Core\Mail\TenantMail;
use Nata\ORM\TableRegistry;

/**
 * «Lembrar {nome}» on the dashboard: an email from one management account to
 * another about something that is theirs and late or due (a request, an entry
 * of the correspondence). At most one reminder per thing a day, whoever sends
 * it, so that a click twice never sends two emails. The email says who sent
 * it, what and the deadline, with the link to its page; nothing of the
 * content of the request (the page has it).
 */
class Reminders {

/**
 * Sends a reminder.
 *
 * @param string $key What it is about, unique in the tenant ('inbox-12', 'correspondence-4').
 * @param int $toUserId Who has it.
 * @param int $fromUserId Who reminds.
 * @param string $what What it is, in a sentence («o pedido «Atestado de residência»»).
 * @param string|null $deadline The deadline in a sentence («o prazo terminou há 3 dias»).
 * @param string $path Its page in the management area.
 * @return string|null Null when sent; otherwise why not (pt-PT, for the flash message).
 */
    public static function send(string $key, int $toUserId, int $fromUserId, string $what, ?string $deadline, string $path): ?string {
        if ($toUserId === $fromUserId) {
            return 'Não precisa de se lembrar a si próprio.';
        }
        $users = TableRegistry::get('Auth.Users');
        $to = $users->find()->where(['Users.id' => $toUserId, 'Users.active' => 1])->first();
        $from = $users->find()->where(['Users.id' => $fromUserId])->first();
        if ($to === null || $from === null || (string)$to->email === '') {
            return 'Essa conta já não está ativa: reatribua.';
        }
        $cacheKey = 'admin.reminder.' . $key . '.' . BusinessDays::today();
        if (!empty(TenantCache::read($cacheKey, 'daily'))) {
            return sprintf('%s já recebeu um lembrete hoje.', self::firstName((string)$to->name));
        }

        $paragraphs = [sprintf('%s pede-lhe que veja %s.', (string)$from->name, $what)];
        if ($deadline !== null && $deadline !== '') {
            $paragraphs[] = ucfirst($deadline) . '.';
        }
        $paragraphs[] = 'Se já não for consigo, pode reatribuí-lo na mesma página.';
        TenantMail::send((string)$to->email, 'Lembrete: ' . strip_tags($what), $paragraphs, ['label' => 'Abrir na gestão', 'url' => TenantMail::url($path)], (string)$from->email ?: null);
        TenantCache::write($cacheKey, 1, 'daily');

        return null;
    }

/**
 * The first name of a person («Rui Fictício» → «Rui»), for «Lembrar o Rui».
 *
 * @param string $name Name.
 * @return string
 */
    public static function firstName(string $name): string {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];

        return $words[0];
    }

/**
 * The label of the button: «Lembrar Rui» (without the article, which would
 * need the person's gender).
 *
 * @param string $name Name.
 * @return string
 */
    public static function label(string $name): string {
        return 'Lembrar ' . self::firstName($name);
    }

}
