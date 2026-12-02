<?php
/**
 * Atestados module: bootstrap.
 *
 * The types of atestados, the limits of the requests, the access policies of
 * the PDFs and of the documents, and the paths of the module's entries in the
 * public and management menus.
 *
 * @license EUPL-1.2
 */

use App\Core\Auth\Permissions;
use App\Core\Files\FilePolicy;
use Domain\Atestados\Model\Table\AtestadoAttachments;
use Domain\Atestados\Model\Table\AtestadoRequests;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

    Configure::write('Features.urls.atestados', '/atestados');
    Configure::write('Features.adminUrls.atestados', '/gestao/atestados');
    Configure::write('Permissions.available.atestados/manage', 'Tratar atestados (vê o NIF, o agregado familiar e os rendimentos)');

    Configure::write('Atestados', [
        // Stored value => definition. The same for every junta; the text of each
        // type is in templates/pdf/atestado.tpl. detailsRequired: message when
        // the "details" field is missing (null: optional).
        'types' => [
            'residence' => [
                'label' => 'Atestado de residência',
                'summary' => 'Confirma que vive na freguesia, na morada indicada.',
                'detailsRequired' => null,
            ],
            'household' => [
                'label' => 'Atestado de composição do agregado familiar',
                'summary' => 'Confirma quem vive consigo na mesma casa.',
                'detailsRequired' => 'Indique as pessoas do agregado familiar, uma por linha.',
            ],
            'economic_status' => [
                'label' => 'Atestado de situação económica',
                'summary' => 'Confirma a situação económica que declara, por exemplo para apoios sociais ou isenções.',
                'detailsRequired' => 'Indique os rendimentos mensais do agregado e a sua origem.',
            ],
        ],
        'maxAttachments' => 3,
        'maxAttachmentBytes' => 10 * 1024 * 1024,
        // Requests per account.
        'limitPerUser' => ['count' => 5, 'seconds' => 86400],
    ]);

/**
 * Who may download the files of the atestados: the fregues of the request and
 * whoever has the module's permission (a management role is not enough).
 */
    $atestadoFilePolicy = function (string $column) {
        return function ($file, $request) use ($column): bool {
            $userId = FilePolicy::userId($request);
            if ($userId === null) {
                return false;
            }
            if (Permissions::has($userId, 'atestados', 'manage')) {
                return true;
            }
            if ($column === 'file_id') {
                return TableRegistry::get('Atestados.AtestadoRequests')->exists([
                    'AtestadoRequests.file_id' => (int)$file->id,
                    'AtestadoRequests.user_id' => $userId,
                ]);
            }
            $attachment = TableRegistry::get('Atestados.AtestadoAttachments')->find()->where(['AtestadoAttachments.file_id' => (int)$file->id])->first();

            return $attachment !== null && TableRegistry::get('Atestados.AtestadoRequests')->exists([
                'AtestadoRequests.id' => (int)$attachment->atestado_request_id,
                'AtestadoRequests.user_id' => $userId,
            ]);
        };
    };
    FilePolicy::register(AtestadoRequests::FILE_CATEGORY, $atestadoFilePolicy('file_id'));
    FilePolicy::register(AtestadoAttachments::FILE_CATEGORY, $atestadoFilePolicy('attachment'));
    unset($atestadoFilePolicy);
