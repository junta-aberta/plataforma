<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Model\Table;

use App\Core\Tenancy\TenantScopedTable;

/**
 * News: table news_items (domain table, scoped by tenant).
 */
class NewsItems extends TenantScopedTable {}
