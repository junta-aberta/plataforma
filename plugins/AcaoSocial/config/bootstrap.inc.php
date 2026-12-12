<?php
/**
 * AcaoSocial module (the processes of the households the junta supports):
 * bootstrap.
 *
 * The permissions (sensitive data: the role is never enough), the entry in
 * the management menu, what is kept and the privacy policy. Nothing on the
 * management dashboard, which every account sees.
 *
 * @license EUPL-1.2
 */

use AcaoSocial\Service\Households;
use App\Core\Calendar\BusinessDays;
use App\Core\Portability\ExportRestrictions;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use Nata\Core\Configure;

    Configure::write('Permissions.available.acao_social/view', 'Ver os processos da ação social (dados sensíveis)');
    Configure::write('Permissions.available.acao_social/edit', 'Alterar os processos da ação social (dados sensíveis)');

/**
 * The export of the freguesia's data takes the processes only when who asked
 * for it can see them.
 */
    ExportRestrictions::register('acao_social', ['view', 'edit'], ['acao_social_households', 'acao_social_supports', 'acao_social_contacts'], 'Os processos da ação social (agregados, apoios e contactos)');
    Configure::write('Features.adminUrls.acao_social', '/gestao/acao-social');
    Configure::write('Features.adminGroups.acao_social', 'services');

    Configure::write('AcaoSocial', [
        // The closed processes are deleted this many years after closing.
        'keepYears' => 5,
    ]);

    RetentionJobs::register('acao_social.closed', fn (): int => Households::purge((int)Configure::read('AcaoSocial.keepYears'), BusinessDays::today()));
    PrivacyNotices::register('acao_social', 'acao_social', 92, fn (): array => [
        'title' => 'Ação social',
        'data' => 'De quem pede um apoio e do seu agregado familiar: identificação, contactos, rendimento, a situação social e os apoios dados.',
        'purpose' => 'Avaliar e acompanhar os pedidos de apoio social da junta e prestar os apoios.',
        'basis' => 'Exercício de funções de interesse público (a ação social é uma atribuição das freguesias, Lei n.º 75/2013) e, para os dados de saúde, a proteção social (artigos 6.º, n.º 1, alínea e), e 9.º, n.º 2, alínea b), do RGPD). Só os veem as pessoas da junta com permissão para isso.',
        'retention' => sprintf('Enquanto o processo estiver aberto e %d anos depois de encerrado.', (int)Configure::read('AcaoSocial.keepYears')),
    ]);
