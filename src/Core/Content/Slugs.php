<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Content;

use Nata\ORM\Table;
use Nata\Utility\Inflector;

/**
 * Slugs of the public URLs of the content (/noticias/<slug>, /paginas/<slug>).
 *
 * A slug is unique per tenant (UNIQUE (tenant_id, slug)), so it is made unique
 * BEFORE saving: a repeated title gets "-2", "-3", ... instead of failing on
 * the duplicate (NataPHP 1.1.10) or replacing the other record (1.1.9's save()).
 */
class Slugs {

/**
 * Maximum length (the slug columns are varchar(200)).
 *
 * @var int
 */
    public const MAX_LENGTH = 180;

/**
 * ASCII slug of a text ("Ação de 2.ª fase" → "acao-de-2-fase"); "conteudo" when
 * nothing is left.
 *
 * @param string $text Text (usually the title).
 * @return string
 */
    public static function fromText(string $text): string {
        $slug = trim((string)Inflector::slug($text, '-', true, true), '-');
        $slug = rtrim(substr($slug, 0, self::MAX_LENGTH), '-');

        return $slug === '' ? 'conteudo' : $slug;
    }

/**
 * A slug of the text not used by another row of the table in the current
 * tenant ("festa", "festa-2", "festa-3"...).
 *
 * @param \Nata\ORM\Table $table Table with a slug column (scoped by tenant).
 * @param string $text Text (usually the title).
 * @param int|null $exceptId Row being edited (its own slug is free).
 * @return string
 */
    public static function unique(Table $table, string $text, ?int $exceptId = null): string {
        $base = self::fromText($text);
        $alias = $table->alias();
        $candidate = $base;
        for ($number = 2; ; $number++) {
            $conditions = [$alias . '.slug' => $candidate];
            if ($exceptId !== null) {
                $conditions[$alias . '.id !='] = $exceptId;
            }
            if (!$table->exists($conditions)) {
                return $candidate;
            }
            $suffix = '-' . $number;
            $candidate = rtrim(substr($base, 0, self::MAX_LENGTH - strlen($suffix)), '-') . $suffix;
        }
    }

}
