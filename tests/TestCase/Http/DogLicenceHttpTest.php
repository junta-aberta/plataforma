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
use Services\Service\ServiceTemplates;
use TestCase\HttpTestCase;

/**
 * The ready-made «Licença de canídeo» (Decreto-Lei n.º 82/2019, artigo 27.º)
 * through real requests: the junta adds it, cannot publish it before writing
 * the value of every category, writes the fees and one exemption of its own
 * and publishes it; the page shows the fees and the exemptions; a fregues
 * asks for a renewal (the question of the previous licence, not the ones of a
 * dangerous dog) and for the licence of a potentially dangerous dog (its
 * questions required, its documents listed on the review, the exemption
 * chosen from the junta's list).
 */
class DogLicenceHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'licencas.localhost';

/**
 * Password of every test account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Name of the request form.
 *
 * @var string
 */
    private const FORM = 'service_request__main';

/**
 * Category of the dangerous dogs, as in the template.
 *
 * @var string
 */
    private const DANGEROUS = 'Cão perigoso ou potencialmente perigoso';

/**
 * The exemption the junta adds to the ones of the law.
 *
 * @var string
 */
    private const OWN_EXEMPTION = 'Cães adotados no canil intermunicipal no próprio ano';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * A tenant with the services, a junta admin and a fregues.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('licencas', ['domain' => self::HOST, 'email' => 'geral@licencas.example']);
        $this->setFeatures($this->_tenant, ['services' => true]);
        $this->withTenant($this->_tenant, function () {
            $actor = Actor::console(new ConsoleCommand());
            foreach (['admin@licencas.example' => Roles::JUNTA_ADMIN, 'ana@licencas.example' => Roles::FREGUES] as $email => $role) {
                $account = TableRegistry::get('Auth.Users')->save([
                    'email' => $email,
                    'name' => 'Ana Exemplo',
                    'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                    'active' => 1,
                ]);
                Roles::assign((int)$account->id, $role, $actor);
            }
        });
    }

/**
 * The junta configures and publishes the service; a fregues asks for a
 * renewal and for the licence of a potentially dangerous dog.
 *
 * @return void
 */
    public function testJuntaConfiguresAndFreguesRequests(): void {
        $service = $this->_configure();

        $this->get(self::HOST, '/servicos/' . $service->slug);
        $this->assertSame(200, $this->statusCode());
        $page = $this->body();
        $this->assertStringContainsString('artigo 27.º, n.º 6', $page);
        $this->assertStringContainsString('7,50 €', $page);
        $this->assertStringContainsString('15,00 €', $page);
        $this->assertStringContainsString(self::OWN_EXEMPTION, $page);
        $this->assertStringContainsString('Cães-guia', $page);
        $this->assertStringContainsString('Carta de caçador (artigo 27.º, n.º 5) (só se respondeu «Cão de caça»)', $page);

        $this->_login('ana@licencas.example');
        $base = '/servicos/' . $service->slug . '/pedir';

        // A renewal of a companion dog: the previous licence is asked; the
        // insurance typed by mistake is not kept; only the DIAC is listed.
        $this->_contactStep($base);
        $this->_questionsStep($base, [
            'field_pedido' => 'Renovação',
            'field_categoria' => 'Cão de companhia',
            'field_nome_cao' => 'Farrusco',
            'field_transponder' => '900000000000001',
            'field_raca' => 'Cruzado',
            'field_licenca_anterior' => '',
            'field_seguro' => 'Seguradora Exemplo, apólice 1',
            'field_pede_isencao' => 'Não peço isenção',
            'field_isencao' => '',
        ], 'Responda a esta pergunta: respondeu «Renovação».');
        $this->_questionsStep($base, [
            'field_pedido' => 'Renovação',
            'field_categoria' => 'Cão de companhia',
            'field_nome_cao' => 'Farrusco',
            'field_transponder' => '900000000000001',
            'field_raca' => 'Cruzado',
            'field_licenca_anterior' => '31/2025',
            'field_seguro' => 'Seguradora Exemplo, apólice 1',
            'field_pede_isencao' => 'Não peço isenção',
            'field_isencao' => '',
        ]);
        $this->get(self::HOST, $base . '/rever');
        $this->assertStringContainsString('DIAC, o documento de identificação do cão no SIAC', $this->body());
        $this->assertStringNotContainsString('Certificado do registo criminal', $this->body());
        $this->assertStringNotContainsString('Seguradora Exemplo', $this->body());
        $this->postMultipart(self::HOST, $base . '/rever', [self::FORM => ['confirm' => '1']], ['attachments' => [['name' => 'diac.pdf', 'type' => 'application/pdf', 'content' => $this->_pdf()]]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $renewal = $this->_lastRequest($service);
        $this->assertSame('Renovação', $renewal->answer('pedido'));
        $this->assertSame('31/2025', $renewal->answer('licenca_anterior'));
        $this->assertSame('', $renewal->answer('seguro'), 'The question of another case is not kept.');
        $this->assertSame(1, $this->_fileCount($renewal));

        // A potentially dangerous dog: the insurance is required; the
        // exemption is one of the junta's list; its documents are listed.
        $this->_contactStep($base);
        $answers = [
            'field_pedido' => 'Primeira licença',
            'field_categoria' => self::DANGEROUS,
            'field_nome_cao' => 'Trovão',
            'field_transponder' => '900000000000002',
            'field_raca' => 'Rottweiler',
            'field_licenca_anterior' => '',
            'field_seguro' => '',
            'field_pede_isencao' => 'Peço isenção da taxa',
            'field_isencao' => 'Uma isenção inventada',
        ];
        $this->_questionsStep($base, $answers, 'Escolha uma das opções.');
        $this->_questionsStep($base, ['field_isencao' => self::OWN_EXEMPTION] + $answers, 'Responda a esta pergunta: respondeu «' . self::DANGEROUS . '».');
        $this->_questionsStep($base, ['field_seguro' => 'Seguradora Exemplo, apólice 2', 'field_isencao' => self::OWN_EXEMPTION] + $answers);
        $this->get(self::HOST, $base . '/rever');
        $review = $this->body();
        $this->assertStringContainsString('Certificado do registo criminal do detentor', $review);
        $this->assertStringContainsString('Comprovativo do seguro de responsabilidade civil', $review);
        $this->assertStringContainsString('Comprovativo do motivo da isenção', $review);
        $this->assertStringNotContainsString('Carta de caçador', $review);
        $this->assertStringNotContainsString('Número da licença anterior', $review);
        $this->postMultipart(self::HOST, $base . '/rever', [self::FORM => ['confirm' => '1']], ['attachments' => [
            ['name' => 'diac.pdf', 'type' => 'application/pdf', 'content' => $this->_pdf()],
            ['name' => 'registo-criminal.pdf', 'type' => 'application/pdf', 'content' => $this->_pdf()],
            ['name' => 'seguro.pdf', 'type' => 'application/pdf', 'content' => $this->_pdf()],
        ]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $dangerous = $this->_lastRequest($service);
        $this->assertNotSame((int)$renewal->id, (int)$dangerous->id);
        $this->assertSame(self::DANGEROUS, $dangerous->answer('categoria'));
        $this->assertSame('Seguradora Exemplo, apólice 2', $dangerous->answer('seguro'));
        $this->assertSame(self::OWN_EXEMPTION, $dangerous->answer('isencao'));
        $this->assertSame('', $dangerous->answer('licenca_anterior'));
        $this->assertSame(3, $this->_fileCount($dangerous));
    }

/**
 * The template is not offered (not in the list, and adding it is refused),
 * so the test makes the service directly; publishing without the values is refused;
 * with the values and its own exemption, the service is published.
 *
 * @return \Nata\ORM\Entity The published service.
 */
    private function _configure(): Entity {
        $this->_login('admin@licencas.example');
        $this->get(self::HOST, '/gestao/servicos/modelos');
        $this->assertStringNotContainsString('Licença de canídeo', $this->body());
        $this->post(self::HOST, '/gestao/servicos/modelos', ['template' => 'dog_licence']);
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.Services')->find()->where(['Services.template' => 'dog_licence'])->count()));
        $this->withTenant($this->_tenant, fn () => ServiceTemplates::create('dog_licence'));
        $service = $this->_service();
        $this->assertSame(0, (int)$service->published);
        $this->assertFalse($service->feesComplete());
        $this->get(self::HOST, '/gestao/servicos/' . $service->id);
        $this->assertStringContainsString('Falta o valor de pelo menos uma categoria', $this->body());
        $this->assertStringContainsString('Por confirmar: a Lei n.º 12/2022', $this->body());
        $this->assertStringContainsString('Só quando «O que pede» é «Renovação».', $this->body());

        $values = [
            'title' => (string)$service->title,
            'summary' => (string)$service->summary,
            'description' => (string)$service->description,
            'required_documents' => (string)$service->required_documents,
            'attendance' => '',
            'response_days' => (string)$service->response_days,
            'fee' => '',
            'fee_table' => (string)$service->fee_table,
            'exemptions' => (string)$service->exemptions,
            'request_mode' => (string)$service->request_mode,
            'identity_check' => (string)$service->identity_check,
            'witnesses' => '0',
            'witness_fields' => [],
            'witnesses_registered' => [],
            'handled_in' => 'platform',
            'external_system' => '',
            'issues_document' => [],
            'document_title' => '',
            'document_text' => '',
            'restricted' => [],
            'retention_months' => (string)$service->retention_months,
            'published' => '1',
        ];
        $path = '/gestao/servicos/' . $service->id . '/editar';
        $this->get(self::HOST, $path);
        $this->post(self::HOST, $path, ['service__main' => $values]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Escreva o valor de cada categoria antes de publicar o serviço.', $this->body());

        $values['fee_table'] = "Cão de companhia; 5\nCão de caça; 7,5\nCão de guarda; 7.50 €\n" . self::DANGEROUS . '; 15';
        $values['exemptions'] = $service->exemptions . "\n" . self::OWN_EXEMPTION;
        $this->get(self::HOST, $path);
        $this->post(self::HOST, $path, ['service__main' => $values]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->post(self::HOST, '/sair', ['auth__logout' => ['logout' => '1']]);
        $this->_cookies = [];

        $service = $this->_service();
        $this->assertSame(1, (int)$service->published);
        $this->assertSame("Cão de companhia; 5,00\nCão de caça; 7,50\nCão de guarda; 7,50\n" . self::DANGEROUS . '; 15,00', (string)$service->fee_table);
        $this->assertContains(self::OWN_EXEMPTION, $service->exemptionList());

        return $service;
    }

/**
 * The first step (the person's data), sent.
 *
 * @param string $base Path of the request.
 * @return void
 */
    private function _contactStep(string $base): void {
        $this->get(self::HOST, $base . '/dados');
        $this->assertSame(200, $this->statusCode(), $this->body());
        $this->post(self::HOST, $base . '/dados', [self::FORM => ['name' => 'Ana Exemplo', 'phone' => '']]);
        $this->assertSame(303, $this->statusCode(), $this->body());
    }

/**
 * The step of the questions: sent; with $error, refused with that message.
 *
 * @param string $base Path of the request.
 * @param array<string, string> $answers Answers.
 * @param string|null $error Message expected, for a refused step.
 * @return void
 */
    private function _questionsStep(string $base, array $answers, ?string $error = null): void {
        $this->get(self::HOST, $base . '/pedido');
        $this->assertSame(200, $this->statusCode(), $this->body());
        $this->assertStringContainsString('data-shown-when=', $this->body());
        $this->post(self::HOST, $base . '/pedido', [self::FORM => $answers]);
        if ($error === null) {
            $this->assertSame(303, $this->statusCode(), $this->body());

            return;
        }
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString($error, $this->body());
    }

/**
 * The service made from the template.
 *
 * @return \Nata\ORM\Entity
 */
    private function _service(): Entity {
        $service = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.Services')->find()->where(['Services.template' => 'dog_licence'])->first());
        $this->assertNotNull($service);

        return $service;
    }

/**
 * The last request of the service.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @return \Nata\ORM\Entity
 */
    private function _lastRequest(Entity $service): Entity {
        $request = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequests')->find()
            ->where(['ServiceRequests.service_id' => (int)$service->id])
            ->order(['ServiceRequests.id' => 'DESC'])
            ->first());
        $this->assertNotNull($request);

        return $request;
    }

/**
 * Number of documents attached to a request.
 *
 * @param \Nata\ORM\Entity $request Request.
 * @return int
 */
    private function _fileCount(Entity $request): int {
        return $this->withTenant($this->_tenant, fn () => TableRegistry::get('Services.ServiceRequestFiles')->find()->where(['ServiceRequestFiles.service_request_id' => (int)$request->id])->count());
    }

/**
 * A small PDF.
 *
 * @return string
 */
    private function _pdf(): string {
        return "%PDF-1.4\n%" . str_repeat('x', 900) . "\n%%EOF\n";
    }

/**
 * Logs in.
 *
 * @param string $email Account.
 * @return void
 */
    private function _login(string $email): void {
        $this->_cookies = [];
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => $email, 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

}
