<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

use App\Command\App as ConsoleCommand;
use App\Core\Auth\Actor;
use App\Core\Auth\Roles;
use App\Core\Tenancy\Model\Entity\Tenant;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * The inventory through real requests: an asset with its number, a
 * maintenance record whose next date is overdue (shown on the list), the QR
 * label, the CSV export, and the write-off (with its date) that takes it out
 * of the list of the assets in inventory.
 */
class InventoryHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'inventario.localhost';

/**
 * Password of the staff account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the inventory feature and a logged-in staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('inventario');
        $this->setFeatures($this->_tenant, ['inventory' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@inventario.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@inventario.example', 'password' => self::PASSWORD]]);
    }

/**
 * Asset, history, due list, label, export, write-off.
 *
 * @return void
 */
    public function testInventory(): void {
        $this->get(self::HOST, '/gestao/inventario');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ainda não há bens', $this->body());

        $this->get(self::HOST, '/gestao/inventario/novo');
        $this->postMultipart(self::HOST, '/gestao/inventario/novo', ['inventory_item__main' => $this->_asset()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $item = $this->_item();
        $this->assertSame(1, (int)$item->number);
        $this->assertSame('1250.50', (string)$item->acquisition_value);

        $this->get(self::HOST, '/gestao/inventario/' . $item->id . '/registos/novo');
        $this->post(self::HOST, '/gestao/inventario/' . $item->id . '/registos/novo', ['inventory_event__main' => [
            'kind' => 'inspection',
            'happened_on' => gmdate('Y-m-d', time() - 400 * 86400),
            'description' => 'Inspeção anual do equipamento.',
            'done_by' => 'Empresa Fictícia',
            'next_due_on' => gmdate('Y-m-d', time() - 35 * 86400),
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/inventario/' . $item->id);
        $this->assertStringContainsString('Inspeção anual do equipamento.', $this->body());
        $this->get(self::HOST, '/gestao/inventario');
        $this->assertStringContainsString('em atraso desde', $this->body());

        $this->get(self::HOST, '/gestao/inventario/' . $item->id . '/etiqueta');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('src="data:image/svg+xml;base64,', $this->body());
        $this->assertStringContainsString('N.º 0001', $this->body());

        $this->get(self::HOST, '/gestao/inventario/exportar');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('text/csv', (string)$this->header('Content-Type'));
        $this->assertStringContainsString('N.º;"Código anterior";Designação', $this->body());
        $this->assertStringContainsString('"Escorrega do parque";"Parques infantis"', $this->body());
        $this->assertStringContainsString('1250,50', $this->body());

        // A write-off needs its date; then the asset leaves the list.
        $this->get(self::HOST, '/gestao/inventario/' . $item->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/inventario/' . $item->id . '/editar', ['inventory_item__main' => ['status' => 'written_off'] + $this->_asset()]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Indique a data do abate.', $this->body());
        $this->postMultipart(self::HOST, '/gestao/inventario/' . $item->id . '/editar', ['inventory_item__main' => ['status' => 'written_off', 'written_off_on' => gmdate('Y-m-d'), 'write_off_reason' => 'Partido'] + $this->_asset()]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->get(self::HOST, '/gestao/inventario');
        $this->assertStringNotContainsString('Escorrega do parque', $this->body());
        $this->assertStringNotContainsString('em atraso desde', $this->body());
        $this->get(self::HOST, '/gestao/inventario?estado=abatidos');
        $this->assertStringContainsString('Escorrega do parque', $this->body());
    }

/**
 * Fields of the asset of the test.
 *
 * @return array
 */
    private function _asset(): array {
        return [
            'name' => 'Escorrega do parque',
            'category' => 'playground',
            'status' => 'in_use',
            'location' => 'Parque da Quinta do Rio',
            'responsible' => 'Encarregado dos espaços verdes',
            'description' => '',
            'brand_model' => '',
            'serial_number' => '',
            'acquired_on' => '2019-05-10',
            'supplier' => 'Fornecedor Fictício',
            'acquisition_value' => '1250,50',
            'legacy_code' => '',
            'written_off_on' => '',
            'write_off_reason' => '',
            'notes' => '',
            'image_alt' => '',
        ];
    }

/**
 * The last asset of the tenant.
 *
 * @return \Nata\ORM\Entity
 */
    private function _item(): Entity {
        $item = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Inventory.InventoryItems')->find()->order(['InventoryItems.id' => 'DESC'])->first());
        $this->assertNotNull($item);

        return $item;
    }

}
