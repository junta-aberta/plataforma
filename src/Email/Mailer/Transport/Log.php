<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Email\Mailer\Transport;

use Nata\Email\Mailer\Message;
use Nata\Email\Mailer\Transport;
use Nata\I18n\Time;

/**
 * Writes outgoing emails to LOGS/email.log instead of sending them.
 *
 * Selected with MAIL_TRANSPORT=Log (the default, for development), so the links
 * of the emails can be copied from the log. The HTTP tests read the same file
 * (HttpTestCase::sentEmails()). Copied from appontece.
 */
class Log extends Transport {

/**
 * Appends the message to the log file.
 *
 * @param \Nata\Email\Mailer\Message $message Message to "send".
 * @return bool Always true when the log is writable.
 */
    public function send(Message $message): bool {
        $recipients = [];
        foreach ($message->to() as $address) {
            $recipients[] = (string)$address;
        }

        $headers = '';
        $replyTo = [];
        foreach ($message->replyTo() ?? [] as $address) {
            $replyTo[] = (string)$address;
        }
        if ($replyTo !== []) {
            $headers .= 'Reply-To: ' . implode(', ', $replyTo) . "
";
        }
        foreach ((array)$message->header() as $name => $value) {
            $headers .= $name . ': ' . $value . "\n";
        }
        $entry = sprintf(
            "==== %s ====\nTo: %s\nSubject: %s\n%s\n%s\n\n",
            (new Time('now'))->timezone('Europe/Lisbon')->format('Y-m-d H:i:s'),
            implode(', ', $recipients),
            (string)$message->subject(),
            $headers,
            trim((string)($message->textMessage() ?: strip_tags((string)$message->htmlMessage())))
        );

        $this->_id = uniqid('log', true);
        if (!is_dir(LOGS)) {
            mkdir(LOGS, 0775, true);
        }

        return file_put_contents(LOGS . 'email.log', $entry, FILE_APPEND | LOCK_EX) !== false;
    }

}
