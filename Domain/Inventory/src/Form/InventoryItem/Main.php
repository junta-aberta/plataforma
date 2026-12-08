<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Inventory\Form\InventoryItem;

use App\Form\App;
use App\Form\Traits\ImageFieldsTrait;
use Domain\Inventory\Model\Table\InventoryItems;

/**
 * An asset of the freguesia (management area). The optional photo is sent as
 * a plain multipart POST (ImageFieldsTrait, ManagesImage in the controller).
 */
class Main extends App {

    use ImageFieldsTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->ajax(false);
        $this->allowFiles(true);

        $this->elements()->loadAll(array_merge([
            $this->fieldFormError(),
            [
                'type' => 'text',
                'name' => 'name',
                'label' => 'Designação',
                'description' => 'Por exemplo: Carrinha Renault Master, Escorrega do parque da Quinta do Rio.',
                'maxLength' => 200,
                'required' => true,
            ],
            [
                'type' => 'select',
                'name' => 'category',
                'label' => 'Categoria',
                'required' => true,
                'options' => ['' => 'Escolha…'] + InventoryItems::CATEGORIES,
            ],
            [
                'type' => 'select',
                'name' => 'status',
                'label' => 'Estado',
                'required' => true,
                'options' => InventoryItems::STATUSES,
            ],
            [
                'type' => 'text',
                'name' => 'location',
                'label' => 'Localização',
                'description' => 'Onde está: o edifício e a sala, o parque, o armazém.',
                'maxLength' => 200,
            ],
            [
                'type' => 'text',
                'name' => 'responsible',
                'label' => 'Responsável',
                'description' => 'Quem o tem a cargo.',
                'maxLength' => 150,
            ],
            [
                'type' => 'textarea',
                'name' => 'description',
                'label' => 'Descrição',
                'maxLength' => 5000,
                'rows' => 4,
            ],
            [
                'type' => 'text',
                'name' => 'brand_model',
                'label' => 'Marca e modelo',
                'maxLength' => 150,
            ],
            [
                'type' => 'text',
                'name' => 'serial_number',
                'label' => 'Número de série ou matrícula',
                'maxLength' => 100,
            ],
            [
                'type' => 'date',
                'name' => 'acquired_on',
                'label' => 'Data de aquisição',
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'supplier',
                'label' => 'Fornecedor',
                'maxLength' => 150,
            ],
            [
                'type' => 'text',
                'name' => 'acquisition_value',
                'label' => 'Valor de aquisição (€)',
                'description' => 'Opcional.',
                'tooltip' => 'Só para a exportação. A valorização e as amortizações ficam no programa de contabilidade.',
                'maxLength' => 15,
                'attrs' => ['inputmode' => 'decimal'],
            ],
            [
                'type' => 'text',
                'name' => 'legacy_code',
                'label' => 'Código anterior',
                'description' => 'Opcional. O código de um levantamento anterior ou do programa de contabilidade.',
                'maxLength' => 50,
            ],
            [
                'type' => 'date',
                'name' => 'written_off_on',
                'label' => 'Data do abate',
                'description' => 'Só para um bem abatido.',
                'prepend' => false,
            ],
            [
                'type' => 'text',
                'name' => 'write_off_reason',
                'label' => 'Motivo do abate',
                'maxLength' => 255,
            ],
            [
                'type' => 'textarea',
                'name' => 'notes',
                'label' => 'Notas',
                'maxLength' => 5000,
                'rows' => 3,
            ],
        ], $this->fieldsImage()));
    }

}
