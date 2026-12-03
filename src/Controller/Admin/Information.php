<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Tenancy\LegalInformation;
use App\Core\Tenancy\TenantContext;
use DateTimeInterface;
use Nata\ORM\TableRegistry;

/**
 * "Informação legal" (/gestao/informacao, junta admin): what the platform needs
 * to write the accessibility statement (/acessibilidade) and the privacy policy
 * (/privacidade) of the tenant, and the link to the complaints book. The texts
 * themselves are generated (App\Controller\Legal); this page edits their data.
 */
class Information extends App {

/**
 * Only the junta admin.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        if ($this->getAuthUser() !== null) {
            $this->_requireJuntaAdmin();
        }

        return $result;
    }

/**
 * The form, and saving it.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        $this->_title('Informação legal');
        $tenant = TenantContext::current();
        $evaluatedOn = $tenant->accessibility_evaluated_on;
        $form = $this->Form->get('Tenant/Information', ['action' => '/gestao/informacao', 'data' => [
            'accessibility_status' => (string)($tenant->accessibility_status ?: 'partial'),
            'accessibility_evaluated_on' => $evaluatedOn instanceof DateTimeInterface ? $evaluatedOn->format('Y-m-d') : (string)$evaluatedOn,
            'accessibility_method' => (string)$tenant->accessibility_method,
            'accessibility_issues' => (string)$tenant->accessibility_issues,
            'privacy_dpo_name' => (string)$tenant->privacy_dpo_name,
            'privacy_dpo_email' => (string)$tenant->privacy_dpo_email,
            'privacy_notes' => (string)$tenant->privacy_notes,
            'complaints_book_url' => (string)$tenant->complaints_book_url,
        ]]);
        $this->set('flash', $this->_takeFlash());
        if (!$form->isValid()) {
            return null;
        }

        $data = (array)$form->data();
        $status = (string)$data['accessibility_status'];
        if (!isset(LegalInformation::ACCESSIBILITY_STATUSES[$status])) {
            $form->fieldError('accessibility_status', 'Escolha o estado de conformidade.');

            return null;
        }
        $complaintsBook = trim((string)$data['complaints_book_url']);
        if ($complaintsBook !== '' && !LegalInformation::isValidComplaintsBookUrl($complaintsBook)) {
            $form->fieldError('complaints_book_url', 'Escreva o endereço completo, começado por https://');

            return null;
        }

        $values = [
            'accessibility_status' => $status,
            'accessibility_evaluated_on' => trim((string)$data['accessibility_evaluated_on']) ?: gmdate('Y-m-d'),
            'accessibility_method' => trim((string)$data['accessibility_method']) ?: null,
            'accessibility_issues' => trim((string)$data['accessibility_issues']) ?: null,
            'privacy_dpo_name' => trim((string)$data['privacy_dpo_name']) ?: null,
            'privacy_dpo_email' => trim((string)$data['privacy_dpo_email']) ?: null,
            'privacy_notes' => trim((string)$data['privacy_notes']) ?: null,
            'complaints_book_url' => $complaintsBook ?: null,
        ];
        // The tenants table is global: only the row of the current tenant.
        TableRegistry::get('Tenancy.Tenants')->updateAll($values, ['id' => TenantContext::id()]);
        AuditLogger::event('tenant.information_changed', Actor::user($this->getAuthUser()), TenantContext::id(), 'Legal information changed', [
            'fields' => array_keys($values),
        ]);
        $this->_putFlash('Informação legal guardada.');

        return $this->_redirectTo('/gestao/informacao');
    }

}
