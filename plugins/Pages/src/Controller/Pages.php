<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pages\Controller;

use App\Controller\App;
use App\Core\Content\OpenGraph;
use App\Core\Navigation\PublicMenu;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Pages: public pages.
 */
class Pages extends App {

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'view']);

        return $result;
    }

/**
 * Published pages, by title.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Páginas');
        $this->set('pages', TableRegistry::get('Pages.Pages')->find('published')->toArray());
    }

/**
 * A published page.
 *
 * @param string|null $slug Slug.
 * @return void
 * @throws \NotFoundException Unknown or not published.
 */
    public function view($slug = null): void {
        $page = TableRegistry::get('Pages.Pages')->find('published')
            ->andWhere(['Pages.slug' => (string)$slug])
            ->first();
        if ($page === null) {
            throw new NotFoundException('Página não encontrada.');
        }

        $this->_title((string)$page->title);
        $this->set([
            'page' => $page,
            'section_entries' => $page->menu_section ? PublicMenu::sectionEntries((string)$page->menu_section, (string)$this->request->here) : [],
        ]);
        // Shared on the social networks with its cover.
        $this->_openGraph(['image' => OpenGraph::photo($page->cover(), (string)$page->title)]);
    }

}
