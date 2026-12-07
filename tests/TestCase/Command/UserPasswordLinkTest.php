<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Command;

use App\Command\UserPasswordLink;
use App\Core\Auth\PasswordSetup;
use Nata\Console\Arguments;
use Nata\Console\Io;
use Nata\Console\Output;
use Nata\ORM\TableRegistry;
use TestCase\DatabaseTestCase;

/**
 * user_password_link prints a working link for an active account of the
 * tenant, and refuses unknown and inactive accounts.
 */
class UserPasswordLinkTest extends DatabaseTestCase {

/**
 * The printed link sets the password of the account.
 *
 * @return void
 */
    public function testPrintsAWorkingLink(): void {
        $tenant = $this->createTenant('links');
        $userId = $this->withTenant($tenant, fn () => (int)TableRegistry::get('Auth.Users')->save(['email' => 'presidente@links.test', 'name' => 'Presidente', 'active' => 1])->id);

        [$code, $output] = $this->_run(['tenant' => 'links', 'email' => ' Presidente@Links.test ']);

        $this->assertSame(0, $code);
        $this->assertSame(1, preg_match('#https://links\.localhost/definir-palavra-passe/([A-Za-z0-9_-]+)#', $output, $match), $output);
        $this->withTenant($tenant, function () use ($match, $userId) {
            $this->assertSame($userId, (int)PasswordSetup::userForToken($match[1])->id);
            $this->assertSame(1, TableRegistry::get('Audit.AuditLog')->find()->where(['AuditLog.action' => 'auth.password_link_created'])->count());
        });
    }

/**
 * Unknown and inactive accounts and unknown tenants get no link.
 *
 * @return void
 */
    public function testRefusesUnknownAndInactiveAccounts(): void {
        $tenant = $this->createTenant('links');
        $this->withTenant($tenant, fn () => TableRegistry::get('Auth.Users')->save(['email' => 'inativa@links.test', 'name' => 'Inativa', 'active' => 0]));

        foreach ([['links', 'ninguem@links.test'], ['links', 'inativa@links.test'], ['outra', 'inativa@links.test']] as [$slug, $email]) {
            [$code, $output] = $this->_run(['tenant' => $slug, 'email' => $email]);
            $this->assertSame(1, $code, $email);
            $this->assertStringNotContainsString('definir-palavra-passe', $output);
        }
        $this->assertSame(0, $this->withTenant($tenant, fn () => TableRegistry::get('Auth.AccountTokens')->find()->count()));
    }

/**
 * Runs the command.
 *
 * @param array<string, string> $options Options.
 * @return array{0: int|null, 1: string} Exit code and standard output.
 */
    private function _run(array $options): array {
        $file = tempnam(sys_get_temp_dir(), 'out');
        $code = (new UserPasswordLink())->execute(new Arguments([], $options, []), new Io(new Output($file), new Output('php://memory')));
        $output = (string)file_get_contents($file);
        unlink($file);

        return [$code, $output];
    }

}
