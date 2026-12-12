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
use App\Core\Files\FileStorage;
use App\Core\Tenancy\Model\Entity\Tenant;
use DateTimeImmutable;
use DateTimeZone;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use TestCase\HttpTestCase;

/**
 * Meetings and sessions through real requests: a session of the assembleia is
 * scheduled with its agenda and convocation, shown on the calendar and on the
 * home page; a past meeting without minutes is reminded in the management
 * area until its minutes are added; documents are replaced and removed with
 * their files; a hidden meeting and its files are not public; each freguesia
 * sees only its own.
 */
class MeetingsHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'reunioes.localhost';

/**
 * Field prefix of the form.
 *
 * @var string
 */
    private const FORM = 'meeting__main';

/**
 * Password of the staff account.
 *
 * @var string
 */
    private const PASSWORD = 'uma frase longa de teste';

/**
 * Name of the session of the test.
 *
 * @var string
 */
    private const SESSION = 'Sessão ordinária da Assembleia de Freguesia';

/**
 * Name of the meeting of the test.
 *
 * @var string
 */
    private const MEETING = 'Reunião ordinária da Junta de Freguesia';

/**
 * Tenant of the test.
 *
 * @var \App\Core\Tenancy\Model\Entity\Tenant
 */
    private Tenant $_tenant;

/**
 * Tenant with the meetings feature and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('reunioes');
        $this->setFeatures($this->_tenant, ['meetings' => true]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@reunioes.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Schedule, publish, remind, complete with the minutes, hide and delete.
 *
 * @return void
 */
    public function testMeetingLife(): void {
        $this->get(self::HOST, '/gestao/reunioes');
        $this->assertSame(302, $this->statusCode(), 'The management needs a session.');
        $this->get(self::HOST, '/reunioes');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Não há reuniões nem sessões marcadas de momento.', $this->body());
        $this->assertStringContainsString('Ainda não há reuniões nem sessões anteriores no site.', $this->body());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-meetings"', $this->body(), 'No section without a meeting.');

        $this->_login();
        $this->get(self::HOST, '/gestao/reunioes/nova');
        $this->assertSame(200, $this->statusCode());

        // A cancelled meeting says why.
        $this->postMultipart(self::HOST, '/gestao/reunioes/nova', [self::FORM => $this->_fields('executivo', '+3 days 18:00', ['cancelled' => ['1']])]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Diga porque foi cancelada ou para quando foi adiada.', $this->body());

        // The next session of the assembleia, with its agenda and convocation.
        $this->postMultipart(self::HOST, '/gestao/reunioes/nova', [self::FORM => $this->_fields('assembleia', '+5 days 21:00', [
            'place' => 'Auditório do centro cívico',
            'agenda' => "1. Orçamento para 2027\n2) Mapa de pessoal\n\nInformações",
        ])], ['convocation' => [$this->_pdf('convocatoria.pdf')]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        // A past meeting of the executivo, without its minutes yet.
        $this->postMultipart(self::HOST, '/gestao/reunioes/nova', [self::FORM => $this->_fields('executivo', '-60 days 18:00')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $session = $this->_meeting('assembleia');
        $meeting = $this->_meeting('executivo');

        $this->get(self::HOST, '/gestao/reunioes');
        $this->assertStringContainsString(self::SESSION, $this->body());
        $this->assertStringContainsString('Falta a ata', $this->body());
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('1 reunião sem ata no site', $this->body());
        $this->assertStringContainsString('href="/gestao/reunioes/' . $meeting->id . '/editar"', $this->body());

        // The public calendar: upcoming and past, by orgao.
        $this->get(self::HOST, '/reunioes');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString(self::SESSION, $this->body());
        $this->assertStringContainsString(self::MEETING, $this->body());
        $this->assertStringContainsString('Data marcada', $this->body());
        $this->assertStringContainsString('Já decorreu', $this->body());
        $this->assertStringContainsString('Convocatória', $this->body());
        $this->get(self::HOST, '/reunioes?orgao=assembleia');
        $this->assertStringContainsString(self::SESSION, $this->body());
        $this->assertStringNotContainsString(self::MEETING, $this->body());
        $this->assertStringContainsString('href="/reunioes?orgao=assembleia" class="news-category-chip" aria-current="page"', $this->body());

        // Its page: when, where, the agenda without the typed numbers.
        $this->get(self::HOST, '/reunioes/' . $session->id);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Auditório do centro cívico', $this->body());
        $this->assertStringContainsString('<li>Orçamento para 2027</li><li>Mapa de pessoal</li><li>Informações</li>', $this->body());
        $this->assertStringContainsString('Aberta ao público', $this->body());
        $this->assertStringContainsString('property="og:title" content="' . self::SESSION . '"', $this->body());
        $this->get(self::HOST, '/reunioes/' . $meeting->id);
        $this->assertStringContainsString('A ata é publicada aqui depois de aprovada', $this->body());

        // The home page shows the next public one beside «O que vem aí»,
        // and not again in its list.
        $this->get(self::HOST, '/');
        $this->assertStringContainsString('<article aria-labelledby="home-meeting" class="home-meeting">', $this->body());
        $this->assertSame(1, substr_count($this->body(), 'href="/reunioes/' . $session->id . '"'), 'Not repeated in «O que vem aí».');
        $this->assertStringContainsString('Na ordem do dia: Orçamento para 2027; Mapa de pessoal; Informações.', $this->body());
        $this->assertStringContainsString('href="/reunioes/' . $session->id . '"', $this->body());

        // The convocation is public while the session is published.
        $convocation = $this->_document((int)$session->id, 'convocation');
        $this->_logout();
        $this->get(self::HOST, '/ficheiros/' . $convocation->uuid);
        $this->assertSame(200, $this->statusCode());

        // The minutes of the past meeting: the reminder goes away; new
        // minutes replace the first ones and their file.
        $this->_login();
        $this->get(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar', [self::FORM => $this->_fields('executivo', '-60 days 18:00')], ['minutes' => [$this->_pdf('ata.pdf')]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $firstMinutes = $this->_document((int)$meeting->id, 'minutes');
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('reunião sem ata no site', $this->body());
        $this->get(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar');
        $this->assertStringContainsString('ata.pdf', $this->body());
        $this->postMultipart(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar', [self::FORM => $this->_fields('executivo', '-60 days 18:00')], [
            'minutes' => [$this->_pdf('ata-corrigida.pdf')],
            'others' => [$this->_pdf('anexo-1.pdf'), $this->_pdf('anexo-2.pdf')],
        ]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertFileDoesNotExist(FileStorage::absolutePath($firstMinutes));
        $this->assertSame('ata-corrigida.pdf', $this->_document((int)$meeting->id, 'minutes')->name);
        $this->get(self::HOST, '/reunioes/' . $meeting->id);
        $this->assertStringContainsString('anexo-2.pdf', $this->body());
        $this->assertStringNotContainsString('A ata é publicada aqui depois de aprovada', $this->body());

        // One document removed (only by POST).
        $attachment = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.MeetingFiles')->find()->where(['MeetingFiles.meeting_id' => (int)$meeting->id, 'MeetingFiles.kind' => 'other'])->first());
        $attachmentFile = $this->_file((int)$attachment->file_id);
        $this->get(self::HOST, '/gestao/reunioes/documentos/' . $attachment->id . '/apagar');
        $this->assertSame(405, $this->statusCode());
        $this->get(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar');
        $this->post(self::HOST, '/gestao/reunioes/documentos/' . $attachment->id . '/apagar');
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->assertFileDoesNotExist(FileStorage::absolutePath($attachmentFile));

        // Hidden: no page, no file, not on the home page.
        $this->get(self::HOST, '/gestao/reunioes/' . $session->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/reunioes/' . $session->id . '/editar', [self::FORM => $this->_fields('assembleia', '+5 days 21:00', ['published' => []])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->_logout();
        $this->get(self::HOST, '/reunioes/' . $session->id);
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/ficheiros/' . $convocation->uuid);
        $this->assertSame(404, $this->statusCode());
        $this->get(self::HOST, '/');
        $this->assertStringNotContainsString('id="home-meetings"', $this->body());

        // Deleting the meeting deletes the files of its documents.
        $minutes = $this->_document((int)$meeting->id, 'minutes');
        $this->_login();
        $this->get(self::HOST, '/gestao/reunioes/' . $meeting->id . '/apagar');
        $this->assertStringContainsString('com a convocatória, a ata e os outros documentos', $this->body());
        $this->post(self::HOST, '/gestao/reunioes/' . $meeting->id . '/apagar');
        $this->assertSame(303, $this->statusCode());
        $this->assertFileDoesNotExist(FileStorage::absolutePath($minutes));
        $this->assertSame(0, $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.MeetingFiles')->find()->where(['MeetingFiles.meeting_id' => (int)$meeting->id])->count()));
    }

/**
 * A freguesia never sees the meetings of another, nor their files.
 *
 * @return void
 */
    public function testOtherFreguesia(): void {
        $other = $this->createTenant('outra');
        $this->setFeatures($other, ['meetings' => true]);
        $this->_login();
        $this->get(self::HOST, '/gestao/reunioes/nova');
        $this->postMultipart(self::HOST, '/gestao/reunioes/nova', [self::FORM => $this->_fields('assembleia', '+5 days 21:00')], ['convocation' => [$this->_pdf('convocatoria.pdf')]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $session = $this->_meeting('assembleia');
        $convocation = $this->_document((int)$session->id, 'convocation');

        $this->get('outra.localhost', '/reunioes');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringNotContainsString(self::SESSION, $this->body());
        $this->get('outra.localhost', '/reunioes/' . $session->id);
        $this->assertSame(404, $this->statusCode());
        $this->get('outra.localhost', '/ficheiros/' . $convocation->uuid);
        $this->assertSame(404, $this->statusCode());

        // Without the feature, nothing.
        $this->setFeatures($other, ['meetings' => false]);
        $this->get('outra.localhost', '/reunioes');
        $this->assertSame(404, $this->statusCode());
    }

/**
 * The fields of the form.
 *
 * @param string $orgao Orgao.
 * @param string $when Relative moment in Lisbon time ("+5 days 21:00").
 * @param array $overrides Other values.
 * @return array<string, mixed>
 */
    private function _fields(string $orgao, string $when, array $overrides = []): array {
        $startsAt = (new DateTimeImmutable($when, new DateTimeZone('Europe/Lisbon')))->format('Y-m-d\TH:i');

        return $overrides + [
            'orgao' => $orgao,
            'kind' => 'ordinary',
            'starts_at' => $startsAt,
            'place' => 'Salão nobre da junta',
            'public' => ['1'],
            'agenda' => 'Informações',
            'notes' => '',
            'cancelled' => [],
            'cancel_reason' => '',
            'published' => ['1'],
        ];
    }

/**
 * A small PDF to send.
 *
 * @param string $name File name.
 * @return array{name: string, type: string, content: string}
 */
    private function _pdf(string $name): array {
        return ['name' => $name, 'type' => 'application/pdf', 'content' => "%PDF-1.4\n%" . str_repeat('x', 900) . "\n%%EOF\n"];
    }

/**
 * The (only) meeting of an orgao in the test tenant.
 *
 * @param string $orgao Orgao.
 * @return \Nata\ORM\Entity
 */
    private function _meeting(string $orgao): Entity {
        $meeting = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.Meetings')->find()->where(['Meetings.orgao' => $orgao])->first());
        $this->assertNotNull($meeting, $orgao);

        return $meeting;
    }

/**
 * The file of a document of a meeting.
 *
 * @param int $meetingId Meeting.
 * @param string $kind Kind of document.
 * @return \Nata\ORM\Entity Row of files.
 */
    private function _document(int $meetingId, string $kind): Entity {
        $row = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.MeetingFiles')->find()->where(['MeetingFiles.meeting_id' => $meetingId, 'MeetingFiles.kind' => $kind])->first());
        $this->assertNotNull($row, $kind);

        return $this->_file((int)$row->file_id);
    }

/**
 * A file of the test tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 */
    private function _file(int $id): Entity {
        $file = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Files.Files')->find()->where(['Files.id' => $id])->first());
        $this->assertNotNull($file);

        return $file;
    }

/**
 * Logs in as the staff account.
 *
 * @return void
 */
    private function _login(): void {
        $this->get(self::HOST, '/entrar');
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@reunioes.example', 'password' => self::PASSWORD]]);
        $this->assertSame(303, $this->statusCode());
    }

/**
 * Logs out (the next requests are anonymous).
 *
 * @return void
 */
    private function _logout(): void {
        $this->_cookies = [];
    }

}
