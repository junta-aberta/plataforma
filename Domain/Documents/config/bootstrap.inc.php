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

use App\Core\Auth\Roles;
use App\Core\Files\FilePolicy;
use App\Core\Home\HomeSections;
use Domain\Documents\Model\Table\Documents;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.urls.documents', '/documentos');
    Configure::write('Features.adminUrls.documents', '/gestao/documentos');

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

    HomeSections::register('documents', 'documents', 40, dirname(__DIR__) . DS . 'templates' . DS . 'home' . DS . 'section.tpl', function () {
        $table = TableRegistry::get('Documents.Documents');
        $items = $table->find('published')->limit(5)->toArray();
        if ($items === []) {
            return null;
        }

        return ['items' => $items, 'files' => $table->filesOf($items)];
    });
