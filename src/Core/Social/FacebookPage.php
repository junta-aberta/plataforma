<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Social;

use App\Core\Auth\Secrets;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * The current freguesia's Facebook page: connect it (the page and its token,
 * encrypted), disconnect it and post on it. A token refused by Facebook marks
 * the page as needing to be connected again (invalid_at): the management
 * area says so, and nothing is posted until then.
 */
class FacebookPage {

/**
 * The connected page of the current tenant, or null.
 *
 * @return \Nata\ORM\Entity|null
 */
    public static function current(): ?Entity {
        return TableRegistry::get('Social.FacebookPages')->find()->first();
    }

/**
 * Whether the news can be posted: the installation has a Meta app and the
 * freguesia a page whose token Facebook has not refused.
 *
 * @return bool
 */
    public static function usable(): bool {
        if (!FacebookClient::isConfigured()) {
            return false;
        }
        $page = self::current();

        return $page !== null && $page->invalid_at === null;
    }

/**
 * Connects a page (replacing the one connected before).
 *
 * @param array{id: string, name: string, access_token: string} $page Page (FacebookClient::pages()).
 * @param int|null $userId Who connected it.
 * @return \Nata\ORM\Entity
 */
    public static function connect(array $page, ?int $userId): Entity {
        $table = TableRegistry::get('Social.FacebookPages');
        $row = self::current() ?? $table->newEntity([]);
        $row->set([
            'page_id' => $page['id'],
            'page_name' => mb_substr($page['name'], 0, 255),
            'access_token' => Secrets::encrypt($page['access_token']),
            'connected_by' => $userId,
            'invalid_at' => null,
            'last_error' => null,
        ]);

        return $table->save($row);
    }

/**
 * Disconnects the page.
 *
 * @return bool Whether there was one.
 */
    public static function disconnect(): bool {
        $page = self::current();
        if ($page === null) {
            return false;
        }

        return (bool)TableRegistry::get('Social.FacebookPages')->delete($page);
    }

/**
 * Posts on the page.
 *
 * @param string $message Text.
 * @param string $link Address.
 * @return string Id of the post.
 * @throws \App\Core\Social\FacebookException Not usable, or refused (a refused
 *   token marks the page to be connected again).
 */
    public static function publish(string $message, string $link): string {
        $page = self::current();
        if ($page === null || $page->invalid_at !== null || !FacebookClient::isConfigured()) {
            throw new FacebookException('A página do Facebook não está ligada.');
        }
        try {
            $token = Secrets::decrypt((string)$page->access_token);
        } catch (Throwable $throwable) {
            self::_markInvalid($page, 'O acesso à página guardado já não se consegue ler.');
            throw new FacebookException('A página do Facebook tem de ser ligada de novo.', FacebookException::INVALID_TOKEN, $throwable);
        }

        try {
            return FacebookClient::create()->publish((string)$page->page_id, $token, $message, $link);
        } catch (FacebookException $exception) {
            if ($exception->isInvalidToken()) {
                self::_markInvalid($page, $exception->getMessage());
            }
            throw $exception;
        }
    }

/**
 * Marks the page to be connected again.
 *
 * @param \Nata\ORM\Entity $page Page.
 * @param string $error Reason.
 * @return void
 */
    private static function _markInvalid(Entity $page, string $error): void {
        $page->set(['invalid_at' => gmdate('Y-m-d H:i:s'), 'last_error' => mb_substr($error, 0, 500)]);
        TableRegistry::get('Social.FacebookPages')->save($page);
    }

}
