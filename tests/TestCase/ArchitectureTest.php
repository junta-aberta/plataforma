<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use App\Core\Tenancy\TenantScopedTable;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;

/**
 * Architecture rules (see CLAUDE.md), checked in the code.
 */
class ArchitectureTest extends TestCase {

/**
 * Marker that justifies a manual join() in plugins/ (on the same line).
 *
 * @var string
 */
    public const JOIN_JUSTIFICATION = 'junta-aberta: join-justified:';

/**
 * Forbidden patterns in the plugins/ code: [regex => reason].
 *
 * @return array<string, string>
 */
    public static function forbiddenPatterns(): array {
        return [
            '/\b(executeQuery|executeStatement|fetchAssociative|fetchAllAssociative|getDoctrineConnection)\s*\(/' => 'Direct SQL on the connection: bypasses the tenant scoping.',
            '/\bConnectionManager\b/' => 'Direct access to the connection: use the domain tables.',
            '/\bNata\\\\Database\\\\Query\b|new\s+DatabaseQuery\b/' => 'Query without scoping: use Table::find()/query().',
            '/->execute\s*\(\s*[\'"$]/' => 'Raw SQL.',
            '/->upsert\s*\(/' => 'UPSERT does not go through the scoping.',
            '/\bNata\\\\Cache\\\\Cache\b|\bCache::/' => 'Cache only through App\\Core\\Cache\\TenantCache (keys per tenant).',
            '/TenantContext::(run|runAs|withoutScoping)\b|\bGlobalAuthorization\b|\bTenantRunner\b/' => 'Domain code never sets nor switches the tenant.',
            '/->file\s*\(|\bmove_uploaded_file\s*\(|\breadfile\s*\(/' => 'Files only through FileStorage and the Files controller.',
            '/->(join|innerJoin|leftJoin|rightJoin)\s*\(/' => 'A manual join() is not filtered by tenant: use associations (or justify it).',
            '/->clear(Where|Having)\s*\(/' => 'clearWhere()/clearHaving() drop the conditions of the finders: build a new query instead.',
        ];
    }

/**
 * No file in plugins/ uses forbidden patterns (joins only with a justification).
 *
 * @return void
 */
    public function testDomainDoesNotUseForbiddenPatterns(): void {
        $violations = [];
        foreach (self::_files(ROOT . 'plugins', ['php', 'tpl']) as $file) {
            foreach (file($file) as $lineNumber => $line) {
                foreach (self::forbiddenPatterns() as $pattern => $reason) {
                    if (!preg_match($pattern, $line)) {
                        continue;
                    }
                    if (str_contains($pattern, 'join') && str_contains($line, self::JOIN_JUSTIFICATION)) {
                        continue;
                    }
                    $violations[] = sprintf('%s:%d %s', self::_relative($file), $lineNumber + 1, $reason);
                }
            }
        }

        $this->assertSame([], $violations, "Architecture rules violated:\n" . implode("\n", $violations));
    }

/**
 * The patterns detect what they should detect (safeguard against regexes that never match).
 *
 * @return void
 */
    public function testPatternsDetectExamples(): void {
        $examples = [
            '$this->getConnection()->executeQuery("SELECT 1");',
            'use Nata\\Cache\\Cache;',
            'Cache::write("x", 1);',
            '$query->leftJoin(["t" => "tenants"]);',
            'TenantContext::withoutScoping($auth, "x", fn () => 1);',
            '$this->response->file($path);',
            '$query->execute("DELETE FROM news_items");',
            '$query->clearWhere()->where(["id" => 1]);',
        ];
        foreach ($examples as $example) {
            $detected = false;
            foreach (array_keys(self::forbiddenPatterns()) as $pattern) {
                $detected = $detected || (bool)preg_match($pattern, $example);
            }
            $this->assertTrue($detected, $example);
        }
    }

/**
 * Pattern of a where() after a custom finder in the same statement. In NataPHP
 * up to 1.1.9, Query::where() clears the WHERE clause, so it would drop the
 * finder's conditions (a draft or an expired notice would become public): use
 * andWhere(). From 1.2.0 where() adds and clearWhere() clears, so a where()
 * there no longer drops anything; the rule stays so the intent reads the same
 * everywhere (clearWhere() is forbidden in plugins/ by forbiddenPatterns()).
 *
 * @var string
 */
    public const WHERE_AFTER_FINDER = '/->find\(\s*[\'"](?!all[\'"])\w+[\'"][^;]*?->where\s*\(/s';

/**
 * No where() after a custom finder in src/ or plugins/ (it would replace the
 * finder's conditions).
 *
 * @return void
 */
    public function testNoWhereAfterCustomFinder(): void {
        $this->assertSame(1, preg_match(self::WHERE_AFTER_FINDER, "\$table->find('published')\n    ->where(['slug' => \$slug])"));
        $this->assertSame(0, preg_match(self::WHERE_AFTER_FINDER, "\$table->find('published')\n    ->andWhere(['slug' => \$slug])"));
        $this->assertSame(0, preg_match(self::WHERE_AFTER_FINDER, "\$table->find('all')->where(['id' => 1])"));

        $violations = [];
        foreach (array_merge(self::_files(ROOT . 'src', ['php']), self::_files(ROOT . 'plugins', ['php'])) as $file) {
            if (preg_match(self::WHERE_AFTER_FINDER, (string)file_get_contents($file))) {
                $violations[] = self::_relative($file);
            }
        }

        $this->assertSame([], $violations, "where() after a custom finder replaces its conditions: use andWhere().\n" . implode("\n", $violations));
    }

/**
 * Every table in plugins/ extends TenantScopedTable.
 *
 * @return void
 */
    public function testDomainTablesHaveScoping(): void {
        $withoutScoping = [];
        foreach (self::_files(ROOT . 'plugins', ['php']) as $file) {
            if (!str_contains(str_replace('\\', '/', $file), '/Model/Table/')) {
                continue;
            }
            $code = (string)file_get_contents($file);
            if (!preg_match('/^namespace\s+([^;]+);/m', $code, $namespace) || !preg_match('/^(?:abstract\s+|final\s+)?class\s+(\w+)/m', $code, $class)) {
                continue;
            }
            $className = trim($namespace[1]) . '\\' . $class[1];
            if (!(new ReflectionClass($className))->isSubclassOf(TenantScopedTable::class)) {
                $withoutScoping[] = $className;
            }
        }

        $this->assertSame([], $withoutScoping, 'Domain tables without TenantScopedTable.');
    }

/**
 * No resource (CSS, JS, fonts, images) is loaded from third-party domains.
 *
 * @return void
 */
    public function testResourcesAreLocal(): void {
        $files = array_merge(
            self::_files(ROOT . 'templates', ['tpl']),
            self::_files(ROOT . 'plugins', ['tpl']),
            self::_files(ROOT . 'resources' . DS . 'css', ['css']),
            self::_files(ROOT . 'tokens', ['css']),
            [ROOT . 'public' . DS . 'css' . DS . 'app.css']
        );
        $patterns = [
            '/<(link|script|img|source|iframe|video|audio|embed|object)\b[^>]*\b(src|href|data|srcset)\s*=\s*["\']?\s*(https?:)?\/\//i',
            '/url\(\s*["\']?\s*(https?:)?\/\//i',
            '/@import\s+(url\()?\s*["\']?\s*(https?:)?\/\//i',
        ];

        $external = [];
        foreach ($files as $file) {
            $contents = (string)file_get_contents($file);
            foreach ($patterns as $pattern) {
                if (preg_match_all($pattern, $contents, $matches)) {
                    foreach ($matches[0] as $match) {
                        $external[] = self::_relative($file) . ': ' . $match;
                    }
                }
            }
        }

        $this->assertSame([], $external, 'Third-party resources.');
    }

/**
 * The space above and below a public page is set in one place (.page in
 * app.css): every public page's body is `<div class="content page">` and no
 * public template puts py-*, pt-* or pb-* on a .content container. The home
 * page (its own sections) and the layouts are not pages.
 *
 * @return void
 */
    public function testPublicPagesShareTheirSpacing(): void {
        $files = array_merge(self::_files(ROOT . 'templates' . DS . 'http', ['tpl']), self::_files(ROOT . 'plugins', ['tpl']));
        $problems = [];
        foreach ($files as $file) {
            $path = str_replace(DS, '/', self::_relative($file));
            if (!str_contains($path, 'templates/http/') || preg_match('#/(Admin|Platform)/#', $path)) {
                continue;
            }
            $contents = (string)preg_replace('/\{\*.*?\*\}/s', '', (string)file_get_contents($file));
            if (preg_match_all('/class="content\b[^"]*\b(p[tby]-\d+)/', $contents, $matches)) {
                foreach ($matches[1] as $utility) {
                    $problems[] = $path . ': ' . $utility . ' on .content (use .page)';
                }
            }
            $isPage = str_contains($contents, "{block name='content'}") && !preg_match('#(^|/)(layout|error_layout)\.tpl$|templates/http/Home/index\.tpl$#', $path);
            if ($isPage && !str_contains($contents, 'class="content page')) {
                $problems[] = $path . ': the body is not <div class="content page">';
            }
        }

        $this->assertSame([], $problems);
    }

/**
 * Accessible public layout: lang, viewport without zoom lock, skip link and landmarks.
 *
 * @return void
 */
    public function testLayoutIsAccessible(): void {
        foreach (['layout.tpl', 'error_layout.tpl'] as $layoutName) {
            // Without the Smarty comments, which may mention the forbidden attributes.
            $layout = (string)preg_replace('/\{\*.*?\*\}/s', '', (string)file_get_contents(ROOT . 'templates' . DS . 'http' . DS . $layoutName));

            // Other attributes may follow lang (data-base-url, read by nata.js's router)
            $this->assertMatchesRegularExpression('/<html lang="pt-PT"[ >]/', $layout, $layoutName);
            $this->assertMatchesRegularExpression('/<meta name="viewport" content="width=device-width, initial-scale=1">/', $layout, $layoutName);
            $this->assertDoesNotMatchRegularExpression('/maximum-scale|user-scalable/i', $layout, $layoutName);
            $this->assertStringContainsString('href="#content" class="skip-link"', $layout, $layoutName);
            $this->assertStringContainsString('<main id="content"', $layout, $layoutName);
        }

        $layout = (string)file_get_contents(ROOT . 'templates' . DS . 'http' . DS . 'layout.tpl');
        foreach (['<header', '<nav aria-label="Principal"', '<main', '<footer'] as $landmark) {
            $this->assertStringContainsString($landmark, $layout);
        }
        $this->assertStringContainsString('$tenant->coat_of_arms_path', $layout, 'The coat of arms of the tenant must be in the header.');
        $this->assertStringContainsString('{$tenant_css nofilter}', $layout, 'The tenant colours must be applied in the layout.');
    }

/**
 * Every layout that loads nata.js gives it the base URL: without
 * html[data-base-url] its router could not build URLs (the editor's image
 * upload failed with "can't access property 'replace'" before core 2.2.2).
 *
 * @return void
 */
    public function testLayoutsWithScriptsHaveTheBaseUrl(): void {
        $layouts = glob(ROOT . 'templates' . DS . 'http' . DS . '{,*' . DS . '}*layout.tpl', GLOB_BRACE);
        $checked = 0;
        foreach ($layouts as $file) {
            $layout = (string)file_get_contents($file);
            if (!str_contains($layout, '_scripts.tpl')) {
                continue;
            }
            $this->assertMatchesRegularExpression('/<html [^>]*data-base-url="\{Url->base\}"/', $layout, basename(dirname($file)) . '/' . basename($file));
            $checked++;
        }
        $this->assertGreaterThan(0, $checked, 'No layout loads the scripts.');
    }

/**
 * The Ágora tokens do not carry the gov.pt primary/secondary palettes.
 *
 * @return void
 */
    public function testTokensWithoutGovPtPalettes(): void {
        $tokens = (string)file_get_contents(ROOT . 'tokens' . DS . 'agora.css');

        $this->assertDoesNotMatchRegularExpression('/--color-(primary|secondary)|--color-mask-(primary|secondary)/', $tokens);
        $this->assertStringContainsString('MIT — Copyright (c) AMA', $tokens);
        $this->assertStringContainsString('@ama-pt/agora-design-system, versão 4.0.4', $tokens);
    }

/**
 * Files with the given extensions in a directory.
 *
 * @param string $directory Directory.
 * @param array<int, string> $extensions Extensions.
 * @return array<int, string>
 */
    private static function _files(string $directory, array $extensions): array {
        if (!is_dir($directory)) {
            return [];
        }
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (in_array($file->getExtension(), $extensions, true)) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }

/**
 * Path relative to the project root.
 *
 * @param string $file Absolute path.
 * @return string
 */
    private static function _relative(string $file): string {
        return str_replace('\\', '/', substr($file, strlen(ROOT)));
    }

}
