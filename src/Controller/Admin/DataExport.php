<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Admin;

use App\Core\Portability\DataExports;
use App\Core\Portability\ExportRestrictions;
use App\Core\Portability\TenantExport;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * «Exportar dados» (/gestao/exportar, only the junta admin): all the data of
 * the freguesia in one ZIP (App\Core\Portability). The page asks for one,
 * shows the last ones with their state and offers the download while it is
 * kept (Exports.keepDays).
 */
class DataExport extends App {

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
 * The page and «Preparar a exportação» (POST).
 *
 * @return mixed
 */
    public function index() {
        $this->_title('Exportar dados');
        $form = $this->Form->get('Tenant/DataExport', ['action' => '/gestao/exportar']);
        $exports = TableRegistry::get('Portability.DataExports')->find()->order(['DataExports.id' => 'DESC'])->limit(10)->toArray();
        $names = [];
        foreach (TableRegistry::get('Auth.Users')->find()->where(['Users.id IN' => array_map(fn ($export) => (int)$export->requested_by, $exports) ?: [0]])->toArray() as $user) {
            $names[(int)$user->id] = (string)$user->name;
        }
        $this->set([
            'flash' => $this->_takeFlash(),
            'exports' => $exports,
            'requested_by' => $names,
            'labels' => DataExports::LABELS,
            'keep_days' => (int)Configure::read('Exports.keepDays'),
            'excluded_tables' => TenantExport::EXCLUDED_TABLES,
            'excluded_columns' => TenantExport::EXCLUDED_COLUMNS,
            'restricted_labels' => ExportRestrictions::missingLabels((int)$this->getAuthUser()->id),
        ]);
        if (!$form->isValid()) {
            return null;
        }
        DataExports::request($this->getAuthUser(), $this->request->clientIp());
        $this->_putFlash('A exportação está a ser preparada. Fica pronta em poucos minutos (numa junta com muitos ficheiros, pode demorar mais) e recebe um email quando puder descarregá-la.');

        return $this->_redirectTo('/gestao/exportar');
    }

/**
 * Downloads a ready export.
 *
 * @param string $id Export.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Unknown, not ready or deleted.
 */
    public function download(string $id) {
        $export = TableRegistry::get('Portability.DataExports')->find()->where(['DataExports.id' => (int)$id])->first();
        $path = $export === null ? null : DataExports::path($export);
        if ($path === null) {
            throw new NotFoundException('Esta exportação já não está disponível.');
        }
        DataExports::recordDownload($export, $this->getAuthUser(), $this->request->clientIp());
        set_time_limit(0);
        $this->autoRender = false;
        $this->response->header(['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        $this->response->type('application/zip');
        $this->response->file($path, [
            'name' => 'junta-aberta-' . TenantContext::current()->slug . '-' . substr((string)$export->file_name, 11, 8) . '.zip',
            'download' => true,
        ]);

        return $this->response;
    }

}
