<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Gallery\Model\Table;

use App\Core\Files\Photos;
use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Query;

/**
 * Albums of the photo gallery: table gallery_albums (domain table, scoped by
 * tenant), each with its photos (App\Core\Files\Photos).
 */
class GalleryAlbums extends TenantScopedTable {

/**
 * The photos of an album (App\Core\Files\Photos).
 *
 * @param array $config Table configuration.
 * @return void
 */
    public function initialize($config) {
        parent::initialize($config);
        Photos::associate($this);
    }

/**
 * The published albums, the most recent first (by the day of the photos,
 * then by when they were made), with their photos.
 *
 * @param \Nata\ORM\Query $query Query.
 * @param array $options Options.
 * @return \Nata\ORM\Query
 */
    public function findPublished(Query $query, array $options): Query {
        return $query
            ->where(['GalleryAlbums.published' => 1])
            ->contain([Photos::ASSOCIATION])
            ->order(['GalleryAlbums.taken_on' => 'DESC', 'GalleryAlbums.created' => 'DESC', 'GalleryAlbums.id' => 'DESC']);
    }

}
