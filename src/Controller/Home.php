<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Home\FeaturedContent;
use App\Core\Home\HomeLinks;
use App\Core\Home\HomeSections;
use App\Core\Home\HomeTasks;
use App\Core\Home\NoticeStrip;
use App\Core\Home\UpcomingDays;
use App\Core\Navigation\PublicMenu;
use NotFoundException;

/**
 * Public home page of the tenant, and every notice of the next days.
 */
class Home extends App {

/**
 * Items of «O que vem aí» on the home page.
 *
 * @var int
 */
    public const UPCOMING_LIMIT = 4;

/**
 * Public actions (the Auth component denies every other one).
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['index', 'notices', 'section']);

        return $result;
    }

/**
 * What the resident comes to do, in a fixed order, the same in every
 * freguesia (the junta only turns modules on and off): the notices of the
 * next days (NoticeStrip, the nearest three), the photo of the freguesia (or
 * the illustration) with the search and the main tasks (HomeTasks), «O que
 * vem aí» (UpcomingDays, without what is shown elsewhere, beside the next
 * public meeting), the «Destaque» (FeaturedContent) beside the news, the
 * junta's activity beside the documents, the latest album and «Encontre
 * também» (HomeLinks; «Conheça a junta», with large cards, when the page has
 * fewer than two of those content blocks). The name, coat of arms, opening
 * hours and contacts are in the layout (header and footer), never repeated
 * here.
 *
 * @return void
 */
    public function index(): void {
        $strip = NoticeStrip::strip();
        $featured = FeaturedContent::current();
        $sections = HomeSections::forCurrentTenant(['featured' => $featured]);
        $except = array_column(NoticeStrip::forCurrentTenant(), 'url');
        if (isset($sections[HomeSections::SLOT_MEETING]['vars']['url'])) {
            $except[] = (string)$sections[HomeSections::SLOT_MEETING]['vars']['url'];
        }
        $upcoming = UpcomingDays::forCurrentTenant(self::UPCOMING_LIMIT, $except);
        $blocks = (int)($upcoming !== [] || isset($sections[HomeSections::SLOT_MEETING]))
            + (int)($featured !== null || isset($sections[HomeSections::SLOT_NEWS]))
            + (int)(isset($sections[HomeSections::SLOT_ACTIVITY]) || isset($sections[HomeSections::SLOT_DOCUMENTS]))
            + (int)isset($sections[HomeSections::SLOT_GALLERY]);

        $this->set([
            'notice_strip' => $strip,
            'home_tasks' => HomeTasks::forCurrentTenant(),
            'home_tasks_overview' => HomeTasks::overview(),
            'upcoming_days' => $upcoming,
            'featured' => $featured,
            'home_sections' => $sections,
            'home_links' => HomeLinks::forCurrentTenant(),
            'home_links_large' => $blocks < 2,
        ]);
    }
/**
 * Every notice of the next days (/proximos-avisos), linked from the strip of
 * the home page («Todos os avisos»), in the same form.
 *
 * @return void
 */
    public function notices(): void {
        $this->_title('Avisos para os próximos dias');
        $this->set('notices', NoticeStrip::forCurrentTenant());
    }

/**
 * The page of a section of the main menu without a page of its own
 * (/seccao/<slug>: «Notícias e Agenda», «Contacto»): every entry of the
 * section, also those the submenu leaves out. Without JavaScript, the top
 * entry of the menu links here.
 *
 * @param string|null $slug A value of PublicMenu::SLUGS.
 * @return void
 * @throws \NotFoundException Unknown section, or one without entries.
 */
    public function section($slug = null): void {
        $key = array_search((string)$slug, PublicMenu::SLUGS, true);
        $group = $key === false ? null : PublicMenu::group((string)$key, (string)$this->request->here);
        if ($group === null) {
            throw new NotFoundException('Página não encontrada.');
        }
        $this->_title($group['label']);
        $this->set('section', $group);
    }

}
