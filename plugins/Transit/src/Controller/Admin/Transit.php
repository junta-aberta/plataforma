<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Transit\Controller\Admin;

use App\Controller\Admin\App;
use App\Core\Search\SearchProviders;
use MethodNotAllowedException;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;
use Transit\Service\TransitImport;

/**
 * Next buses: management (/gestao/autocarros). The junta chooses the network
 * (one of those offered, imported at once) and, among its stops, the ones
 * whose departures the site shows: found by name, code or line, each with its
 * lines and a link to the map, as several stops have the same name. The state
 * of the import (when, until when the schedule is valid, the last error) and
 * "Atualizar agora".
 */
class Transit extends App {

/**
 * The page: the network, the chosen stops, the search.
 *
 * @return mixed
 */
    public function index() {
        $this->_title('Próximos autocarros');
        $settings = TransitImport::settings();
        $form = $this->Form->get('Transit.TransitSettings/Main', ['data' => ['network' => $settings['network']]]);
        $stops = TableRegistry::get('Transit.TransitStops');
        $search = trim((string)$this->request->query('procurar'));
        $words = array_values(array_filter(preg_split('/\s+/u', $search) ?: [], fn (string $word): bool => mb_strlen($word) >= 2));
        $found = $words === [] ? [] : $stops->find()
            ->andWhere(['TransitStops.selected' => 0])
            ->andWhere(SearchProviders::conditions($words, ['TransitStops.name', 'TransitStops.stop_code', 'TransitStops.routes']))
            ->order(['TransitStops.name' => 'ASC', 'TransitStops.stop_code' => 'ASC'])
            ->limit(30)
            ->toArray();
        $chosen = $stops->find('selected')->toArray();
        $this->set([
            'flash' => $this->_takeFlash(),
            'settings' => $settings,
            'network' => TransitImport::network(),
            'chosen' => $chosen,
            'chosen_count' => count($chosen),
            'stop_count' => $settings['network'] === '' ? 0 : $stops->find()->count(),
            'search' => $search,
            'found' => $found,
            'max_stops' => (int)Configure::read('Transit.maxStops'),
        ]);

        if (!$form->isValid()) {
            return null;
        }
        $network = (string)($form->data()['network'] ?? '');
        if ($network !== '' && !isset(TransitImport::networks()[$network])) {
            $form->fieldError('network', 'Escolha uma das redes.');

            return null;
        }
        TransitImport::saveNetwork($network);
        if ($network === '') {
            $this->_putFlash('Rede retirada: o site deixa de mostrar os autocarros.');
        } else {
            $summary = TransitImport::run();
            $this->_putFlash(TransitImport::settings()['error'] === null ? 'Rede guardada. Procure e escolha as paragens da freguesia.' : 'Rede guardada, mas os horários não foram importados: ' . $summary);
        }

        return $this->_redirectTo('/gestao/autocarros');
    }

/**
 * Chooses a stop (POST): its departures go to the site.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function choose($id = null) {
        $stop = $this->_postedStop((int)$id);
        $table = TableRegistry::get('Transit.TransitStops');
        if ($table->find('selected')->count() >= (int)Configure::read('Transit.maxStops')) {
            $this->_putFlash(sprintf('Só pode escolher %d paragens. Retire uma antes de escolher outra.', (int)Configure::read('Transit.maxStops')));

            return $this->_redirectTo('/gestao/autocarros');
        }
        $table->updateAll(['selected' => 1], ['id' => (int)$stop->id]);
        TransitImport::run();
        $this->_putFlash(sprintf('Paragem «%s» escolhida.', $stop->name));

        return $this->_redirectTo('/gestao/autocarros');
    }

/**
 * Takes a stop out of the site (POST).
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function unchoose($id = null) {
        $stop = $this->_postedStop((int)$id);
        $table = TableRegistry::get('Transit.TransitStops');
        if ((int)$stop->missing === 1) {
            $table->deleteAll(['id' => (int)$stop->id]);
        } else {
            $table->updateAll(['selected' => 0], ['id' => (int)$stop->id]);
        }
        TableRegistry::get('Transit.TransitDepartures')->deleteAll(['stop_code' => (string)$stop->stop_code]);
        $this->_putFlash(sprintf('Paragem «%s» retirada do site.', $stop->name));

        return $this->_redirectTo('/gestao/autocarros');
    }

/**
 * Imports the schedule now (POST).
 *
 * @return mixed
 * @throws MethodNotAllowedException Not a POST.
 */
    public function refresh() {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use o botão «Atualizar agora».');
        }
        if (TransitImport::network() !== null) {
            $summary = TransitImport::run();
            $this->_putFlash(TransitImport::settings()['error'] === null ? 'Horários atualizados.' : 'Os horários não foram atualizados: ' . $summary);
        }

        return $this->_redirectTo('/gestao/autocarros');
    }

/**
 * A stop of the tenant, for a POST.
 *
 * @param int $id Id.
 * @return \Nata\ORM\Entity
 * @throws MethodNotAllowedException Not a POST.
 * @throws NotFoundException Unknown (or of another tenant).
 */
    private function _postedStop(int $id): Entity {
        if (!$this->request->is('post')) {
            throw new MethodNotAllowedException('Use os botões da página dos autocarros.');
        }
        $stop = TableRegistry::get('Transit.TransitStops')->find()->andWhere(['TransitStops.id' => $id])->first();
        if ($stop === null) {
            throw new NotFoundException('Paragem não encontrada.');
        }

        return $stop;
    }

}
