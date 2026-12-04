<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Giveaways\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Calendar\BusinessDays;
use App\Core\Mail\TenantMail;
use MethodNotAllowedException;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * "Dar e receber": management (/gestao/dar-e-receber). The junta sees every
 * offer and hides the ones that break the rules (the giver is told why), or
 * shows them again. Any management role.
 */
class Giveaways extends App {

/**
 * The offers, newest first; ?estado=escondidos for the hidden ones.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Dar e receber');
        $hidden = (string)$this->request->query('estado') === 'escondidos';
        $query = TableRegistry::get('Giveaways.GiveawayItems')->find()
            ->where([$hidden ? 'GiveawayItems.hidden_at IS NOT' : 'GiveawayItems.hidden_at IS' => null])
            ->order(['GiveawayItems.created' => 'DESC', 'GiveawayItems.id' => 'DESC']);
        $this->paginate = ['limit' => 25, 'maxLimit' => 25, 'whitelist' => ['page']];
        $items = $this->paginate($query)->toArray();
        $pagination = $this->_pagination('GiveawayItems');
        $pagination['query'] = $hidden ? 'estado=escondidos' : '';
        $givers = [];
        $ids = array_unique(array_map(fn ($item) => (int)$item->user_id, $items));
        if ($ids !== []) {
            foreach (TableRegistry::get('Auth.Users')->find()->where(['Users.id IN' => $ids])->toArray() as $user) {
                $givers[(int)$user->id] = $user;
            }
        }
        $this->set([
            'items' => $items,
            'givers' => $givers,
            'hidden' => $hidden,
            'today' => BusinessDays::today(),
            'pagination' => $pagination,
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Hides an offer (POST, with the reason, emailed to the giver) or shows it
 * again (POST with show=1).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \MethodNotAllowedException Not a POST.
 * @throws \NotFoundException Missing.
 */
    public function moderate($id = null) {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Pedido inválido.');
        }
        $table = TableRegistry::get('Giveaways.GiveawayItems');
        $item = $table->find()->where(['GiveawayItems.id' => (int)$id])->first();
        if ($item === null) {
            throw new NotFoundException('Anúncio não encontrado.');
        }
        if ((string)$this->request->data('show') === '1') {
            $table->updateAll(['hidden_at' => null, 'hidden_reason' => null], ['id' => (int)$item->id]);
            $this->_putFlash(sprintf('«%s» voltou ao site.', $item->title));

            return $this->_redirectTo('/gestao/dar-e-receber?estado=escondidos');
        }
        $reason = mb_substr(trim((string)$this->request->data('reason')), 0, 255);
        if ($reason === '') {
            $this->_putFlash('Escreva o motivo: segue por email para quem pôs o anúncio.');

            return $this->_redirectTo('/gestao/dar-e-receber');
        }
        $table->updateAll(['hidden_at' => gmdate('Y-m-d H:i:s'), 'hidden_reason' => $reason], ['id' => (int)$item->id]);
        $giver = TableRegistry::get('Auth.Users')->find()->where(['Users.id' => (int)$item->user_id])->first();
        if ($giver !== null) {
            TenantMail::send((string)$giver->email, sprintf('O seu anúncio «%s» foi retirado', $item->title), [
                sprintf('Olá %s,', $giver->name),
                sprintf('A junta retirou do site o seu anúncio «%s». Motivo: %s', $item->title, $reason),
                'Se tiver dúvidas, responda a este email.',
            ]);
        }
        $this->_putFlash(sprintf('«%s» foi retirado do site e quem o pôs recebeu um email.', $item->title));

        return $this->_redirectTo('/gestao/dar-e-receber');
    }

}
