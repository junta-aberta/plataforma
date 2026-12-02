<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Content;

use App\Core\Content\Sequence;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;

/**
 * The next number of a column, per tenant: one more than the highest, within
 * the conditions. A plain 'MAX(...)' string in a select is a literal for the
 * ORM, so this test fails if the SQL function is ever written that way again.
 */
class SequenceTest extends DatabaseTestCase {

/**
 * One more than the highest number of the tenant, and 1 when there is none.
 *
 * @return void
 */
    public function testNextIsOneMoreThanTheHighest(): void {
        $tenant = $this->createTenant('numeros');
        $other = $this->createTenant('numeros-outra');
        $this->withTenant($other, fn () => $this->_issue(40));

        $this->withTenant($tenant, function () {
            $issues = TableRegistry::get('Issues.Issues');
            $this->assertSame(1, Sequence::next($issues, 'number'));
            $this->_issue(5);
            $this->_issue(2);
            $this->assertSame(6, Sequence::next($issues, 'number'));
            $this->assertSame(1, Sequence::next($issues, 'number', ['Issues.category' => 'lighting']));
        });
    }

/**
 * Saves an issue with a number in the current tenant.
 *
 * @param int $number Number.
 * @return void
 */
    private function _issue(int $number): void {
        TableRegistry::get('Issues.Issues')->save([
            'number' => $number,
            'category' => 'roads',
            'description' => 'Teste.',
            'address' => 'Rua de Teste',
            'reporter_name' => 'Teste',
            'reporter_email' => 'teste@exemplo.test',
            'token_hash' => hash('sha256', random_bytes(16)),
        ]);
    }

}
