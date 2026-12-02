<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\Directory\Controller;

use App\Controller\App;
use Nata\Core\Configure;
use Nata\ORM\TableRegistry;

/**
 * Directory of the freguesia: entities and contacts by category
 * (/diretorio, /diretorio?categoria=…).
 */
class Directory extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index']);

        return $result;
    }

/**
 * The published entries, by category.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Diretório');
        $categories = (array)Configure::read('Directory.categories');
        $category = (string)$this->request->query('categoria');
        $category = isset($categories[$category]) ? $category : '';
        $table = TableRegistry::get('Directory.DirectoryEntries');

        $this->set([
            'groups' => $table->byCategory($category),
            'categories' => $categories,
            'present' => array_keys($table->byCategory()),
            'category' => $category,
        ]);
    }

}
