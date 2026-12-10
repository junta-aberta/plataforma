<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Content;

use App\Core\Features\Features;
use Closure;
use Doctrine\DBAL\Connection;
use LogicException;
use Nata\Core\Configure;
use Nata\Database\ConnectionManager;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * The minutes (atas) of the junta, each one in a single place.
 *
 * Two modules may hold minutes without knowing each other:
 * - the owner (the meetings): each minutes belongs to its meeting. While its
 *   feature is on, it is the place of the minutes, and it lists them for the
 *   others (`registerOwner()`);
 * - the archive (the documents): minutes as loose documents, the only place
 *   when there is no owner. With an owner on, it keeps only the minutes not yet
 *   attached to a meeting, and hands one over (`registerArchive()`).
 *
 * `transfer()` moves minutes from the archive to the owner in one
 * transaction: the archive deletes its record and keeps the file, the owner
 * attaches the same file, and the file passes to the owner's category (so its
 * access policy is the owner's). Nothing is copied and nothing is lost.
 */
final class Minutes {

/**
 * The owner: feature, public path, file category, list.
 *
 * @var array{feature: string, url: string, category: string, list: \Closure}|null
 */
    private static ?array $_owner = null;

/**
 * The archive: feature, list of the unattached minutes, release.
 *
 * @var array{feature: string, unattached: \Closure, release: \Closure}|null
 */
    private static ?array $_archive = null;

/**
 * Registers the owner of the minutes.
 *
 * @param string $feature Feature of the owner.
 * @param string $url Public page of the minutes (e.g. /reunioes).
 * @param string $category File category of its documents.
 * @param \Closure $list fn (?int $year): array of the published minutes, the
 *   latest first, each {title, date, file_uuid, file_name, file_size, page_url}.
 * @return void
 */
    public static function registerOwner(string $feature, string $url, string $category, Closure $list): void {
        self::$_owner = ['feature' => $feature, 'url' => $url, 'category' => $category, 'list' => $list];
    }

/**
 * Registers the archive of loose minutes.
 *
 * @param string $feature Feature of the archive.
 * @param \Closure $unattached fn (): array of its minutes, the latest first,
 *   each {id, title, date, published}.
 * @param \Closure $release fn (int $id): ?int: deletes the record (never the
 *   file) and returns the id of its file; null when there is no such minutes.
 * @return void
 */
    public static function registerArchive(string $feature, Closure $unattached, Closure $release): void {
        self::$_archive = ['feature' => $feature, 'unattached' => $unattached, 'release' => $release];
    }

/**
 * Whether the minutes belong to their meetings in the current tenant (the
 * owner's feature is on).
 *
 * @return bool
 */
    public static function owned(): bool {
        return self::$_owner !== null && Features::enabled(self::$_owner['feature']);
    }

/**
 * Public page of the owner (null without one on).
 *
 * @return string|null
 */
    public static function ownerUrl(): ?string {
        return self::owned() ? self::$_owner['url'] : null;
    }

/**
 * The published minutes of the owner (empty without one on).
 *
 * @param int|null $year Only those of a year.
 * @return array<int, array{title: string, date: mixed, file_uuid: string, file_name: string, file_size: int, page_url: string}>
 */
    public static function ownedMinutes(?int $year = null): array {
        return self::owned() ? (array)(self::$_owner['list'])($year) : [];
    }

/**
 * The minutes of the archive still to attach to a meeting: only while an
 * owner is on (otherwise the archive is the place of the minutes).
 *
 * @return array<int, array{id: int, title: string, date: mixed, published: bool}>
 */
    public static function unattached(): array {
        if (!self::owned() || self::$_archive === null || !Features::enabled(self::$_archive['feature'])) {
            return [];
        }

        return (array)(self::$_archive['unattached'])();
    }

/**
 * Moves minutes of the archive to the owner, in one transaction.
 *
 * @param int $archiveId Id of the minutes in the archive (of unattached()).
 * @param \Closure $attach fn (int $fileId, string $title): void, the owner
 *   attaching the file; $title is the minutes' title in the archive, which the
 *   owner keeps as a term of the search.
 * @return int Id of the file.
 * @throws \LogicException No owner and archive on, or not one of unattached().
 * @throws \Throwable What the archive or the owner threw (nothing changed).
 */
    public static function transfer(int $archiveId, Closure $attach): int {
        $title = null;
        foreach (self::unattached() as $minutes) {
            if ((int)$minutes['id'] === $archiveId) {
                $title = (string)$minutes['title'];
            }
        }
        if ($title === null) {
            throw new LogicException('Not minutes of the archive waiting for a meeting.');
        }
        $connection = self::_connection();
        $connection->beginTransaction();
        try {
            $fileId = (self::$_archive['release'])($archiveId);
            if ($fileId === null) {
                throw new LogicException('The archive did not release the minutes.');
            }
            $attach((int)$fileId, $title);
            TableRegistry::get('Files.Files')->updateAll(['category' => self::$_owner['category']], ['id' => (int)$fileId]);
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return (int)$fileId;
    }

/**
 * Forgets the owner and the archive (tests).
 *
 * @return void
 */
    public static function reset(): void {
        self::$_owner = null;
        self::$_archive = null;
    }

/**
 * The connection of the application's tables.
 *
 * @return \Doctrine\DBAL\Connection
 */
    private static function _connection(): Connection {
        return ConnectionManager::get((string)Configure::read('Database.config'))->getDoctrineConnection();
    }

}
