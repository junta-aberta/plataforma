<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace CitizenSpace\Form\CitizenSpace;

use App\Form\App;
use CitizenSpace\Service\Catalogue;

/**
 * The Espaço Cidadão of the junta (management area): where it is, the
 * contacts, the services of the catalogue it offers (one group of
 * checkboxes per entity, `services_<entity>`), other services, the counters
 * next to it, a note for who comes and the publication. The hours have their
 * own page.
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $elements = [
            [
                'type' => 'text',
                'name' => 'place',
                'label' => 'Onde fica',
                'description' => 'Por exemplo: «Na sede da junta, rés do chão, à esquerda da entrada».',
                'maxLength' => 200,
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'tooltip' => 'Só se for diferente da morada da junta.',
                'maxLength' => 200,
            ],
            [
                'type' => 'text',
                'name' => 'phone',
                'label' => 'Telefone',
                'tooltip' => 'Só se tiver um número próprio; senão, o site mostra os contactos da junta.',
                'maxLength' => 30,
                'attrs' => ['inputmode' => 'tel'],
            ],
            [
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email',
                'tooltip' => 'Só se tiver um email próprio.',
            ],
        ];
        foreach (Catalogue::entities() as $entityKey => $entity) {
            $elements[] = [
                'type' => 'checkbox',
                'name' => 'services_' . $entityKey,
                'label' => $entity['label'],
                'options' => array_map(fn (array $service): string => $service['name'], $entity['services']),
                'label.optional' => false,
                // The accordion's heading shows the entity; the legend stays for screen readers
                'label.hidden' => true,
            ];
        }
        $elements[] = [
            'type' => 'textarea',
            'name' => 'other_services',
            'label' => 'Outros serviços',
            'description' => 'Um por linha: os que o seu Espaço Cidadão faz e não estão na lista.',
            'maxLength' => 3000,
            'rows' => 4,
        ];
        $elements[] = [
            'type' => 'checkbox',
            'name' => 'counters',
            'label' => 'Também na junta',
            'options' => array_map(fn (array $counter): string => $counter['label'], Catalogue::counters()),
            'label.optional' => false,
        ];
        $elements[] = [
            'type' => 'textarea',
            'name' => 'notes',
            'label' => 'Informação para quem vem',
            'description' => 'Por exemplo: o que trazer, se é preciso marcar, quanto tempo demora.',
            'tooltip' => 'Texto simples: separe os parágrafos com uma linha em branco.',
            'maxLength' => 3000,
            'rows' => 4,
        ];
        $elements[] = [
            'type' => 'checkbox',
            'name' => 'published',
            'label' => 'Publicação',
            'options' => [1 => 'Visível no site'],
        ];
        $this->elements()->loadAll($elements);
    }

}
