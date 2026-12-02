<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Atestados\Form\AtestadoRequest;

use App\Core\Streets\StreetList;
use App\Form\App;
use Nata\Core\Configure;

/**
 * Request of an atestado by a fregues (/atestados/pedir).
 *
 * A plain multipart POST (it carries documents): the file input is in the
 * template and is read by App\Core\Files\Uploads. What each type needs on top
 * of the common fields (the household, the income) is checked by the
 * controller (Atestados.types.<type>.detailsRequired).
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->ajax(false);
        $this->allowFiles(true);

        $types = ['' => 'Escolha…'];
        foreach ((array)Configure::read('Atestados.types') as $type => $definition) {
            $types[$type] = (string)$definition['label'];
        }

        $this->elements()->loadAll([
            $this->fieldFormError(),
            [
                'type' => 'select',
                'name' => 'type',
                'label' => 'Atestado',
                'required' => true,
                'options' => $types,
            ],
            [
                'type' => 'text',
                'name' => 'full_name',
                'label' => 'Nome completo',
                'description' => 'Tal como no cartão de cidadão.',
                'maxLength' => 150,
                'required' => true,
                'attrs' => ['autocomplete' => 'name'],
            ],
            [
                'type' => 'fiscalId',
                'name' => 'tax_number',
                'label' => 'NIF',
                'country' => 'pt',
                'template' => 'text',
                'required' => true,
                'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'off', 'maxlength' => '11'],
            ],
            [
                'type' => 'text',
                'name' => 'address',
                'label' => 'Morada',
                'description' => 'Rua, número, andar e código postal.',
                'maxLength' => 255,
                'required' => true,
                'attrs' => ['autocomplete' => 'street-address'] + StreetList::inputAttributes(),
            ],
            [
                'type' => 'text',
                'name' => 'resident_since',
                'label' => 'Vive nesta morada desde (ano)',
                'description' => 'Opcional. Por exemplo: 2015.',
                'attrs' => ['inputmode' => 'numeric', 'maxlength' => '4', 'pattern' => '[0-9]{4}'],
            ],
            [
                'type' => 'text',
                'name' => 'purpose',
                'label' => 'Para que é',
                'description' => 'Por exemplo: apresentar no centro de saúde, na escola, nas Finanças.',
                'maxLength' => 255,
                'required' => true,
            ],
            [
                'type' => 'textarea',
                'name' => 'details',
                'label' => 'Agregado familiar ou situação económica',
                'description' => 'Para o atestado de agregado familiar: uma pessoa por linha, com o nome, o parentesco e a data de nascimento. Para o de situação económica: os rendimentos mensais do agregado e a sua origem (salário, pensão, subsídio).',
                'maxLength' => 3000,
                'rows' => 6,
            ],
        ]);
    }

}
