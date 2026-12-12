<?php
/**
 * Recruitment module (procedimentos concursais): bootstrap.
 *
 * The limits of the documents, their access policy, the entries in the public
 * and management menus, the open procedures on the home page, the search and
 * the privacy notice of the published lists.
 *
 * @license EUPL-1.2
 */

use App\Core\Auth\Roles;
use App\Core\Files\FilePolicy;
use App\Core\Home\HomeLinks;
use App\Core\Navigation\PublicMenu;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Search\SearchProviders;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use Recruitment\Model\Table\RecruitmentFiles;

    PublicMenu::add('freguesia', 'recruitment', 60, 'Recrutamento', '/recrutamento');
    Configure::write('Features.adminUrls.recruitment', '/gestao/recrutamento');
    Configure::write('Features.adminGroups.recruitment', 'freguesia');

    Configure::write('Recruitment', [
        'maxFileBytes' => 20 * 1024 * 1024,
    ]);

/**
 * The documents of a procedure are public while it is published; the
 * management roles also see the others.
 */
    FilePolicy::register(RecruitmentFiles::FILE_CATEGORY, function ($file, $request): bool {
        $row = TableRegistry::get('Recruitment.RecruitmentFiles')->find()->where(['RecruitmentFiles.file_id' => (int)$file->id])->first();
        if ($row !== null && TableRegistry::get('Recruitment.RecruitmentProcedures')->find('published')->andWhere(['RecruitmentProcedures.id' => (int)$row->procedure_id])->count() > 0) {
            return true;
        }
        $userId = FilePolicy::userId($request);

        return $userId !== null && array_intersect(Roles::MANAGEMENT, Roles::forUser($userId)) !== [];
    });

/**
 * Home page, «Encontre também»: the procedures, while one has applications
 * open or about to open.
 */
    HomeLinks::register('recruitment', 'recruitment', 74, function (): array {
        if (TableRegistry::get('Recruitment.RecruitmentProcedures')->find('open')->count() === 0) {
            return [];
        }

        return [['label' => 'Recrutamento', 'description' => 'A junta tem procedimentos concursais com candidaturas abertas.', 'url' => '/recrutamento']];
    });

/**
 * Search: the published procedures, by the post, the notice and the summary.
 */
    SearchProviders::register('recrutamento', 'Recrutamento', 'recruitment', function (array $words, int $limit): array {
        $results = [];
        $procedures = TableRegistry::get('Recruitment.RecruitmentProcedures')->find('published')
            ->andWhere(SearchProviders::conditions($words, ['RecruitmentProcedures.title', 'RecruitmentProcedures.reference', 'RecruitmentProcedures.bep_code', 'RecruitmentProcedures.summary']))
            ->order(['RecruitmentProcedures.applications_from' => 'DESC', 'RecruitmentProcedures.id' => 'DESC'])
            ->limit($limit)
            ->toArray();
        foreach ($procedures as $procedure) {
            $results[] = [
                'title' => 'Procedimento concursal: ' . $procedure->title,
                'url' => $procedure->url(),
                'excerpt' => SearchProviders::excerpt((string)$procedure->summary),
                'date' => $procedure->applications_from,
            ];
        }

        return $results;
    });

    PrivacyNotices::register('recruitment', 'recruitment', 70, fn (): array => [
        'title' => 'Recrutamento',
        'data' => 'Nas listas e atas dos procedimentos concursais publicadas no site: o nome dos candidatos, a admissão ou exclusão e as classificações.',
        'purpose' => 'Publicitar os procedimentos concursais, como a lei exige ao empregador público.',
        'basis' => 'Obrigação jurídica (artigo 6.º, n.º 1, alínea c), do RGPD).',
        'retention' => 'No site enquanto o procedimento está publicado. As candidaturas não são feitas neste site.',
    ]);
