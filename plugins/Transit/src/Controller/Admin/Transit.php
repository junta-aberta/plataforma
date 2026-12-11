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
 * Next buses and trains: management (/gestao/autocarros). The junta chooses
 * the networks (any of those offered, buses and trains together; a new one
 * is imported at once) and, among their stops, the ones whose departures the
 * site shows: found by name, code or line, each with its network, its lines
 * and a link to the map, as several stops have the same name. The state of
 * each network's import (when, until when the schedule is valid, the last
 * error) and "Atualizar agora".
 */
class Transit extends App {

/**
 * The page: the network, the chosen stops, the search.
 *
 * @return mixed
 */
    public function index() {
        $this->_title('Próximos autocarros e comboios');
        $settings = TransitImport::settings();
        $form = $this->Form->get('Transit.TransitSettings/Main', ['data' => ['networks' => $settings['networks']]]);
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
        $networks = TransitImport::chosen();
        $stopCounts = [];
        foreach (array_keys($networks) as $key) {
            $stopCounts[$key] = $stops->find()->andWhere(['TransitStops.network' => (string)$key])->count();
        }
        $this->set([
            'flash' => $this->_takeFlash(),
            'networks' => $networks,
            'network_labels' => array_map(fn (array $network): string => (string)$network['label'], TransitImport::networks()),
            'stop_counts' => $stopCounts,
            'chosen' => $chosen,
            'chosen_count' => count($chosen),
            'search' => $search,
            'found' => $found,
            'max_stops' => (int)Configure::read('Transit.maxStops'),
        ]);

        if (!$form->isValid()) {
            return null;
        }
        $wanted = array_values(array_map('strval', array_filter((array)($form->data()['networks'] ?? []), fn ($key): bool => $key !== '' && $key !== null)));
        if (array_diff($wanted, array_map('strval', array_keys(TransitImport::networks()))) !== []) {
            $form->fieldError('networks', 'Escolha só entre as redes da lista.');

            return null;
        }
        $added = TransitImport::saveNetworks($wanted);
        $errors = [];
        foreach ($added as $key) {
            $summary = (string)TransitImport::run($key);
            if (isset(TransitImport::failed()[$key])) {
                $errors[] = TransitImport::networks()[$key]['label'] . ': ' . $summary;
            }
        }
        if ($wanted === []) {
            $this->_putFlash('Redes retiradas: o site deixa de mostrar os horários.');
        } else {
            $this->_putFlash($errors === [] ? 'Redes guardadas. Procure e escolha as paragens da freguesia.' : 'Redes guardadas, mas os horários não foram importados: ' . implode('; ', $errors));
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
        TransitImport::run((string)$stop->network);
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
            $table->updateAll(['selected' => 0, 'main' => 0], ['id' => (int)$stop->id]);
        }
        TableRegistry::get('Transit.TransitDepartures')->deleteAll(['network' => (string)$stop->network, 'stop_code' => (string)$stop->stop_code]);
        $this->_putFlash(sprintf('Paragem «%s» retirada do site.', $stop->name));

        return $this->_redirectTo('/gestao/autocarros');
    }

/**
 * Makes a chosen stop the main one (POST): its next departure goes to the bar
 * «agora» of every page. Only one at a time.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function main($id = null) {
        $stop = $this->_postedStop((int)$id);
        if (!(int)$stop->selected) {
            $this->_putFlash('Escolha a paragem antes de a tornar principal.');

            return $this->_redirectTo('/gestao/autocarros');
        }
        $table = TableRegistry::get('Transit.TransitStops');
        $table->updateAll(['main' => 0], ['main' => 1]);
        $table->updateAll(['main' => 1], ['id' => (int)$stop->id]);
        $this->_putFlash(sprintf('A paragem «%s» é a principal: o próximo autocarro aparece na barra do topo de todas as páginas.', $stop->name));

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
        $summary = TransitImport::run();
        if ($summary !== null) {
            $this->_putFlash(TransitImport::failed() === [] ? 'Horários atualizados.' : 'Nem todos os horários foram atualizados: ' . $summary);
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
