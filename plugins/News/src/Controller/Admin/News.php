<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace News\Controller\Admin;

use App\Controller\Admin\App;
use App\Controller\Admin\Traits\ManagesContent;
use App\Controller\Admin\Traits\ManagesImage;
use App\Core\Auth\Roles;
use App\Core\Content\RichText;
use App\Core\Content\Slugs;
use App\Core\Features\Features;
use App\Core\Home\UpcomingDays;
use App\Core\Search\SearchProviders;
use App\Core\Social\FacebookPage;
use App\Form\Traits\ImageFieldsTrait;
use App\View\Helper\Content;
use DateTimeImmutable;
use DateTimeZone;
use News\Model\Entity\NewsItem;
use News\Controller\News as NewsController;
use News\Model\Table\NewsItems;
use News\NewsFacebook;
use Exception;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * News: management (/gestao/noticias), as the posts of a CMS.
 *
 * - The list has tabs by state (all, published, scheduled, drafts, pending,
 *   private, trash) with their counts, and filters by category and title.
 * - The editor saves a draft, publishes (now or scheduled for a day and an
 *   hour), or, for staff, sends for review: only the executivo and the
 *   administrator of the junta publish, and change what is published. The
 *   button decides (?acao=rascunho|publicar|rever); without one (Enter in a
 *   field) the state stays. After a save the editor stays open.
 * - A draft is saved by itself every News.autosaveSeconds (autosave(): text
 *   only, never its state nor its image).
 * - Pré-visualizar shows the page as the site would, from what is in the form
 *   (POST, nothing is saved) or from what is saved (GET).
 * - Mover para o lixo keeps the news item (restorable) until it is deleted
 *   for good, or the trash is emptied (News.trashDays).
 * - The image (ManagesImage): optional, replaceable or removable, with its
 *   description or marked as decorative and its point of interest.
 * - With the freguesia's Facebook page connected, who publishes can mark
 *   "Publicar também no Facebook": the news item is posted there when it is
 *   out (NewsFacebook), now or, when scheduled, by the job news.facebook;
 *   "Tentar de novo" (facebook()) after a failure.
 */
class News extends App {

    use ManagesContent;
    use ManagesImage;

/**
 * Tabs of the list: key of ?estado => label.
 *
 * @var array<string, string>
 */
    public const STATE_TABS = [
        '' => 'Todas',
        'publicadas' => 'Publicadas',
        'agendadas' => 'Agendadas',
        'rascunhos' => 'Rascunhos',
        'pendentes' => 'Pendentes',
        'privadas' => 'Privadas',
        'lixo' => 'Lixo',
    ];

/**
 * Actions of the editor's buttons: ?acao => action.
 *
 * @var array<string, string>
 */
    private const ACTIONS = ['rascunho' => 'draft', 'publicar' => 'publish', 'rever' => 'review'];

/**
 * List of the news, by state.
 *
 * @return void
 */
    public function index(): void {
        $config = $this->_contentConfig();
        $table = TableRegistry::get('News.NewsItems');
        $this->_title($config['titles']['index']);

        $categories = TableRegistry::get('News.NewsCategories')->options();
        $state = (string)$this->request->query('estado');
        if (!isset(self::STATE_TABS[$state])) {
            $state = '';
        }
        $category = (int)$this->request->query('categoria');
        if (!isset($categories[$category])) {
            $category = 0;
        }
        $search = trim((string)$this->request->query('q'));
        $now = gmdate('Y-m-d H:i:s');

        // Every filter but the state: the base of the list and of the counts.
        $filtered = function () use ($table, $category, $search) {
            $query = $table->find();
            if ($category !== 0) {
                $query->andWhere(['NewsItems.category_id' => $category]);
            }
            $words = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($words !== []) {
                $query->andWhere(SearchProviders::conditions($words, ['NewsItems.title']));
            }

            return $query;
        };
        $notTrashed = ['NewsItems.trashed_at IS' => null];
        $stateConditions = [
            '' => $notTrashed,
            'publicadas' => $notTrashed + ['NewsItems.status' => NewsItems::STATUS_PUBLISHED, 'NewsItems.published_at <=' => $now],
            'agendadas' => $notTrashed + ['NewsItems.status IN' => [NewsItems::STATUS_PUBLISHED, NewsItems::STATUS_PRIVATE], 'NewsItems.published_at >' => $now],
            'rascunhos' => $notTrashed + ['NewsItems.status' => NewsItems::STATUS_DRAFT],
            'pendentes' => $notTrashed + ['NewsItems.status' => NewsItems::STATUS_PENDING],
            'privadas' => $notTrashed + ['NewsItems.status' => NewsItems::STATUS_PRIVATE],
            'lixo' => ['NewsItems.trashed_at IS NOT' => null],
        ];

        $otherFilters = array_filter(['categoria' => $category ?: '', 'q' => $search]);
        $tabs = [];
        foreach (self::STATE_TABS as $key => $label) {
            $count = $filtered()->andWhere($stateConditions[$key])->count();
            if ($key !== '' && $key !== $state && $count === 0 && in_array($key, ['pendentes', 'privadas', 'lixo'], true)) {
                continue;
            }
            $tabQuery = http_build_query(array_filter(['estado' => $key]) + $otherFilters);
            $tabs[] = [
                'label' => $label,
                'url' => $config['url'] . ($tabQuery === '' ? '' : '?' . $tabQuery),
                'count' => $count,
                'current' => $key === $state,
            ];
        }

        $order = $state === 'lixo' ? ['NewsItems.trashed_at' => 'DESC', 'NewsItems.id' => 'DESC'] : $config['order'];
        $this->paginate = ['limit' => 20, 'maxLimit' => 20, 'whitelist' => ['page']];
        $rows = $this->paginate($filtered()->andWhere($stateConditions[$state])->order($order))->toArray();
        $pagination = $this->_pagination($table->alias());
        $pagination['query'] = http_build_query(array_filter(['estado' => $state]) + $otherFilters);

        $this->set([
            'rows' => $rows,
            'pagination' => $pagination,
            'content_url' => $config['url'],
            'flash' => $this->_takeFlash(),
            'tabs' => $tabs,
            'state' => $state,
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
            'authors' => $this->_userNames(array_map(fn ($row) => (int)$row->author_id, $rows)),
            'can_publish' => $this->_canPublish(),
            'trash_days' => (int)Configure::read('News.trashDays'),
        ]);
    }

/**
 * New news item.
 *
 * @return mixed
 */
    public function add() {
        return $this->_editor(null);
    }

/**
 * Edit a news item.
 *
 * @param string|null $id Id.
 * @return mixed
 */
    public function edit($id = null) {
        return $this->_editor((int)$id);
    }

/**
 * Preview: the page of the news item as the site shows it, with a banner. A
 * POST (the editor's "Pré-visualizar", in a new tab) shows what is in the
 * form, without saving anything; a GET shows what is saved.
 *
 * @param string|null $id Id (none: a news item not saved yet).
 * @return mixed
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    public function preview($id = null) {
        $table = TableRegistry::get('News.NewsItems');
        $entity = $id === null ? $table->newEntity(['status' => NewsItems::STATUS_DRAFT]) : $this->_contentRow($table, (int)$id);
        if ($this->request->is('post')) {
            $this->_prepareEditor($entity);
            $form = $this->Form->get('News.NewsItem/Main', ['data' => $entity]);
            $form->isValid();
            $entity->set('published_at', $this->_chosenDate($entity) ?? $entity->get('published_at'));
        }
        $entity->set('body', RichText::clean((string)$entity->get('body')));
        $category = $entity->get('category_id') ? TableRegistry::get('News.NewsCategories')->find()->andWhere(['NewsCategories.id' => (int)$entity->get('category_id')])->first() : null;

        $this->_title('Pré-visualização: ' . ((string)$entity->get('title') ?: 'notícia sem título'));
        $this->set([
            'item' => $entity,
            'category' => $category,
            'preview' => true,
            'edit_url' => $id === null ? '/gestao/noticias/nova' : '/gestao/noticias/' . (int)$id . '/editar',
            'description' => (string)$entity->get('summary'),
            // The side column as on the site; nothing to share yet.
            'other_news' => $table->find('published')
                ->andWhere(['NewsItems.id !=' => (int)$id])
                ->limit(NewsController::ASIDE_NEWS)
                ->toArray(),
            'aside_upcoming' => UpcomingDays::forCurrentTenant(NewsController::ASIDE_UPCOMING),
            'share_url' => null,
        ]);
        // The page and the layout of the site, not of the management area.
        $this->viewBuilder()->prefix(false);
        $this->viewBuilder()->template('view');
        $this->response->header('X-Robots-Tag', 'noindex');

        return null;
    }

/**
 * Automatic save of a draft (the editor's script, every
 * News.autosaveSeconds): the title, the text and the summary, never the state
 * nor the image; only drafts and news waiting for review. JSON: `saved`
 * (the time, "10:32") or `error`.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    public function autosave($id = null) {
        $table = TableRegistry::get('News.NewsItems');
        $entity = $this->_contentRow($table, (int)$id);
        if (!$this->request->is('post') || $entity->get('trashed_at') || !in_array($entity->get('status'), [NewsItems::STATUS_DRAFT, NewsItems::STATUS_PENDING], true)) {
            return $this->response->json(['error' => 'Esta notícia não é guardada automaticamente.']);
        }
        // The form reads the submission into a scratch row: only its texts go
        // to the news item.
        $submitted = $table->newEntity([]);
        $this->_prepareEditor($submitted);
        if (!$this->Form->get('News.NewsItem/Main', ['data' => $submitted])->isValid()) {
            return $this->response->json(['error' => 'Escreva o título para a notícia ser guardada.']);
        }
        $entity->set('title', trim((string)$submitted->get('title')));
        $entity->set('body', RichText::clean((string)$submitted->get('body')) ?: null);
        $entity->set('summary', trim((string)$submitted->get('summary')) ?: null);
        $entity->set('updated_by', (int)$this->getAuthUser()->id);
        if (!$table->save($entity)) {
            return $this->response->json(['error' => 'Não foi possível guardar o rascunho.']);
        }

        return $this->response->json(['saved' => Content::format(gmdate('Y-m-d H:i:s'), 'time')]);
    }

/**
 * Moves a news item to the trash (POST): out of the site and of the home page,
 * restorable until the trash is emptied.
 *
 * @param string|null $id Id.
 * @return mixed
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    public function trash($id = null) {
        $table = TableRegistry::get('News.NewsItems');
        $entity = $this->_contentRow($table, (int)$id);
        if (!$this->_actionPosted()) {
            return $this->_redirectTo('/gestao/noticias/' . (int)$id . '/editar');
        }
        if (!$this->_canChange($entity)) {
            $this->_putFlash('Só o executivo ou o administrador da junta pode retirar uma notícia publicada.');

            return $this->_redirectTo('/gestao/noticias');
        }
        $entity->set(['trashed_at' => gmdate('Y-m-d H:i:s'), 'featured' => 0, 'updated_by' => (int)$this->getAuthUser()->id]);
        $table->save($entity);
        $this->_putFlash(sprintf('«%s» foi para o lixo. Pode repô-la durante %d dias.', $entity->get('title'), (int)Configure::read('News.trashDays')));

        return $this->_redirectTo('/gestao/noticias');
    }

/**
 * Restores a news item from the trash (POST), in the state it had.
 *
 * @param string|null $id Id.
 * @return mixed
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    public function restore($id = null) {
        $table = TableRegistry::get('News.NewsItems');
        $entity = $this->_contentRow($table, (int)$id);
        if ($this->_actionPosted() && $entity->get('trashed_at')) {
            $entity->set(['trashed_at' => null, 'updated_by' => (int)$this->getAuthUser()->id]);
            $table->save($entity);
            $this->_putFlash(sprintf('«%s» foi reposta (%s).', $entity->get('title'), mb_strtolower($entity->statusLabel())));
        }

        return $this->_redirectTo('/gestao/noticias?estado=lixo');
    }

/**
 * Deletes for good a news item in the trash, with its image (confirmation,
 * then POST). A news item out of the trash goes there first.
 *
 * @param string|null $id Id.
 * @return mixed
 * @throws \NotFoundException Unknown id, of another tenant or not in the trash.
 */
    public function delete($id = null) {
        $entity = $this->_contentRow(TableRegistry::get('News.NewsItems'), (int)$id);
        if (!$entity->get('trashed_at')) {
            throw new NotFoundException('Só se apaga de vez uma notícia que está no lixo.');
        }

        return $this->_contentDelete((int)$id);
    }

/**
 * Posts on the Facebook page a news item that is out and was not posted (POST,
 * the editor's "Tentar de novo" or "Publicar agora no Facebook"): after a
 * failure, or a scheduled one the job did not post in time.
 *
 * @param string|null $id Id.
 * @return mixed
 * @throws NotFoundException Unknown id (or of another tenant).
 */
    public function facebook($id = null) {
        $table = TableRegistry::get('News.NewsItems');
        $entity = $this->_contentRow($table, (int)$id);
        $editUrl = '/gestao/noticias/' . (int)$id . '/editar';
        if (!$this->_actionPosted()) {
            return $this->_redirectTo($editUrl);
        }
        if (!$this->_canPublish() || !FacebookPage::usable()) {
            $this->_putFlash('Só o executivo ou o administrador da junta publica no Facebook, com a página da freguesia ligada.');

            return $this->_redirectTo($editUrl);
        }
        $entity->set(['facebook_share' => 1, 'facebook_error' => null]);
        if (!NewsFacebook::isDue($entity)) {
            $this->_putFlash('Esta notícia não está publicada no site, ou já foi publicada no Facebook.');

            return $this->_redirectTo($editUrl);
        }
        $this->_putFlash(NewsFacebook::publish($entity) ? 'Notícia publicada no Facebook.' : 'Não foi publicada no Facebook: veja o motivo em «Publicar».');

        return $this->_redirectTo($editUrl);
    }

/**
 * Description of the content (ManagesContent).
 *
 * @return array
 */
    protected function _contentConfig(): array {
        return [
            'table' => 'News.NewsItems',
            'form' => 'News.NewsItem/Main',
            'url' => '/gestao/noticias',
            'order' => ['NewsItems.published_at IS NULL' => 'DESC', 'NewsItems.published_at' => 'DESC', 'NewsItems.id' => 'DESC'],
            'titles' => [
                'index' => 'Notícias',
                'add' => 'Nova notícia',
                'edit' => 'Editar notícia',
                'delete' => 'Apagar notícia de vez',
            ],
            'messages' => [
                'saved' => 'Notícia guardada.',
                'deleted' => 'Notícia apagada de vez.',
                'notFound' => 'Notícia não encontrada.',
            ],
        ];
    }

/**
 * Deletes the image of a deleted news item.
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @return void
 */
    protected function _afterContentDelete(Entity $entity): void {
        $this->_imageAfterDelete($entity);
    }

/**
 * The editor (new or existing news item).
 *
 * @param int|null $id News item (null: a new one).
 * @return mixed
 * @throws \NotFoundException Unknown id (or of another tenant).
 */
    private function _editor(?int $id) {
        $config = $this->_contentConfig();
        $table = TableRegistry::get('News.NewsItems');
        $entity = $id === null ? $table->newEntity(['status' => NewsItems::STATUS_DRAFT, 'featured' => 0]) : $this->_contentRow($table, $id);
        if ($entity->get('trashed_at')) {
            $this->_putFlash('Esta notícia está no lixo: reponha-a para a editar.');

            return $this->_redirectTo($config['url'] . '?estado=lixo');
        }
        $canPublish = $this->_canPublish();
        $locked = !$this->_canChange($entity);
        $facebookShare = (int)(bool)$entity->get('facebook_share');
        $facebookPage = $canPublish && FacebookPage::usable() ? FacebookPage::current() : null;

        $this->_title($id === null ? $config['titles']['add'] : $config['titles']['edit']);
        $this->_setImageVars($id === null ? null : $entity, 'aparecer em grande na página da notícia');
        $this->_prepareEditor($entity);
        $form = $this->Form->get($config['form'], ['data' => $entity]);
        $form->elements()->get('image_focus')->attrs()->set('data-image', (string)$entity->get('image_path'));
        if ($facebookPage !== null) {
            $form->elements()->get('facebook_share')->description(sprintf('Na página «%s», quando a notícia sair no site. Só as notícias públicas.', $facebookPage->page_name));
        }
        $this->_imageFormReady($form, $id === null ? null : $entity);
        if ($entity->isPublishedOrScheduled() && !$entity->isFuture()) {
            $whenOptions = $form->elements()->get('when')->options();
            $whenOptions->get('now')->label('Manter a data de publicação');
            $whenOptions->get('schedule')->label('Mudar a data');
        }
        $this->set([
            'entity' => $entity,
            'content_url' => $config['url'],
            'flash' => $this->_takeFlash(),
            'can_publish' => $canPublish,
            'locked' => $locked,
            'featured_available' => Features::enabled('highlights'),
            'people' => $this->_userNames([(int)$entity->get('author_id'), (int)$entity->get('updated_by')]),
            'autosave_seconds' => (int)Configure::read('News.autosaveSeconds'),
            'saved_label' => $this->_savedLabel($entity),
            'focus_label' => mb_strtolower(ImageFieldsTrait::$imageFocusOptions[(string)$entity->get('image_focus')] ?? 'ao centro'),
            'facebook_page' => $facebookPage,
            'facebook_connected' => FacebookPage::current() !== null,
        ]);
        $this->viewBuilder()->template('edit');

        if (!$form->isValid()) {
            return null;
        }
        if ($locked) {
            $form->formError('Só o executivo ou o administrador da junta pode alterar uma notícia publicada.');

            return null;
        }
        $action = self::ACTIONS[(string)$this->request->query('acao')] ?? null;
        if ($action === 'publish' && !$canPublish) {
            $action = 'review';
        }
        if ($action === null) {
            $action = match ((string)$entity->get('status')) {
                NewsItems::STATUS_PUBLISHED, NewsItems::STATUS_PRIVATE => 'publish',
                NewsItems::STATUS_PENDING => 'review',
                default => 'draft',
            };
        }

        $errors = $this->_imageErrors($entity, $form);
        $chosenDate = $this->_chosenDate($entity);
        if ($entity->get('when') === 'schedule' && $chosenDate === null && $action !== 'draft') {
            $errors['publish_date'] = 'Indique o dia e a hora da publicação.';
        }
        foreach ($errors as $field => $message) {
            $form->fieldError($field, $message);
        }
        if ($errors !== []) {
            return null;
        }

        // Only who publishes, with a connected page, decides (the box is shown);
        // once posted, or after a failure, the choice stays.
        if ($facebookPage === null || (string)$entity->get('facebook_post_id') !== '' || (string)$entity->get('facebook_error') !== '') {
            $entity->set('facebook_share', $facebookShare);
        }
        $wasOut = $entity->isOut();
        $this->_applyAction($entity, $action, $chosenDate, $wasOut);
        $this->_beforeSave($entity, $table, $id === null);
        if (!$table->save($entity)) {
            $form->formError('Não foi possível guardar. Tente novamente.');

            return null;
        }
        if ($entity->get('featured')) {
            $table->unfeatureOthers((int)$entity->get('id'));
        }
        $this->_imageAfterSave();
        $message = $this->_savedMessage($entity, $action, $wasOut);
        if ($facebookPage !== null && NewsFacebook::isDue($entity)) {
            $message .= NewsFacebook::publish($entity) ? ' Também foi publicada no Facebook.' : ' Não foi publicada no Facebook: veja o motivo em «Publicar».';
        }
        $this->_putFlash($message);

        return $this->_redirectTo($config['url'] . '/' . (int)$entity->get('id') . '/editar');
    }

/**
 * The values of the editor's fields that are not columns: when (now or
 * scheduled), the day and the hour (Lisbon time), the visibility, the point
 * of interest of the image.
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @return void
 */
    private function _prepareEditor(Entity $entity): void {
        $publishedAt = Content::toDisplayTimezone($entity->get('published_at'));
        $entity->set('when', $publishedAt !== null && $entity->isFuture() ? 'schedule' : 'now');
        $entity->set('publish_date', $publishedAt?->format('Y-m-d'));
        $entity->set('publish_time', $publishedAt?->format('H:i'));
        $entity->set('visibility', $entity->get('status') === NewsItems::STATUS_PRIVATE ? 'private' : 'public');
        $entity->set('category_id', $entity->get('category_id') ? (int)$entity->get('category_id') : '');
        $this->_imageForm($entity);
    }

/**
 * The day and the hour chosen in "Agendar", in UTC, or null when "Publicar
 * agora" or not a valid date.
 *
 * @param \Nata\ORM\Entity $entity News item with the form's data.
 * @return string|null "Y-m-d H:i:s" (UTC).
 */
    private function _chosenDate(Entity $entity): ?string {
        if ($entity->get('when') !== 'schedule') {
            return null;
        }
        $date = (string)$entity->get('publish_date');
        $time = substr((string)$entity->get('publish_time'), 0, 5) ?: '00:00';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) {
            return null;
        }
        try {
            $local = new DateTimeImmutable($date . ' ' . $time, new DateTimeZone((string)Configure::read('Config.displayTimezone')));
        } catch (Exception $exception) {
            return null;
        }

        return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

/**
 * Status and publication date from the action: a draft, published (public or
 * private; now, at the chosen date, or keeping the date of a news item
 * already out) or waiting for review.
 *
 * @param \Nata\ORM\Entity $entity News item with the form's data.
 * @param string $action draft, publish or review.
 * @param string|null $chosenDate Chosen date (UTC) or null.
 * @param bool $wasOut Whether it was already out.
 * @return void
 */
    private function _applyAction(Entity $entity, string $action, ?string $chosenDate, bool $wasOut): void {
        if ($action === 'publish') {
            $entity->set('status', $entity->get('visibility') === 'private' ? NewsItems::STATUS_PRIVATE : NewsItems::STATUS_PUBLISHED);
            $entity->set('published_at', $chosenDate ?? ($wasOut ? $entity->get('published_at') : gmdate('Y-m-d H:i:s')));
        } else {
            $entity->set('status', $action === 'review' ? NewsItems::STATUS_PENDING : NewsItems::STATUS_DRAFT);
            $entity->set('published_at', $chosenDate);
        }
        // Only a public news item that is published (or scheduled) is shown
        // large on the home page.
        if ($entity->get('status') !== NewsItems::STATUS_PUBLISHED) {
            $entity->set('featured', 0);
        }
    }

/**
 * The rest of the save: the text cleaned, the slug of a new one (unique in
 * the tenant; an existing one keeps its address), the category, the author
 * and who changed it, and the image. The fields that are not columns go.
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @param \News\Model\Table\NewsItems $table Table.
 * @param bool $isNew Whether it is new.
 * @return void
 */
    private function _beforeSave(Entity $entity, NewsItems $table, bool $isNew): void {
        $entity->set('body', RichText::clean((string)$entity->get('body')) ?: null);
        $entity->set('summary', trim((string)$entity->get('summary')) ?: null);
        $entity->set('category_id', $entity->get('category_id') ? (int)$entity->get('category_id') : null);
        $entity->set('featured', (int)(bool)$entity->get('featured'));
        $entity->set('facebook_share', (int)(bool)$entity->get('facebook_share'));
        if ($isNew || (string)$entity->get('slug') === '') {
            $entity->set('slug', Slugs::unique($table, (string)$entity->get('title'), $isNew ? null : (int)$entity->get('id')));
        }
        $userId = (int)$this->getAuthUser()->id;
        if ($isNew) {
            $entity->set('author_id', $userId);
        }
        $entity->set('updated_by', $userId);
        $entity->unsetProperty(['when', 'publish_date', 'publish_time', 'visibility']);
        $this->_imageBeforeSave($entity, 'news');
    }

/**
 * The message after a save.
 *
 * @param \News\Model\Entity\NewsItem $entity Saved news item.
 * @param string $action draft, publish or review.
 * @param bool $wasOut Whether it was already out.
 * @return string
 */
    private function _savedMessage(NewsItem $entity, string $action, bool $wasOut): string {
        return match (true) {
            $action === 'review' => 'Notícia enviada para revisão. O executivo ou o administrador da junta publica-a.',
            $action === 'draft' => 'Rascunho guardado.',
            $entity->state() === 'scheduled' => sprintf('Notícia agendada para %s.', Content::format($entity->get('published_at'), 'datetime')),
            $wasOut => 'Notícia atualizada.',
            $entity->state() === 'private' => 'Notícia publicada, só com a ligação.',
            default => 'Notícia publicada.',
        };
    }

/**
 * "Rascunho guardado às 10:32" (or "Guardada a 3 de dezembro de 2026, às
 * 10:32"): when the news item was last saved; empty for a new one.
 *
 * @param \News\Model\Entity\NewsItem $entity News item.
 * @return string
 */
    private function _savedLabel(NewsItem $entity): string {
        // A row only inserted has no `updated` yet.
        $savedAt = $entity->get('updated') ?: $entity->get('created');
        if (!$entity->get('id') || !$savedAt) {
            return '';
        }
        $prefix = in_array($entity->state(), ['draft', 'pending'], true) ? 'Rascunho guardado' : 'Guardada';
        $isToday = Content::format($savedAt, 'date') === Content::format(gmdate('Y-m-d H:i:s'), 'date');

        return $isToday
            ? sprintf('%s às %s', $prefix, Content::format($savedAt, 'time'))
            : sprintf('%s a %s', $prefix, Content::format($savedAt, 'datetime'));
    }

/**
 * Whether the account publishes (executivo or administrator of the junta);
 * staff sends for review.
 *
 * @return bool
 */
    private function _canPublish(): bool {
        $user = $this->getAuthUser();

        return $user !== null && array_intersect([Roles::EXECUTIVO, Roles::JUNTA_ADMIN], Roles::forUser((int)$user->id)) !== [];
    }

/**
 * Whether the account may change the news item: what is published or
 * scheduled only by who publishes.
 *
 * @param \Nata\ORM\Entity $entity News item.
 * @return bool
 */
    private function _canChange(Entity $entity): bool {
        return $this->_canPublish() || !($entity instanceof NewsItem && $entity->isPublishedOrScheduled());
    }

/**
 * Whether the action form (trash, restore) was posted.
 *
 * @return bool
 */
    private function _actionPosted(): bool {
        return $this->request->is('post') && $this->Form->get('News.NewsItem/Action')->isValid();
    }

/**
 * Names of accounts of the tenant: id => name.
 *
 * @param array<int, int> $ids Ids (0 is ignored).
 * @return array<int, string>
 */
    private function _userNames(array $ids): array {
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }
        $names = [];
        foreach (TableRegistry::get('Auth.Users')->find()->where(['Users.id IN' => $ids])->toArray() as $user) {
            $names[(int)$user->id] = (string)$user->name;
        }

        return $names;
    }

}
