<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Domain\News\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Core\Content\Slugs;
use Nata\ORM\Entity;
use Nata\ORM\Table;
use Nata\ORM\TableRegistry;

/**
 * Categories of the news: management (/gestao/noticias/categorias). Each
 * tenant has its own; a news item has one or none, and the public list of the
 * news can be filtered by one. Deleting a category leaves its news without
 * one.
 */
class NewsCategories extends App {

    use ManagesContent;

/**
 * List of the categories, with how many news each one has.
 *
 * @return void
 */
    public function index(): void {
        $rows = $this->_contentIndex();
        $counts = [];
        $news = TableRegistry::get('News.NewsItems');
        foreach ($rows as $row) {
            $counts[(int)$row->id] = $news->find()->andWhere(['NewsItems.category_id' => (int)$row->id, 'NewsItems.trashed_at IS' => null])->count();
        }
        $this->set('counts', $counts);
    }

/**
 * New category.
 *
 * @return mixed
 */
    public function add() {
        return $this->_contentEdit(null);
    }

/**
 * Edit a category.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_contentEdit((int)$id);
    }

/**
 * Delete a category (confirmation, then POST); its news stay, without one.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function delete($id = null) {
        $category = $this->_contentRow(TableRegistry::get('News.NewsCategories'), (int)$id);
        $this->set('news_count', TableRegistry::get('News.NewsItems')->find()->andWhere(['NewsItems.category_id' => (int)$category->id])->count());
        if ($this->request->is('post')) {
            TableRegistry::get('News.NewsItems')->updateAll(['category_id' => null], ['category_id' => (int)$category->id]);
        }

        return $this->_contentDelete((int)$id);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'News.NewsCategories',
            'form' => 'News.NewsCategory/Main',
            'url' => '/gestao/noticias/categorias',
            'order' => ['NewsCategories.position' => 'ASC', 'NewsCategories.name' => 'ASC'],
            'titles' => [
                'index' => 'Categorias das notícias',
                'add' => 'Nova categoria',
                'edit' => 'Editar categoria',
                'delete' => 'Apagar categoria',
            ],
            'messages' => [
                'saved' => 'Categoria guardada.',
                'deleted' => 'Categoria apagada.',
                'notFound' => 'Categoria não encontrada.',
            ],
        ];
    }

/**
 * A name already used by another category of the tenant is refused.
 *
 * @param \Nata\ORM\Entity $entity Category.
 * @return array<string, string>
 */
    protected function _contentErrors(Entity $entity): array {
        $conditions = ['NewsCategories.name' => trim((string)$entity->get('name'))];
        if ($entity->get('id')) {
            $conditions['NewsCategories.id !='] = (int)$entity->get('id');
        }

        return TableRegistry::get('News.NewsCategories')->find()->andWhere($conditions)->count() > 0 ? ['name' => 'Já existe uma categoria com este nome.'] : [];
    }

/**
 * A new category gets its slug (for the public filter) and goes last; an
 * existing one keeps its slug.
 *
 * @param \Nata\ORM\Entity $entity Category.
 * @param \Nata\ORM\Table $table Table.
 * @return void
 */
    protected function _beforeContentSave(Entity $entity, Table $table): void {
        $entity->set('name', trim((string)$entity->get('name')));
        if (empty($entity->get('id'))) {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('name'), null));
            $entity->set('position', $table->nextPosition());
        }
    }

}
