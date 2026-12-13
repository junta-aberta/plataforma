<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace DogLicences\Form\DogLicence;

use App\Form\App;
use DogLicences\Model\Table\DogLicences;

/**
 * A dog licence of the register: the kind, the holder, the dog, the
 * category with its fee or the exemption, the first day (it ends a year
 * later), the day it was recorded in SIAC and notes.
 */
class Main extends App {

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();

        $this->elements()->loadAll([
            ['type' => 'select', 'name' => 'kind', 'label' => 'O que é', 'options' => DogLicences::KINDS, 'required' => true],
            ['type' => 'text', 'name' => 'previous_number', 'label' => 'Número da licença anterior', 'maxLength' => 40, 'required' => false],
            ['type' => 'text', 'name' => 'name', 'label' => 'Titular', 'maxLength' => 200, 'required' => true, 'attrs' => ['autocomplete' => 'off']],
            ['type' => 'email', 'name' => 'email', 'label' => 'Email do titular', 'tooltip' => 'Para o lembrete antes de a licença caducar.', 'maxLength' => 254, 'required' => false, 'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false']],
            ['type' => 'text', 'name' => 'phone', 'label' => 'Telefone do titular', 'maxLength' => 40, 'required' => false, 'attrs' => ['autocomplete' => 'off', 'inputmode' => 'tel']],
            ['type' => 'text', 'name' => 'dog_name', 'label' => 'Nome do cão', 'maxLength' => 100, 'required' => true],
            ['type' => 'text', 'name' => 'transponder', 'label' => 'Número do transponder', 'description' => 'Está no DIAC.', 'maxLength' => 40, 'required' => true, 'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false']],
            ['type' => 'text', 'name' => 'breed', 'label' => 'Raça', 'maxLength' => 100, 'required' => false],
            ['type' => 'text', 'name' => 'category', 'label' => 'Categoria', 'description' => 'Como na tabela de taxas: «Cão de companhia», «Cão de caça»…', 'maxLength' => 120, 'required' => true],
            ['type' => 'text', 'name' => 'insurance', 'label' => 'Seguro de responsabilidade civil', 'tooltip' => 'Só para um cão perigoso ou potencialmente perigoso: a seguradora e a apólice.', 'maxLength' => 255, 'required' => false],
            ['type' => 'text', 'name' => 'fee', 'label' => 'Taxa (€)', 'description' => 'Ex.: 5,00.', 'maxLength' => 12, 'required' => false, 'attrs' => ['inputmode' => 'decimal']],
            ['type' => 'text', 'name' => 'exemption', 'label' => 'Isenção', 'tooltip' => 'O motivo, se o titular está isento da taxa (artigo 27.º, n.os 7 e 8).', 'maxLength' => 255, 'required' => false],
            ['type' => 'date', 'name' => 'valid_from', 'label' => 'Válida desde', 'tooltip' => 'A licença vale um ano a partir deste dia.', 'required' => true, 'prepend' => false],
            ['type' => 'date', 'name' => 'siac_recorded_on', 'label' => 'Averbada no SIAC a', 'tooltip' => 'O dia em que a junta registou a licença no SIAC. Em branco: por averbar.', 'required' => false, 'prepend' => false],
            ['type' => 'textarea', 'name' => 'notes', 'label' => 'Notas', 'maxLength' => 5000, 'rows' => 3, 'required' => false],
        ]);
    }

}
