<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use Nata\ORM\Association\BelongsTo;
use Nata\ORM\Association\HasMany;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\Utility\Inflector;
use PHPUnit\Framework\TestCase;

/**
 * The Portuguese terms of the glossary (config/glossary.php) inflect correctly in
 * every code path of Nata that derives names from them, with the rules that the
 * application registers at bootstrap (config/inflections.php, required from
 * config/bootstrap.inc.php; the test bootstrap loads the application bootstrap,
 * so these are the rules the application really runs with).
 *
 * Checked for every term: pluralize/singularize (both ways and idempotent),
 * tableize/classify (also inside compound names), the default entity class of a
 * Table class named after the plural (Table::entityClass(), through
 * Table::_getDefaultEntityClass()), and the foreign keys and property names of
 * real HasMany and BelongsTo association objects. These need no database: the
 * tables are built with an explicit table name and a fixed primary key, so the
 * schema is never read. Finally, GLOSSARY.md must list exactly the same terms.
 */
class GlossaryInflectorTest extends TestCase {

/**
 * Namespace of the probe Table and Entity classes declared by this test.
 *
 * @var string
 */
    private const PROBE_NAMESPACE = 'TestCase\GlossaryProbe\Model';

/**
 * Glossary terms: [singular => plural].
 *
 * @return array<string, string>
 */
    private function _glossaryTerms(): array {
        return require ROOT . 'config' . DS . 'glossary.php';
    }

/**
 * Builds a Table for the given table name with a fixed primary key, so that
 * associations never read the schema from the database.
 *
 * @param string $tableName Table name.
 * @return \Nata\ORM\Table
 */
    private function _table(string $tableName): Table {
        return new class(['table' => $tableName, 'className' => Inflector::camelize($tableName), 'tablePrefix' => null]) extends Table {

/**
 * Primary key, fixed so that the schema is never read.
 *
 * @var string
 */
            protected $_primaryKey = 'id';

        };
    }

/**
 * Bootstrap registers the inflection rules of the glossary.
 *
 * @return void
 */
    public function testBootstrapRequiresTheInflections(): void {
        $bootstrap = (string)file_get_contents(ROOT . 'config' . DS . 'bootstrap.inc.php');

        $this->assertMatchesRegularExpression('/require\s+__DIR__\s*\.\s*DS\s*\.\s*\'inflections\.php\'/', $bootstrap);
    }

/**
 * Every term pluralises and singularises to its glossary forms, and inflecting
 * a form that is already singular or plural leaves it unchanged.
 *
 * @return void
 */
    public function testPluralizeAndSingularize(): void {
        foreach ($this->_glossaryTerms() as $singular => $plural) {
            $this->assertSame($plural, Inflector::pluralize($singular), "pluralize('$singular')");
            $this->assertSame($singular, Inflector::singularize($plural), "singularize('$plural')");
            $this->assertSame($singular, Inflector::singularize($singular), "singularize('$singular')");
            $this->assertSame($plural, Inflector::pluralize($plural), "pluralize('$plural')");
        }
    }

/**
 * Table names from class names and class names from table names, for the term
 * alone and at the end of a compound name.
 *
 * @return void
 */
    public function testTableizeAndClassify(): void {
        foreach ($this->_glossaryTerms() as $singular => $plural) {
            $className = Inflector::camelize($singular);

            $this->assertSame($plural, Inflector::tableize($className), "tableize('$className')");
            $this->assertSame($className, Inflector::classify($plural), "classify('$plural')");
            $this->assertSame('tenant_' . $plural, Inflector::tableize('Tenant' . $className), "tableize('Tenant$className')");
            $this->assertSame('Tenant' . $className, Inflector::classify('tenant_' . $plural), "classify('tenant_$plural')");
        }
    }

/**
 * A Table class named after the plural resolves to the entity class named
 * after the singular (Table::entityClass(), which singularises the short class
 * name). The probe classes are declared with eval() because the resolution
 * depends on the real class name.
 *
 * @return void
 */
    public function testDefaultEntityClass(): void {
        foreach ($this->_glossaryTerms() as $singular => $plural) {
            $tableClassName = Inflector::camelize($plural);
            $entityClassName = Inflector::camelize($singular);
            if ($tableClassName === $entityClassName) {
                // Uninflected term: the probe would need a Table and an Entity with the same name.
                $tableClassName .= 'Items';
                $entityClassName .= 'Item';
            }
            $tableClass = self::PROBE_NAMESPACE . '\Table\\' . $tableClassName;
            $entityClass = self::PROBE_NAMESPACE . '\Entity\\' . $entityClassName;
            if (!class_exists($tableClass, false)) {
                eval(sprintf('namespace %s\Table; class %s extends \%s {}', self::PROBE_NAMESPACE, $tableClassName, Table::class));
                eval(sprintf('namespace %s\Entity; class %s extends \%s {}', self::PROBE_NAMESPACE, $entityClassName, Entity::class));
            }

            $table = new $tableClass(['table' => $plural, 'className' => $tableClassName, 'tablePrefix' => null]);

            $this->assertSame($entityClass, $table->entityClass(), "entity class of the table class $tableClassName");
        }
    }

/**
 * Foreign keys and property names of real association objects between a
 * glossary table and an English table.
 *
 * @return void
 */
    public function testAssociationForeignKeysAndPropertyNames(): void {
        $otherTable = $this->_table('news_items');
        foreach ($this->_glossaryTerms() as $singular => $plural) {
            $termTable = $this->_table($plural);
            $alias = Inflector::camelize($plural);

            // NewsItems belongsTo <Term>: news_items.<singular>_id, property <singular>.
            $belongsTo = new BelongsTo($alias, ['sourceTable' => $otherTable, 'className' => $termTable]);
            $this->assertSame($singular . '_id', $belongsTo->foreignKey(), "belongsTo $alias foreign key");
            $this->assertSame($singular, $belongsTo->propertyName(), "belongsTo $alias property");

            // NewsItems hasMany <Term>: property <plural> (underscored alias).
            $hasManyTerm = new HasMany($alias, ['sourceTable' => $otherTable, 'className' => $termTable]);
            $this->assertSame($plural, $hasManyTerm->propertyName(), "hasMany $alias property");
            $this->assertSame($singular, $hasManyTerm->singularPropertyName(), "hasMany $alias singular property");

            // <Term> hasMany NewsItems: news_items.<singular>_id.
            $hasManyFromTerm = new HasMany('NewsItems', ['sourceTable' => $termTable, 'className' => $otherTable]);
            $this->assertSame($singular . '_id', $hasManyFromTerm->foreignKey(), "$alias hasMany NewsItems foreign key");
        }
    }

/**
 * GLOSSARY.md lists exactly the terms of config/glossary.php, with the same
 * singular and plural forms.
 *
 * The code forms are read from the table between the markers
 * "<!-- glossary-terms:start -->" and "<!-- glossary-terms:end -->": each row
 * starts with the singular and the plural in backticks,
 * "| `edital` | `editais` | ...".
 *
 * @return void
 */
    public function testGlossaryDocumentListsTheSameTerms(): void {
        $document = (string)file_get_contents(ROOT . 'GLOSSARY.md');
        $this->assertMatchesRegularExpression('/<!-- glossary-terms:start -->(.*)<!-- glossary-terms:end -->/s', $document);
        preg_match('/<!-- glossary-terms:start -->(.*)<!-- glossary-terms:end -->/s', $document, $section);
        preg_match_all('/^\|\s*`([a-z_]+)`\s*\|\s*`([a-z_]+)`\s*\|/m', $section[1], $rows, PREG_SET_ORDER);

        $documentedTerms = [];
        foreach ($rows as $row) {
            $documentedTerms[$row[1]] = $row[2];
        }

        $expectedTerms = $this->_glossaryTerms();
        ksort($documentedTerms);
        ksort($expectedTerms);
        $this->assertSame($expectedTerms, $documentedTerms);
    }

}
