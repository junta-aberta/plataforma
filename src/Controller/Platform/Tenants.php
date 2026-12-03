<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Platform;

use App\Core\Audit\AuditEntries;
use App\Core\Auth\Roles;
use App\Core\Features\Features;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantAdministration;
use App\Core\Tenancy\TenantCreator;
use App\Form\Platform\Tenant as TenantForm;
use InvalidArgumentException;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * The freguesias in the platform administration (/plataforma/freguesias):
 * list with search and filters, creation (with the modules and the first junta
 * admin), the page of each one (data, modules, management accounts, activity)
 * and the changes only the platform makes: identification, modules, invited
 * accounts and the state. Every access to the data of a freguesia goes through
 * TenantAdministration, which records it in the audit_log.
 */
class Tenants extends App {

/**
 * States of the filter of the list: value in the URL => label.
 *
 * @var array<string, string>
 */
    public const STATES = [
        '' => 'Todas',
        'ativas' => 'Ativas',
        'desativadas' => 'Desativadas',
        'sem-administrador' => 'Sem administrador da junta',
    ];

/**
 * List of the freguesias: search (name, domain, identifier, concelho) and
 * state, with the counts of modules and management accounts.
 *
 * @return void
 */
    public function index(): void {
        $this->_title('Freguesias');
        $search = trim((string)$this->request->query('q'));
        $state = (string)$this->request->query('estado');
        if (!isset(self::STATES[$state])) {
            $state = '';
        }
        $counts = TenantAdministration::counts($this->_authorization());

        $query = TableRegistry::get('Tenancy.Tenants')->find()->order(['Tenants.name' => 'ASC']);
        if ($search !== '') {
            $pattern = '%' . addcslashes($search, '%_\\') . '%';
            $query->andWhere(['OR' => [
                ['Tenants.name LIKE' => $pattern],
                ['Tenants.domain LIKE' => $pattern],
                ['Tenants.slug LIKE' => $pattern],
                ['Tenants.concelho LIKE' => $pattern],
            ]]);
        }
        if ($state === 'ativas') {
            $query->andWhere(['Tenants.active' => 1]);
        } elseif ($state === 'desativadas') {
            $query->andWhere(['Tenants.active' => 0]);
        } elseif ($state === 'sem-administrador') {
            $withAdmin = array_keys(array_filter($counts, fn (array $count) => $count['admins'] > 0));
            if ($withAdmin !== []) {
                $query->andWhere(['Tenants.id NOT IN' => $withAdmin]);
            }
        }
        $queryString = http_build_query(array_filter(['q' => $search, 'estado' => $state], fn (string $value) => $value !== ''));

        $this->set([
            'tenants' => $this->_paginateList($query, $queryString),
            'counts' => $counts,
            'feature_total' => count(Features::available()),
            'search' => $search,
            'state' => $state,
            'states' => self::STATES,
            'filtered' => $search !== '' || $state !== '',
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * New freguesia: identification, contacts, colours, modules and, optionally,
 * the first junta admin (invited by email).
 *
 * @return \Nata\Http\Response|null
 */
    public function add() {
        $this->_title('Nova freguesia');
        $form = $this->Form->get('Platform/Tenant', ['action' => '/plataforma/freguesias/nova', 'data' => [
            'primary_color' => '#2b363c',
            'secondary_color' => '#475164',
            'features' => array_keys(Features::available()),
        ]]);
        if (!$form->isValid()) {
            return null;
        }

        $adminName = trim((string)$form->data('admin_name'));
        $adminEmail = trim((string)$form->data('admin_email'));
        if ($adminName !== '' && $adminEmail === '') {
            $form->fieldError('admin_email', 'Indique o email do administrador, ou apague o nome para o convidar depois.');

            return null;
        }
        if ($adminEmail !== '' && $adminName === '') {
            $form->fieldError('admin_name', 'Indique o nome do administrador.');

            return null;
        }

        $data = [];
        foreach (['name', 'slug', 'domain', 'concelho', 'distrito', 'concelho_code', 'email', 'phone', 'address', 'primary_color', 'secondary_color'] as $field) {
            $value = trim((string)$form->data($field));
            if ($value !== '') {
                $data[$field] = $value;
            }
        }
        $features = array_values(array_intersect(array_map('strval', (array)$form->data('features')), array_keys(Features::available())));

        $authorization = $this->_authorization();
        try {
            $result = TenantCreator::create($data, $features, $authorization);
        } catch (InvalidArgumentException $exception) {
            $form->formError($exception->getMessage());

            return null;
        }
        $tenant = $result['tenant'];
        $messages = ['Freguesia criada.'];
        foreach ($result['warnings'] as $warning) {
            $messages[] = $warning;
        }
        if ($adminEmail !== '') {
            try {
                $invitation = TenantAdministration::inviteAccount($tenant, $adminName, $adminEmail, Roles::JUNTA_ADMIN, $authorization, $this->_admin);
                $messages[] = sprintf('%s recebeu um email para escolher a palavra-passe.', $invitation['user']->email);
            } catch (InvalidArgumentException $exception) {
                $messages[] = 'O convite ao administrador falhou: ' . $exception->getMessage();
            }
        }
        $this->_putFlash(implode(' ', $messages));

        return $this->_redirectTo('/plataforma/freguesias/' . $tenant->id);
    }

/**
 * Page of a freguesia: data, modules, management accounts and latest activity.
 *
 * @param string|null $id Id.
 * @return void
 */
    public function view($id = null): void {
        $tenant = $this->_tenant((int)$id);
        $this->_title($tenant->name);
        $details = TenantAdministration::details($tenant, $this->_authorization());
        $available = Features::available();
        $enabled = [];
        foreach ($details['features'] as $feature => $isEnabled) {
            if ($isEnabled) {
                $enabled[$feature] = $available[$feature];
            }
        }
        $hasAdmin = false;
        foreach ($details['accounts'] as $account) {
            if ($account['role'] === Roles::JUNTA_ADMIN && $account['active']) {
                $hasAdmin = true;
            }
        }

        $this->set([
            'tenant' => $tenant,
            'site_url' => TenantAdministration::siteUrl($tenant),
            'enabled_features' => $enabled,
            'feature_total' => count($available),
            'accounts' => $details['accounts'],
            'has_admin' => $hasAdmin,
            'activity' => AuditEntries::present(TenantAdministration::activity((int)$tenant->id, 8)),
            'flash' => $this->_takeFlash(),
        ]);
    }

/**
 * Identification of a freguesia (name, domain, identifier, concelho,
 * distrito, INE code).
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function edit($id = null) {
        $tenant = $this->_tenant((int)$id);
        $this->_title('Editar ' . $tenant->name);
        $data = [];
        foreach (TenantAdministration::PLATFORM_FIELDS as $field) {
            $data[$field] = (string)$tenant->get($field);
        }
        $form = $this->Form->get('Platform/Tenant', ['action' => '/plataforma/freguesias/' . $tenant->id . '/editar', 'data' => $data]);
        foreach (TenantForm::CREATION_FIELDS as $field) {
            $form->elements()->remove($field);
        }
        $this->set('tenant', $tenant);
        if (!$form->isValid()) {
            return null;
        }

        $changes = [];
        foreach (TenantAdministration::PLATFORM_FIELDS as $field) {
            $changes[$field] = (string)$form->data($field);
        }
        try {
            TenantAdministration::update($tenant, $changes, $this->_authorization());
        } catch (InvalidArgumentException $exception) {
            $form->formError($exception->getMessage());

            return null;
        }
        $this->_putFlash('Dados guardados.');

        return $this->_redirectTo('/plataforma/freguesias/' . $tenant->id);
    }

/**
 * Modules of a freguesia.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function features($id = null) {
        $tenant = $this->_tenant((int)$id);
        $this->_title('Módulos de ' . $tenant->name);
        $current = TenantAdministration::details($tenant, $this->_authorization())['features'];
        $form = $this->Form->get('Platform/Features', ['action' => '/plataforma/freguesias/' . $tenant->id . '/modulos', 'data' => [
            'features' => array_keys(array_filter($current)),
        ]]);
        $this->set('tenant', $tenant);
        if (!$form->isValid()) {
            return null;
        }

        try {
            $changes = TenantAdministration::setFeatures($tenant, array_map('strval', (array)$form->data('features')), $this->_authorization());
        } catch (InvalidArgumentException $exception) {
            $form->formError($exception->getMessage());

            return null;
        }
        $description = TenantAdministration::describeFeatureChanges($changes);
        $this->_putFlash($description === '' ? 'Os módulos ficaram como estavam.' : 'Módulos guardados. ' . $description);

        return $this->_redirectTo('/plataforma/freguesias/' . $tenant->id);
    }

/**
 * Invites a management account (by omission, the junta admin): the person gets
 * the link to set the password, sent by the freguesia.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function invite($id = null) {
        $tenant = $this->_tenant((int)$id);
        $this->_title('Convidar uma conta de gestão');
        $form = $this->Form->get('User/Staff', ['action' => '/plataforma/freguesias/' . $tenant->id . '/contas/nova', 'data' => ['role' => Roles::JUNTA_ADMIN]]);
        // Sensitive permissions are given by the junta admin, never by the platform.
        $form->elements()->remove('permissions');
        $form->elements()->remove('active');
        $this->set('tenant', $tenant);
        if (!$form->isValid()) {
            return null;
        }

        try {
            $result = TenantAdministration::inviteAccount($tenant, (string)$form->data('name'), (string)$form->data('email'), (string)$form->data('role'), $this->_authorization(), $this->_admin);
        } catch (InvalidArgumentException $exception) {
            $form->formError($exception->getMessage());

            return null;
        }
        $this->_putFlash($result['existing']
            ? sprintf('%s já tinha conta no site da freguesia: passou a ter acesso à gestão e foi avisado por email.', $result['user']->email)
            : sprintf('Convite enviado. %s recebeu um email para escolher a palavra-passe.', $result['user']->email));

        return $this->_redirectTo('/plataforma/freguesias/' . $tenant->id);
    }

/**
 * Activates or deactivates a freguesia: GET shows what it means, POST (with
 * the CSRF token) does it.
 *
 * @param string|null $id Id.
 * @return \Nata\Http\Response|null
 */
    public function state($id = null) {
        $tenant = $this->_tenant((int)$id);
        $this->_title(($tenant->active ? 'Desativar ' : 'Ativar ') . $tenant->name);
        if (!$this->request->is('post')) {
            $this->set(['tenant' => $tenant, 'site_url' => TenantAdministration::siteUrl($tenant)]);

            return null;
        }

        $active = !$tenant->active;
        TenantAdministration::setActive($tenant, $active, $this->_authorization());
        $this->_putFlash($active ? 'Freguesia ativada: o site e a gestão voltaram a funcionar.' : 'Freguesia desativada: o site e a gestão deixaram de responder. Os dados ficam guardados.');

        return $this->_redirectTo('/plataforma/freguesias/' . $tenant->id);
    }

/**
 * A freguesia by id.
 *
 * @param int $id Id.
 * @return \App\Core\Tenancy\Model\Entity\Tenant
 * @throws \NotFoundException Unknown id.
 */
    private function _tenant(int $id): Tenant {
        $tenant = TableRegistry::get('Tenancy.Tenants')->find()->where(['Tenants.id' => $id])->first();
        if (!$tenant instanceof Tenant) {
            throw new NotFoundException('Freguesia não encontrada.');
        }

        return $tenant;
    }

}
