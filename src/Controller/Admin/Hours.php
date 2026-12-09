<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Controller\Admin\Traits\ManagesOpeningHours;
use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Hours\OpeningHours;
use App\Core\Tenancy\TenantContext;
use Nata\ORM\TableRegistry;

/**
 * Opening hours of the junta (/gestao/horario), for its junta admin: the week,
 * a note, the special days and the holidays (ManagesOpeningHours). Shown in
 * the footer of the site and on the contact page.
 */
class Hours extends App {

    use ManagesOpeningHours;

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
 * The page, and the week sent by its form.
 *
 * @return \Nata\Http\Response|null
 */
    public function index() {
        return $this->_hoursWeek(TenantContext::current()->openingHours(), $this->_hoursPage(), function (array $week, ?string $note): void {
            // The tenants table is global: only the row of the current tenant.
            TableRegistry::get('Tenancy.Tenants')->updateAll([
                'opening_hours' => (new OpeningHours(OpeningHours::JUNTA, $week))->weekJson(),
                'opening_hours_note' => $note,
            ], ['id' => TenantContext::id()]);
            AuditLogger::event('tenant.settings_changed', Actor::user($this->getAuthUser()), TenantContext::id(), 'Opening hours changed', [
                'fields' => ['opening_hours', 'opening_hours_note'],
            ]);
        });
    }

/**
 * Saves a special day.
 *
 * @return \Nata\Http\Response|null
 */
    public function specialDay() {
        return $this->_hoursSpecialDay(TenantContext::current()->openingHours(), $this->_hoursPage());
    }

/**
 * Deletes a special day.
 *
 * @param string|null $id Special day.
 * @return \Nata\Http\Response
 */
    public function deleteSpecialDay($id = null) {
        return $this->_hoursDeleteSpecialDay(TenantContext::current()->openingHours(), $this->_hoursPage(), (int)$id);
    }

/**
 * Description of the page (ManagesOpeningHours).
 *
 * @return array
 */
    private function _hoursPage(): array {
        return [
            'title' => 'Horário de atendimento',
            'intro' => 'O horário aparece no rodapé de todas as páginas do site e na página de contacto, com «Aberto agora» ou a hora a que abre. Nos feriados a junta está encerrada, a não ser que acrescente o dia em «Horário alterado e encerramentos».',
            'url' => '/gestao/horario',
            'template' => 'index',
        ];
    }

}
