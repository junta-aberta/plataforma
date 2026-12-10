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
 * Each minutes (ata) in a single place (App\Core\Content\Minutes): without
 * the meetings, minutes are documents of the category "Atas"; with them, the
 * minutes belong to their meetings and the category shows them (the same
 * file); minutes already in the documents pass to a meeting without being
 * lost nor copied, and the search never shows them twice.
 */
class MinutesHttpTest extends HttpTestCase {

/**
 * Host of the test tenant.
 *
 * @var string
 */
    private const HOST = 'atas.localhost';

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
 * Tenant with the documents (the meetings off) and a staff account.
 *
 * @return void
 */
    protected function setUp(): void {
        parent::setUp();
        $this->_tenant = $this->createTenant('atas');
        $this->setFeatures($this->_tenant, ['documents' => true, 'meetings' => false]);
        $this->withTenant($this->_tenant, function () {
            $account = TableRegistry::get('Auth.Users')->save([
                'email' => 'staff@atas.example',
                'name' => 'Funcionária',
                'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            Roles::assign((int)$account->id, Roles::STAFF, Actor::console(new ConsoleCommand()));
        });
    }

/**
 * Without the meetings, minutes are documents, as before.
 *
 * @return void
 */
    public function testMinutesAreDocumentsWithoutMeetings(): void {
        $this->_login();
        $file = $this->_addMinutesDocument('Ata da reunião de março');

        $this->get(self::HOST, '/documentos?categoria=minutes');
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Ata da reunião de março', $this->body());
        $this->assertSame(1, substr_count($this->body(), '/ficheiros/' . $file->uuid));
        $this->assertStringNotContainsString('Reuniões e sessões</a>, cada uma', $this->body());
        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('ata março'));
        $this->assertSame(1, substr_count($this->body(), '/ficheiros/' . $file->uuid));
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('por associar a uma reunião', $this->body());
    }

/**
 * With the meetings, the minutes are added to their meeting and shown in the
 * category "Atas" of the documents (the same file); no new minutes in the
 * documents.
 *
 * @return void
 */
    public function testMinutesBelongToMeetings(): void {
        $this->setFeatures($this->_tenant, ['documents' => true, 'meetings' => true]);
        $this->_login();

        // A new document of the category "Atas" is refused.
        $this->get(self::HOST, '/gestao/documentos/novo');
        $this->postMultipart(self::HOST, '/gestao/documentos/novo', ['document__main' => $this->_documentFields('Ata nova')], ['file' => [$this->_pdf('ata-nova.pdf')]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('A ata acrescenta-se na reunião ou sessão', $this->body());

        // The minutes of a meeting, reached from both places.
        $this->get(self::HOST, '/gestao/reunioes/nova');
        $this->postMultipart(self::HOST, '/gestao/reunioes/nova', ['meeting__main' => $this->_meetingFields('-10 days 18:00')], ['minutes' => [$this->_pdf('ata.pdf')]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $meeting = $this->_meeting();
        $file = $this->_minutesFile((int)$meeting->id);

        $this->_logout();
        $this->get(self::HOST, '/reunioes/' . $meeting->id);
        $this->assertSame(1, substr_count($this->body(), '/ficheiros/' . $file->uuid));
        $this->get(self::HOST, '/documentos?categoria=minutes');
        $this->assertSame(200, $this->statusCode());
        $this->assertSame(1, substr_count($this->body(), '/ficheiros/' . $file->uuid));
        $this->assertStringContainsString('Ata da reunião ordinária da Junta de Freguesia de', $this->body());
        $this->assertStringContainsString('href="/reunioes/' . $meeting->id . '"', $this->body());
        $year = (new DateTimeImmutable('-10 days', new DateTimeZone('Europe/Lisbon')))->format('Y');
        $this->get(self::HOST, '/documentos?categoria=minutes&ano=' . $year);
        $this->assertSame(1, substr_count($this->body(), '/ficheiros/' . $file->uuid), 'The year of the meeting is a filter.');
        $this->get(self::HOST, '/documentos?categoria=edital');
        $this->assertStringNotContainsString('/ficheiros/' . $file->uuid, $this->body());
        $this->get(self::HOST, '/ficheiros/' . $file->uuid);
        $this->assertSame(200, $this->statusCode());
    }

/**
 * Minutes already in the documents when the meetings are turned on: the
 * management is reminded, and each one passes to its meeting (the same
 * file, no copy), never to a meeting that already has minutes.
 *
 * @return void
 */
    public function testExistingMinutesPassToTheirMeeting(): void {
        $this->_login();
        $file = $this->_addMinutesDocument('Ata da reunião de março');
        $path = FileStorage::absolutePath($file);
        $document = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Documents.Documents')->find()->where(['Documents.title' => 'Ata da reunião de março'])->first());

        $this->setFeatures($this->_tenant, ['documents' => true, 'meetings' => true]);
        $this->get(self::HOST, '/gestao');
        $this->assertStringContainsString('1 ata em Documentos por associar a uma reunião', $this->body());
        // Until it is attached, the minutes stay where they are, on the site.
        $this->get(self::HOST, '/documentos?categoria=minutes');
        $this->assertSame(1, substr_count($this->body(), '/ficheiros/' . $file->uuid));

        $this->get(self::HOST, '/gestao/reunioes/nova');
        $this->postMultipart(self::HOST, '/gestao/reunioes/nova', ['meeting__main' => $this->_meetingFields('-100 days 18:00')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $meeting = $this->_meeting();
        $this->get(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar');
        $this->assertStringContainsString('Ata que já está em Documentos', $this->body());
        $this->assertStringContainsString('>Ata da reunião de março, ', $this->body());

        // Not with a new file at the same time.
        $this->postMultipart(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar', ['meeting__main' => $this->_meetingFields('-100 days 18:00', ['existing_minutes' => (string)$document->id])], ['minutes' => [$this->_pdf('outra.pdf')]]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Envie uma ata nova ou escolha a que está em Documentos, não as duas.', $this->body());

        $this->postMultipart(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar', ['meeting__main' => $this->_meetingFields('-100 days 18:00', ['existing_minutes' => (string)$document->id])]);
        $this->assertSame(303, $this->statusCode(), $this->body());

        // The same file, now the meeting's; the document is gone, the file stays.
        $moved = $this->_minutesFile((int)$meeting->id);
        $this->assertSame((int)$file->id, (int)$moved->id);
        $this->assertSame('meetings', (string)$moved->category);
        $this->assertFileExists($path);
        $this->assertNull($this->withTenant($this->_tenant, fn () => TableRegistry::get('Documents.Documents')->find()->where(['Documents.id' => (int)$document->id])->first()));
        $this->get(self::HOST, '/gestao');
        $this->assertStringNotContainsString('por associar a uma reunião', $this->body());
        $this->get(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar');
        $this->assertStringNotContainsString('Ata que já está em Documentos', $this->body());

        // Reached from both places, once each; the search never shows it twice.
        $this->_logout();
        $this->get(self::HOST, '/ficheiros/' . $file->uuid);
        $this->assertSame(200, $this->statusCode());
        $this->get(self::HOST, '/reunioes/' . $meeting->id);
        $this->assertSame(1, substr_count($this->body(), '/ficheiros/' . $file->uuid));
        $this->get(self::HOST, '/documentos?categoria=minutes');
        $this->assertSame(1, substr_count($this->body(), '/ficheiros/' . $file->uuid));
        $this->assertStringNotContainsString('Ata da reunião de março', $this->body(), 'Not as a document any more.');
        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('ata março'));
        $this->assertLessThanOrEqual(1, substr_count($this->body(), '/ficheiros/' . $file->uuid));

        // A meeting that already has minutes refuses another one.
        $this->_login();
        $second = $this->_addMinutesDocumentRow('Ata repetida');
        $this->get(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar', ['meeting__main' => $this->_meetingFields('-100 days 18:00', ['existing_minutes' => (string)$second])]);
        $this->assertSame(200, $this->statusCode());
        $this->assertStringContainsString('Esta reunião já tem ata.', $this->body());
        $this->assertNotNull($this->withTenant($this->_tenant, fn () => TableRegistry::get('Documents.Documents')->find()->where(['Documents.id' => $second])->first()), 'Nothing lost.');
    }

/**
 * The search finds the minutes of a meeting as one result of their own, with
 * the name made from the meeting: by its date, by its orgao and, for minutes
 * that came from the documents, by their title there; never twice.
 *
 * @return void
 */
    public function testSearchFindsMinutesOnce(): void {
        $this->_login();
        $file = $this->_addMinutesDocument('Ata n.º 7 do executivo, aprovada em abril');
        $document = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Documents.Documents')->find()->where(['Documents.file_id' => (int)$file->id])->first());
        $this->setFeatures($this->_tenant, ['documents' => true, 'meetings' => true]);

        // A session of the assembleia with its minutes, and a meeting of the
        // executivo whose minutes come from the documents.
        $this->get(self::HOST, '/gestao/reunioes/nova');
        $this->postMultipart(self::HOST, '/gestao/reunioes/nova', ['meeting__main' => $this->_meetingFields('2026-03-12 21:00', ['orgao' => 'assembleia'])], ['minutes' => [$this->_pdf('ata-assembleia.pdf')]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->postMultipart(self::HOST, '/gestao/reunioes/nova', ['meeting__main' => $this->_meetingFields('2026-03-04 18:00')]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        [$session, $meeting] = $this->withTenant($this->_tenant, fn () => [
            TableRegistry::get('Meetings.Meetings')->find()->where(['Meetings.orgao' => 'assembleia'])->first(),
            TableRegistry::get('Meetings.Meetings')->find()->where(['Meetings.orgao' => 'executivo'])->first(),
        ]);
        $this->get(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar');
        $this->postMultipart(self::HOST, '/gestao/reunioes/' . $meeting->id . '/editar', ['meeting__main' => $this->_meetingFields('2026-03-04 18:00', ['existing_minutes' => (string)$document->id])]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $this->_logout();

        $searches = [
            'ata 12 de março de 2026' => $session,
            'ata assembleia' => $session,
            '12/03/2026' => $session,
            'ata executivo março' => $meeting,
            'Ata n.º 7 do executivo, aprovada em abril' => $meeting,
            'aprovada em abril' => $meeting,
        ];
        foreach ($searches as $text => $expected) {
            $this->get(self::HOST, '/pesquisa?q=' . rawurlencode($text));
            $this->assertSame(200, $this->statusCode());
            preg_match_all('#<a href="([^"]+)" class="text-l-bold">([^<]*)</a>#', $this->body(), $results);
            $this->assertSame(['/reunioes/' . $expected->id], $results[1], 'One result for «' . $text . '».');
            $title = $expected->orgao === 'assembleia' ? 'Ata da sessão ordinária da Assembleia de Freguesia de 12 de março de 2026' : 'Ata da reunião ordinária da Junta de Freguesia de 4 de março de 2026';
            $this->assertSame([$title], array_map('html_entity_decode', $results[2]), $text);
            $this->assertStringNotContainsString('/ficheiros/' . $file->uuid, $this->body(), 'Not also as a document.');
        }
        // A meeting without minutes is found as the meeting.
        $this->get(self::HOST, '/pesquisa?q=' . rawurlencode('salão nobre'));
        preg_match_all('#<a href="([^"]+)" class="text-l-bold">([^<]*)</a>#', $this->body(), $results);
        $this->assertCount(2, $results[1], 'Each meeting once.');
    }

/**
 * Adds minutes as a document in the management area, published.
 *
 * @param string $title Title.
 * @return \Nata\ORM\Entity Its file.
 */
    private function _addMinutesDocument(string $title): Entity {
        $this->get(self::HOST, '/gestao/documentos/novo');
        $this->postMultipart(self::HOST, '/gestao/documentos/novo', ['document__main' => $this->_documentFields($title)], ['file' => [$this->_pdf('ata-marco.pdf')]]);
        $this->assertSame(303, $this->statusCode(), $this->body());
        $document = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Documents.Documents')->find()->where(['Documents.title' => $title])->first());
        $this->assertNotNull($document);

        return $this->_file((int)$document->file_id);
    }

/**
 * Minutes as a document written straight in the table (as one written
 * before the meetings were turned on).
 *
 * @param string $title Title.
 * @return int Id of the document.
 */
    private function _addMinutesDocumentRow(string $title): int {
        return $this->withTenant($this->_tenant, function () use ($title) {
            $source = tempnam(sys_get_temp_dir(), 'ata');
            file_put_contents($source, $this->_pdf('x.pdf')['content']);
            $file = FileStorage::storePrivate($source, 'ata-repetida.pdf', 'documents', 'application/pdf');

            return (int)TableRegistry::get('Documents.Documents')->save(['title' => $title, 'category' => 'minutes', 'file_id' => (int)$file->id, 'published_at' => gmdate('Y-m-d H:i:s', time() - 86400)])->id;
        });
    }

/**
 * Fields of a document of the category "Atas", published yesterday.
 *
 * @param string $title Title.
 * @return array<string, string>
 */
    private function _documentFields(string $title): array {
        return ['title' => $title, 'category' => 'minutes', 'description' => '', 'published_at' => (new DateTimeImmutable('-1 day', new DateTimeZone('Europe/Lisbon')))->format('Y-m-d\TH:i')];
    }

/**
 * Fields of a meeting of the executivo.
 *
 * @param string $when Relative moment (Lisbon time).
 * @param array $overrides Other values.
 * @return array<string, mixed>
 */
    private function _meetingFields(string $when, array $overrides = []): array {
        return $overrides + [
            'orgao' => 'executivo',
            'kind' => 'ordinary',
            'starts_at' => (new DateTimeImmutable($when, new DateTimeZone('Europe/Lisbon')))->format('Y-m-d\TH:i'),
            'place' => 'Salão nobre da junta',
            'public' => ['1'],
            'agenda' => 'Informações',
            'notes' => '',
            'cancel_reason' => '',
            'published' => ['1'],
        ];
    }

/**
 * A small PDF.
 *
 * @param string $name File name.
 * @return array{name: string, type: string, content: string}
 */
    private function _pdf(string $name): array {
        return ['name' => $name, 'type' => 'application/pdf', 'content' => "%PDF-1.4\n%" . str_repeat('x', 900) . "\n%%EOF\n"];
    }

/**
 * The (only) meeting of the test tenant.
 *
 * @return \Nata\ORM\Entity
 */
    private function _meeting(): Entity {
        $meeting = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.Meetings')->find()->first());
        $this->assertNotNull($meeting);

        return $meeting;
    }

/**
 * The file of the minutes of a meeting.
 *
 * @param int $meetingId Meeting.
 * @return \Nata\ORM\Entity
 */
    private function _minutesFile(int $meetingId): Entity {
        $row = $this->withTenant($this->_tenant, fn () => TableRegistry::get('Meetings.MeetingFiles')->find()->where(['MeetingFiles.meeting_id' => $meetingId, 'MeetingFiles.kind' => 'minutes'])->first());
        $this->assertNotNull($row);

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
        $this->post(self::HOST, '/entrar', ['auth__login' => ['email' => 'staff@atas.example', 'password' => self::PASSWORD]]);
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
