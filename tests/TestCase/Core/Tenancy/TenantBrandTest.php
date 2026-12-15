<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Core\Tenancy\Model\Entity\Tenant;
use PHPUnit\Framework\TestCase;

/**
 * The concelho under the name of the freguesia in the header and the footer.
 */
class TenantBrandTest extends TestCase {

/**
 * The concelho shows, unless the name already says it or there is none.
 *
 * @return void
 */
    public function testBrandConcelho(): void {
        $this->assertSame('Guimarães', (new Tenant(['name' => 'Freguesia de Urgezes', 'concelho' => 'Guimarães']))->brandConcelho());
        $this->assertNull((new Tenant(['name' => 'Freguesia de Vale Exemplo', 'concelho' => 'Vale Exemplo']))->brandConcelho());
        $this->assertNull((new Tenant(['name' => 'União das Freguesias de Guimarães (Oliveira, São Paio e São Sebastião)', 'concelho' => 'guimarães']))->brandConcelho());
        $this->assertSame('Maia', (new Tenant(['name' => 'Freguesia de Maiamar', 'concelho' => 'Maia']))->brandConcelho());
        $this->assertNull((new Tenant(['name' => 'Freguesia de Urgezes', 'concelho' => '']))->brandConcelho());
    }

}
