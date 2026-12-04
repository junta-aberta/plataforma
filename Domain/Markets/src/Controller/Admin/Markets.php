<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Markets\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Content\Slugs;
use App\Core\Inbox\Inbox;
use DateTimeInterface;
use Domain\Markets\Model\Table\MarketApplications;
use Domain\Markets\Model\Table\Markets as MarketsTable;
use Domain\Markets\Service\VendorApplications;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Fairs and markets: management (/gestao/feiras). The markets (ManagesContent)
 * and, on the page of each, its days, its stalls, the confirmed applications
 * and the notice to the accepted vendors.
 */
class Markets extends App {

    use ManagesContent;

/**
 * List of the markets.
 *
 * @return void
 */
    public function index(): void {
        $this->_contentIndex();
    }

/**
 * New market.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a market.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a market without applications (its days and stalls go with it).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        $market = $this->_market((int)$id);
        if (TableRegistry::get('Markets.MarketApplications')->exists(['MarketApplications.market_id' => (int)$market->id])) {
            $this->_putFlash('Esta feira tem candidaturas e não pode ser apagada. Para a tirar do site, edite-a e desmarque «Visível no site».');

            return $this->_redirectTo('/gestao/feiras/' . $market->id);
        }

        return $this->_contentDelete((int)$market->id);
    }

/**
 * A market: its days, its stalls (with the vendor of each) and the confirmed
 * applications.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $market = $this->_market((int)$id);
        $this->_title((string)$market->name);
        $applications = TableRegistry::get('Markets.MarketApplications')->find('confirmed', ['market_id' => (int)$market->id])->toArray();
        $vendors = [];
        $statuses = [];
        foreach ($applications as $application) {
            if ($application->stall_id !== null) {
                $vendors[(int)$application->stall_id] = $application;
            }
            $statuses[(int)$application->id] = Inbox::forSource(MarketApplications::INBOX_TYPE, (int)$application->id);
        }
        $this->set([
            'market' => $market,
            'dates' => TableRegistry::get('Markets.MarketDates')->ofMarket((int)$market->id),
            'stalls' => TableRegistry::get('Markets.MarketStalls')->ofMarket((int)$market->id),
            'vendors' => $vendors,
            'applications' => $applications,
            'inbox_items' => $statuses,
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * New day of a market.
 *
 * @param string|null $marketId Market.
 * @return mixed
 */
    public function addDate($marketId = null) {
        $market = $this->_market((int)$marketId);

        return $this->_editDate($market, TableRegistry::get('Markets.MarketDates')->newEntity([]));
    }

/**
 * Edit a day of a market.
 *
 * @param string|null $id Day.
 * @return mixed
 */
    public function editDate($id = null) {
        $date = $this->_child('MarketDates', (int)$id, 'Data não encontrada.');

        return $this->_editDate($this->_market((int)$date->market_id), $date);
    }

/**
 * Delete a day of a market.
 *
 * @param string|null $id Day.
 * @return mixed
 */
    public function deleteDate($id = null) {
        $date = $this->_child('MarketDates', (int)$id, 'Data não encontrada.');

        return $this->_deleteChild('MarketDates', $date, 'Apagar data', 'Vai apagar esta data da feira. Deixa de aparecer no site.', 'Data apagada.');
    }

/**
 * Add stalls to a market: one per line, "code; description". The codes that
 * already exist are left as they are.
 *
 * @param string|null $marketId Market.
 * @return mixed
 */
    public function addStalls($marketId = null) {
        $market = $this->_market((int)$marketId);
        $this->_title('Acrescentar bancas: ' . $market->name);
        $this->set(['heading' => 'Acrescentar bancas', 'market' => $market, 'form_name' => 'Markets.MarketStall/Main', 'fields' => ['stalls'], 'button' => 'Acrescentar']);
        $this->viewBuilder()->template('child');
        $form = $this->Form->get('Markets.MarketStall/Main');
        if (!$form->isValid()) {
            return null;
        }
        $table = TableRegistry::get('Markets.MarketStalls');
        $existing = array_map('mb_strtolower', $table->codes((int)$market->id));
        $added = 0;
        $errors = [];
        foreach (preg_split('/\R/', (string)(((array)$form->data())['stalls'] ?? '')) ?: [] as $number => $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = array_map('trim', explode(';', $line, 2));
            $code = $parts[0];
            $description = $parts[1] ?? '';
            if ($code === '' || mb_strlen($code) > 20 || mb_strlen($description) > 255) {
                $errors[] = sprintf('linha %d', $number + 1);
                continue;
            }
            if (in_array(mb_strtolower($code), $existing, true)) {
                continue;
            }
            $table->save(['market_id' => (int)$market->id, 'code' => $code, 'description' => $description === '' ? null : $description]);
            $existing[] = mb_strtolower($code);
            $added++;
        }
        if ($errors !== [] && $added === 0) {
            $form->fieldError('stalls', sprintf('Não foi possível ler: %s. Cada linha tem um código de até 20 caracteres e, depois de um ponto e vírgula, a descrição.', implode(', ', $errors)));

            return null;
        }
        $message = $added === 1 ? '1 banca acrescentada.' : sprintf('%d bancas acrescentadas.', $added);
        if ($errors !== []) {
            $message .= sprintf(' Ficaram de fora (%s): o código tem até 20 caracteres.', implode(', ', $errors));
        }
        $this->_putFlash($message);

        return $this->_redirectTo('/gestao/feiras/' . $market->id);
    }

/**
 * Delete a stall nobody has.
 *
 * @param string|null $id Stall.
 * @return mixed
 */
    public function deleteStall($id = null) {
        $stall = $this->_child('MarketStalls', (int)$id, 'Banca não encontrada.');
        if (TableRegistry::get('Markets.MarketApplications')->exists(['MarketApplications.stall_id' => (int)$stall->id])) {
            $this->_putFlash(sprintf('A banca %s está atribuída a uma candidatura. Tire-a da candidatura antes de a apagar.', $stall->code));

            return $this->_redirectTo('/gestao/feiras/' . $stall->market_id);
        }

        return $this->_deleteChild('MarketStalls', $stall, 'Apagar banca', sprintf('Vai apagar a banca %s.', $stall->code), 'Banca apagada.');
    }

/**
 * Email a notice to the vendors with a stall in the market.
 *
 * @param string|null $marketId Market.
 * @return mixed
 */
    public function notice($marketId = null) {
        $market = $this->_market((int)$marketId);
        $this->_title('Aviso aos feirantes: ' . $market->name);
        $this->set(['heading' => 'Aviso aos feirantes', 'market' => $market, 'form_name' => 'Markets.MarketNotice/Main', 'fields' => ['subject', 'message'], 'button' => 'Enviar', 'intro' => 'O aviso segue por email para os feirantes com banca atribuída nesta feira. Por exemplo: a feira muda de local, é cancelada por causa do tempo ou há regras novas.']);
        $this->viewBuilder()->template('child');
        $form = $this->Form->get('Markets.MarketNotice/Main');
        if (!$form->isValid()) {
            return null;
        }
        $sent = (new VendorApplications())->noticeToVendors($market, trim((string)(((array)$form->data())['subject'] ?? '')), (string)(((array)$form->data())['message'] ?? ''));
        $this->_putFlash($sent === 0 ? 'Nenhum feirante tem banca atribuída nesta feira: o aviso não foi enviado.' : ($sent === 1 ? 'Aviso enviado a 1 feirante.' : sprintf('Aviso enviado a %d feirantes.', $sent)));

        return $this->_redirectTo('/gestao/feiras/' . $market->id);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'Markets.Markets',
            'form' => 'Markets.Market/Main',
            'url' => '/gestao/feiras',
            'order' => ['Markets.name' => 'ASC'],
            'titles' => [
                'index' => 'Feiras e mercados',
                'add' => 'Nova feira',
                'edit' => 'Editar feira',
                'delete' => 'Apagar feira',
            ],
            'messages' => [
                'saved' => 'Feira guardada.',
                'deleted' => 'Feira apagada.',
                'notFound' => 'Feira não encontrada.',
            ],
            'defaults' => ['published' => 1],
        ];
    }

/**
 * Slug of a new market (not one of the reserved paths), empty values as
 * null, the checkboxes as 0/1.
 *
 * @param \Nata\ORM\Entity $entity Market.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        if ($entity->isNew() || (string)$entity->get('slug') === '') {
            $slug = Slugs::unique($table, (string)$entity->get('name'), $entity->isNew() ? null : (int)$entity->id);
            if (in_array($slug, MarketsTable::RESERVED_SLUGS, true)) {
                $slug = Slugs::unique($table, $entity->get('name') . ' feira', $entity->isNew() ? null : (int)$entity->id);
            }
            $entity->set('slug', $slug);
        }
        foreach (['description', 'place', 'schedule', 'fee'] as $field) {
            $value = trim((string)$entity->get($field));
            $entity->set($field, $value === '' ? null : $value);
        }
        $until = $entity->get('applications_until');
        if (!$until instanceof DateTimeInterface) {
            $until = trim((string)$until);
            $entity->set('applications_until', $until === '' ? null : substr($until, 0, 10));
        }
        foreach (['applications_open', 'published'] as $field) {
            $value = $entity->get($field);
            $entity->set($field, (int)(is_array($value) ? in_array('1', array_map('strval', $value), true) : (string)$value === '1'));
        }
    }

/**
 * After saving, the page of the market.
 *
 * @param \Nata\ORM\Entity $entity Market.
 * @return string
 */
    protected function _afterContentSaveUrl(Entity $entity): string {
        return '/gestao/feiras/' . $entity->id;
    }

/**
 * Form of a day of a market.
 *
 * @param \Nata\ORM\Entity $market Market.
 * @param \Nata\ORM\Entity $date Day (new or loaded).
 * @return \Nata\Http\Response|null
 */
    private function _editDate(Entity $market, Entity $date) {
        $heading = $date->isNew() ? 'Nova data' : 'Editar data';
        $this->_title($heading . ': ' . $market->name);
        $this->set(['heading' => $heading, 'market' => $market, 'form_name' => 'Markets.MarketDate/Main', 'fields' => ['starts_at', 'ends_at', 'notes'], 'button' => 'Guardar']);
        $this->viewBuilder()->template('child');
        $form = $this->Form->get('Markets.MarketDate/Main', ['data' => $date]);
        if (!$form->isValid()) {
            return null;
        }
        $error = $this->_endBeforeStartError($date->get('starts_at'), $date->get('ends_at'));
        if ($error !== null) {
            $form->fieldError('ends_at', $error);

            return null;
        }
        $notes = trim((string)$date->get('notes'));
        $date->set(['market_id' => (int)$market->id, 'notes' => $notes === '' ? null : $notes]);
        if ((string)$date->get('ends_at') === '') {
            $date->set('ends_at', null);
        }
        TableRegistry::get('Markets.MarketDates')->save($date);
        $this->_putFlash('Data guardada.');

        return $this->_redirectTo('/gestao/feiras/' . $market->id);
    }

/**
 * Confirmation and deletion of a day or a stall.
 *
 * @param string $table Table of the module.
 * @param \Nata\ORM\Entity $child Row (with market_id).
 * @param string $title Title of the page.
 * @param string $message What happens.
 * @param string $done Message after deleting.
 * @return \Nata\Http\Response|null
 */
    private function _deleteChild(string $table, Entity $child, string $title, string $message, string $done) {
        $marketUrl = '/gestao/feiras/' . $child->market_id;
        if (!$this->request->is('post')) {
            $this->_title($title);
            $this->set(['title_text' => $title, 'message' => $message, 'content_url' => $marketUrl]);
            $this->viewBuilder()->template('delete_child');

            return null;
        }
        TableRegistry::get('Markets.' . $table)->delete($child);
        $this->_putFlash($done);

        return $this->_redirectTo($marketUrl);
    }

/**
 * A market of the tenant.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _market(int $id): Entity {
        $market = TableRegistry::get('Markets.Markets')->find()->where(['Markets.id' => $id])->first();
        if ($market === null) {
            throw new NotFoundException('Feira não encontrada.');
        }

        return $market;
    }

/**
 * A day or a stall of the tenant.
 *
 * @param string $table Table of the module.
 * @param int $id Id.
 * @param string $notFound Message when missing.
 * @return \Nata\ORM\Entity
 * @throws \NotFoundException Missing or of another tenant.
 */
    private function _child(string $table, int $id, string $notFound): Entity {
        $row = TableRegistry::get('Markets.' . $table)->find()->where([$table . '.id' => $id])->first();
        if ($row === null) {
            throw new NotFoundException($notFound);
        }

        return $row;
    }

}
