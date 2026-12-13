<?php
/**
 * Documents module: bootstrap.
 *
 * The categories, the size limit, the access policy of the files, the paths
 * of the module's entries in the public and management menus and its section
 * of the home page.
 *
 * @license EUPL-1.2
 */

use App\Core\Admin\Attention;
use App\Core\Auth\Roles;
use App\Core\Content\Minutes;
use App\Core\Files\FilePolicy;
use App\Core\Home\HomeSections;
use App\Core\Navigation\PublicMenu;
use App\Core\Search\SearchProviders;
use Documents\Model\Table\Documents;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    PublicMenu::add('freguesia', 'documents', 30, 'Documentos', '/documentos');
    Configure::write('Features.adminUrls.documents', '/gestao/documentos');
    Configure::write('Features.adminGroups.documents', 'content');
    Configure::write('Features.adminShortcuts.documents', ['label' => 'Novo documento', 'url' => '/gestao/documentos/novo']);

    // The drafts, on the home of the management area (can wait).
    Attention::register('documents.drafts', 'documents', 30, function (int $userId): array {
        $query = TableRegistry::get('Documents.Documents')->find()
            ->where(['Documents.published_at IS' => null])
            ->order(['Documents.updated' => 'DESC', 'Documents.id' => 'DESC']);
        $rows = [];
        foreach ((clone $query)->limit(3)->toArray() as $document) {
            $url = '/gestao/documentos/' . $document->id . '/editar';
            $rows[] = Attention::row('later', 'document', 'Documento em rascunho', (string)$document->title, $url, 'Alterado ' . Attention::age($document->updated), null, [['label' => 'Continuar', 'url' => $url, 'sr' => ': «' . $document->title . '»']]);
        }
        $count = $query->count();
        if ($count > 3) {
            $rows[] = Attention::more('later', $count - 3, sprintf('e mais %d %s', $count - 3, $count - 3 === 1 ? 'documento em rascunho' : 'documentos em rascunho'), '/gestao/documentos?estado=rascunhos');
        }

        return $rows;
    });

    Configure::write('Documents', [
        // Stored value => label, the same for every junta. 'edital' is the
        // Portuguese term of the glossary (a publication with legal effect,
        // never a notice).
        'categories' => [
            'edital' => 'Editais',
            'minutes' => 'Atas',
            'accounts' => 'Prestação de contas',
            'budget' => 'Orçamento e plano de atividades',
            'regulations' => 'Regulamentos',
            'other' => 'Outros documentos',
        ],
        'maxFileBytes' => 20 * 1024 * 1024,
    ]);

/**
 * The file of a document is public while the document is published; the
 * management roles also see drafts and scheduled ones.
 */
    FilePolicy::register(Documents::FILE_CATEGORY, function ($file, $request): bool {
        if (TableRegistry::get('Documents.Documents')->find('published')->andWhere(['Documents.file_id' => (int)$file->id])->count() > 0) {
            return true;
        }
        $userId = FilePolicy::userId($request);

        return $userId !== null && array_intersect(Roles::MANAGEMENT, Roles::forUser($userId)) !== [];
    });

    // Home page: the latest four, beside the junta's activity.
    HomeSections::register('documents', 'documents', HomeSections::SLOT_DOCUMENTS, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $table = TableRegistry::get('Documents.Documents');
        $items = $table->find('published')->limit(4)->toArray();
        if ($items === []) {
            return null;
        }

        return ['items' => $items, 'files' => $table->filesOf($items)];
    });

/**
 * The minutes (category 'minutes') are the archive of App\Core\Content\Minutes:
 * with the meetings on, each minutes belongs to its meeting, and the ones
 * still here are handed over to a meeting (the record goes, the file stays).
 */
    Minutes::registerArchive('documents', function (): array {
        $minutes = [];
        foreach (TableRegistry::get('Documents.Documents')->find()->where(['Documents.category' => 'minutes'])->order(['Documents.published_at' => 'DESC', 'Documents.id' => 'DESC'])->toArray() as $document) {
            $minutes[] = ['id' => (int)$document->id, 'title' => (string)$document->title, 'date' => $document->published_at, 'published' => $document->published_at !== null];
        }

        return $minutes;
    }, function (int $id): ?int {
        $table = TableRegistry::get('Documents.Documents');
        $document = $table->find()->where(['Documents.id' => $id, 'Documents.category' => 'minutes'])->first();
        if ($document === null) {
            return null;
        }
        $table->delete($document);

        return (int)$document->file_id;
    });

/**
 * Search: the published documents (title and description); the result is the file.
 */
    SearchProviders::register('documentos', 'Documentos', 'documents', function (array $words, int $limit): array {
        $table = TableRegistry::get('Documents.Documents');
        $items = $table->find('published')
            ->andWhere(SearchProviders::conditions($words, ['Documents.title', 'Documents.description']))
            ->limit($limit)->toArray();
        $files = $table->filesOf($items);
        $results = [];
        foreach ($items as $item) {
            $file = $files[(int)$item->file_id] ?? null;
            $results[] = [
                'title' => (string)$item->title,
                'url' => $file === null ? '/documentos' : '/ficheiros/' . $file->uuid,
                'excerpt' => $item->categoryLabel() . ($item->description ? ': ' . SearchProviders::excerpt($item->description, 160) : ''),
                'date' => $item->published_at,
            ];
        }

        return $results;
    });
