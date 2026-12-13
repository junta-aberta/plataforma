<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Form\PharmacyImport;

use App\Form\App;
use App\Form\Traits\UploadFieldTrait;
use Nata\Core\Configure;
use Pharmacies\Service\ScheduleImport;

/**
 * Import the schedule from a CSV file (management area).
 */
class Main extends App {

    use UploadFieldTrait;

/**
 * Loads the elements.
 *
 * @return void
 */
    public function initialize() {
        parent::initialize();
        $this->allowFiles(true);

        $this->elements()->loadAll([
            $this->uploadField('file', 'Ficheiro da escala', ScheduleImport::TYPES, (int)Configure::read('Pharmacies.maxImportBytes'), 1, [
                'required' => true,
                'hint' => 'CSV, até 1 MB.',
            ]),
        ]);
    }

}
