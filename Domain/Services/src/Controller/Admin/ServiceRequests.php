<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Services\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Auth\Permissions;
use ForbiddenException;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Services: the online requests in the management area
 * (/gestao/servicos/pedidos). Only confirmed requests; the requests of a
 * service with sensitive data need the 'services/restricted' permission on
 * top of the management role.
 */
class ServiceRequests extends App {

/**
 * List of the confirmed requests the user may see, newest first.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Pedidos de serviços');
        $services = $this->_visibleServices();
        $query = TableRegistry::get('Services.ServiceRequests')->find('confirmed')
            ->andWhere(['ServiceRequests.service_id IN' => array_keys($services) ?: [0]]);
        $this->paginate = ['limit' => 20, 'maxLimit' => 20, 'whitelist' => ['page']];
        $this->set([
            'rows' => $this->paginate($query)->toArray(),
            'pagination' => $this->_pagination('ServiceRequests'),
            'service_titles' => array_map(fn ($service) => (string)$service->title, $services),
        ]);
    }

/**
 * A request: the answers, the witnesses and the documents.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $request = $this->_request((int)$id);
        $this->_title(sprintf('Pedido n.º %d', $request->number));
        $this->set($this->_viewVars($request));
    }

/**
 * Variables of the page of a request.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @return array
 */
    protected function _viewVars(Entity $request): array {
        return [
            'service_request' => $request,
            'service' => TableRegistry::get('Services.Services')->find()->where(['Services.id' => (int)$request->service_id])->first(),
            'attachments' => TableRegistry::get('Services.ServiceRequestFiles')->filesOf((int)$request->id),
            'flash' => $this->_takeFlash(),
        ];
    }

/**
 * Services whose requests the user may see: id => service.
 *
 * @return array<int, \Nata\ORM\Entity>
 */
    private function _visibleServices(): array {
        $mayRestricted = Permissions::has((int)$this->getAuthUser()->id, 'services', 'restricted');
        $services = [];
        foreach (TableRegistry::get('Services.Services')->find()->order(['Services.title' => 'ASC'])->toArray() as $service) {
            if ($mayRestricted || !$service->restricted) {
                $services[(int)$service->id] = $service;
            }
        }

        return $services;
    }

/**
 * A confirmed request the user may see.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing, of another tenant or not confirmed.
 * @throws \ForbiddenException A service with sensitive data, without the permission.
 */
    protected function _request(int $id): Entity {
        $request = TableRegistry::get('Services.ServiceRequests')->find('confirmed')->andWhere(['ServiceRequests.id' => $id])->first();
        if ($request === null) {
            throw new NotFoundException('Pedido não encontrado.');
        }
        if (!isset($this->_visibleServices()[(int)$request->service_id])) {
            throw new ForbiddenException('Este pedido tem dados sensíveis. Peça a permissão ao administrador da junta.');
        }

        return $request;
    }

}
