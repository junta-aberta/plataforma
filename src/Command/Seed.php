<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Auth\Email;
use App\Core\Auth\GlobalAuthorization;
use App\Core\Auth\PasswordSetup;
use App\Core\Auth\Permissions;
use App\Core\Auth\Roles;
use App\Core\Content\Sequence;
use App\Core\Features\Features;
use App\Core\Files\FileStorage;
use App\Core\Files\Photos;
use App\Core\Files\ResponsiveImages;
use App\Core\Imports\ImportJobs;
use App\Core\Inbox\Inbox;
use App\Core\Inbox\Model\Table\InboxEvents;
use App\Core\Inbox\Model\Table\InboxItems;
use App\Core\Tenancy\DemoReset;
use App\Core\Tenancy\Model\Entity\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantCreator;
use App\Core\Tenancy\TenantRunner;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * Creates a demo tenant from a seed.json file.
 *
 * By default, seeds/vale-exemplo/seed.json (fictional freguesia, versioned).
 * Private demo tenants live in seeds/private/<name>/seed.json, outside git:
 * no real names, coats of arms or data in the repository.
 *
 * Besides the tenant: `coat_of_arms` (file), `cover` {file (like a `public_file`: `assets/…`
 * is seeds/assets/), alt, focus_x, focus_y} (the cover photo, shown by the style "photo" of
 * tenant.site_theme), `special_days` (the junta's: {date, label, hours}, the date relative
 * like the content's, "@+2 weekdays", hours [] for a closure), `users` (accounts without a password, with roles and
 * module permissions "module/permission"; the command prints the link to set
 * each password), `feature_config` (feature => config, e.g. the signatory of
 * the documents of the services) and `content` (type => records; a record's `user_email` becomes
 * the `user_id` of that account; a record's `file` {path, category}, relative to
 * the seed's folder, is stored as a private file and becomes its `file_id`; a `public_file`
 * {path, category, column} is stored as a public file, its path in `column`; an issue, a contact message or an appointment without `token_hash` gets a random one; a correspondence entry without `number` gets the next of its direction and year; a dog licence without `number` gets its end (a year after `valid_from`) and the next number of that year; an office term's `members`
 * are the members of its orgaos; a record's `children` are rows of other
 * tables that point at it (_saveChildren()); a service's `fields` are the questions of its
 * form; a service request's `service_slug` becomes its `service_id`; a news item's `category_slug` becomes its
 * `category_id` (the news_categories come first) and `author_email` its `author_id`; a record's `inbox` {type, reference, title,
 * name, email, status, response, ...} puts it in the inbox, without emails).
 */
class Seed extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Cria uma freguesia de demonstração a partir de um seed.json (por omissão, Vale Exemplo).';

/**
 * Category of the photos of each content type (as the management stores them).
 *
 * @var array<string, string>
 */
    private const PHOTO_CATEGORIES = [
        'news_items' => 'news',
        'highlights' => 'highlights',
        'giveaway_items' => 'giveaways',
        'inventory_items' => 'inventory',
        'gallery_albums' => 'gallery',
        'activity_entries' => 'activity',
        'places' => 'places',
        'associations' => 'associations',
        'personalities' => 'personalities',
    ];

/**
 * Table of each content type of the seed.
 *
 * @var array<string, string>
 */
    private const CONTENT_TABLES = [
        'news_categories' => 'News.NewsCategories',
        'news_items' => 'News.NewsItems',
        'notices' => 'Notices.Notices',
        'events' => 'Events.Events',
        'pages' => 'Pages.Pages',
        'issues' => 'Issues.Issues',
        'services' => 'Services.Services',
        'service_requests' => 'Services.ServiceRequests',
        'documents' => 'Documents.Documents',
        'office_terms' => 'Orgaos.OfficeTerms',
        'contact_requests' => 'Requests.ContactRequests',
        'directory_entries' => 'Directory.DirectoryEntries',
        'highlights' => 'Highlights.Highlights',
        'streets' => 'Streets.Streets',
        'cemeteries' => 'Cemetery.Cemeteries',
        'markets' => 'Markets.Markets',
        'allotment_gardens' => 'Allotments.AllotmentGardens',
        'giveaway_items' => 'Giveaways.GiveawayItems',
        'gallery_albums' => 'Gallery.GalleryAlbums',
        'pharmacies' => 'Pharmacies.Pharmacies',
        'inventory_items' => 'Inventory.InventoryItems',
        'outages' => 'Outages.Outages',
        'meetings' => 'Meetings.Meetings',
        'appointments' => 'Appointments.Appointments',
        'correspondence_entries' => 'Correspondence.CorrespondenceEntries',
        'acao_social_households' => 'AcaoSocial.AcaoSocialHouseholds',
        'recruitment_procedures' => 'Recruitment.RecruitmentProcedures',
        'places' => 'Places.Places',
        'associations' => 'Associations.Associations',
        'personalities' => 'Personalities.Personalities',
        'census_figures' => 'Census.CensusFigures',
        'dog_licences' => 'DogLicences.DogLicences',
        'citizen_spaces' => 'CitizenSpace.CitizenSpaces',
        'activity_entries' => 'Activity.ActivityEntries',
    ];

/**
 * Creates the tenant, the coat of arms, the features and the sample content.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $file = (string)($args->getArgument('file') ?: ROOT . 'seeds' . DS . 'vale-exemplo' . DS . 'seed.json');
        if (!is_file($file)) {
            $io->err('Ficheiro inexistente: ' . $file);

            return Command::CODE_ERROR;
        }
        $seed = json_decode((string)file_get_contents($file), true);
        if (!is_array($seed) || !isset($seed['tenant']['slug'])) {
            $io->err('seed.json inválido: falta tenant.slug.');

            return Command::CODE_ERROR;
        }

        if ($args->getOption('domain')) {
            $seed['tenant']['domain'] = (string)$args->getOption('domain');
        }
        $existing = TableRegistry::get('Tenancy.Tenants')->find()->where(['Tenants.slug' => $seed['tenant']['slug']])->first();
        if ($existing !== null && !$args->getOption('replace')) {
            $io->out(sprintf('A freguesia "%s" já existe: nada a fazer (--replace repõe uma freguesia de demonstração).', $seed['tenant']['slug']));

            return Command::CODE_SUCCESS;
        }
        if ($existing !== null && !$existing->demo) {
            $io->err(sprintf('A freguesia "%s" não é de demonstração: o --replace só repõe freguesias de demonstração.', $seed['tenant']['slug']));

            return Command::CODE_ERROR;
        }

        $features = ($seed['features'] ?? 'all') === 'all' ? array_keys(Features::available()) : (array)$seed['features'];
        $authorization = GlobalAuthorization::forConsole($this);
        // One transaction for the wipe and the new content: a failure halfway (a file that
        // cannot be written, a bad record) leaves the demonstration as it was, never empty.
        // The files are outside it: the old ones go after the commit, the new ones of a
        // failed run are removed.
        $connection = DemoReset::connection();
        $filesBefore = $existing !== null ? DemoReset::files((int)$existing->id) : [];
        $tenant = null;
        $connection->beginTransaction();
        try {
            $keptAccounts = [];
            if ($existing !== null) {
                // The accounts survive the reset with their id and the password already
                // set: whoever is logged in stays logged in (the session keeps the id),
                // and the presenter keeps the password.
                $keptAccounts = TenantRunner::run($existing, function () {
                    $accounts = [];
                    foreach (TableRegistry::get('Auth.Users')->find()->select(['Users.id', 'Users.email', 'Users.password_hash']) as $user) {
                        $accounts[(string)$user->email] = ['id' => (int)$user->id, 'password_hash' => $user->password_hash !== null ? (string)$user->password_hash : null];
                    }

                    return $accounts;
                });
                DemoReset::wipe($existing, $authorization);
                $created = TenantCreator::replaceDemo($existing, $seed['tenant'], $features, $authorization);
            } else {
                $created = TenantCreator::create($seed['tenant'], $features, $authorization);
            }
            $tenant = $created['tenant'];
            if (!empty($seed['coat_of_arms'])) {
                TenantCreator::setCoatOfArms($tenant, dirname($file) . DS . basename((string)$seed['coat_of_arms']));
            }
            if (!empty($seed['cover']['file'])) {
                $cover = (array)$seed['cover'];
                TenantCreator::setCover($tenant, self::seedFile(dirname($file), (string)$cover['file']), isset($cover['alt']) ? (string)$cover['alt'] : null, (int)($cover['focus_x'] ?? 50), (int)($cover['focus_y'] ?? 50));
            }
            [$links, $counts] = TenantRunner::run($tenant, function () use ($seed, $file, $keptAccounts) {
                $links = $this->_createUsers((array)($seed['users'] ?? []), $keptAccounts);
                $this->_createSpecialDays(TenantContext::current(), (array)($seed['special_days'] ?? []));
                foreach ((array)($seed['feature_config'] ?? []) as $feature => $config) {
                    Features::set((string)$feature, Features::enabled((string)$feature), (array)$config);
                }

                return [$links, $this->_createContent((array)($seed['content'] ?? []), dirname($file))];
            });
            $connection->commit();
        } catch (Throwable $throwable) {
            $connection->rollBack();
            $tenantId = $existing !== null ? (int)$existing->id : ($tenant !== null ? (int)$tenant->id : 0);
            if ($tenantId > 0) {
                DemoReset::deleteFiles($tenantId, array_diff(DemoReset::files($tenantId), $filesBefore));
            }
            $message = $throwable instanceof InvalidArgumentException ? $throwable->getMessage() : 'Falhou: ' . $throwable->getMessage();
            $io->err($message . ($existing !== null ? ' A demonstração ficou como estava.' : ''));

            return Command::CODE_ERROR;
        }
        foreach (DemoReset::deleteFiles((int)$tenant->id, $filesBefore) as $file) {
            $io->warning('Não foi possível apagar o ficheiro antigo ' . $file . ' (permissões?).');
        }

        $io->out(sprintf('%s: %s (%s), id %d.', $existing !== null ? 'Reposta' : 'Criada', $tenant->name, $tenant->domain, $tenant->id));
        foreach ($counts as $type => $count) {
            $io->out(sprintf('  %s: %d', $type, $count));
        }
        foreach ($links as $email => $token) {
            $io->out(sprintf('  Conta %s: https://%s/definir-palavra-passe/%s', $email, $tenant->domain, $token));
        }
        foreach ($created['warnings'] as $warning) {
            $io->warning('Cores: ' . $warning);
        }
        // The imports a fresh tenant needs at once (ImportJobs, $afterSeed), after the
        // commit: a failure never undoes the seed, it waits for imports_run.
        foreach (TenantRunner::run($tenant, fn () => ImportJobs::runForCurrentTenant(true)) as $name => $result) {
            if ($result['error'] !== null) {
                $io->warning(sprintf('Importação %s falhou: %s', $name, $result['error']->getMessage()));
            } elseif ($result['summary'] !== null) {
                $io->out(sprintf('  Importação %s: %s', $name, $result['summary']));
            }
        }

        return Command::CODE_SUCCESS;
    }

/**
 * Creates the accounts of the seed (without a password) with their roles and
 * module permissions, in the current tenant.
 *
 * @param array $users List of {email, name, role, permissions}.
 * @param array<string, array{id: int, password_hash: string|null}> $keptAccounts Email => id and
 *   password hash kept from before a --replace: the account is created again with the same id.
 * @return array<string, string> Email => token of the link to set the password (accounts still without one).
 */
    private function _createUsers(array $users, array $keptAccounts = []): array {
        $actor = Actor::console($this);
        $links = [];
        $developmentPassword = self::developmentPassword();
        foreach ($users as $definition) {
            $email = Email::normalize((string)($definition['email'] ?? ''));
            $account = ['email' => $email, 'name' => (string)$definition['name'], 'active' => 1];
            if (isset($keptAccounts[$email])) {
                $account['id'] = $keptAccounts[$email]['id'];
            }
            $keptPassword = $keptAccounts[$email]['password_hash'] ?? null;
            if ($keptPassword !== null) {
                $account['password_hash'] = $keptPassword;
            } elseif ($developmentPassword !== null) {
                $account['password_hash'] = password_hash($developmentPassword, PASSWORD_DEFAULT);
            }
            $user = TableRegistry::get('Auth.Users')->save($account);
            AuditLogger::event('auth.account_created', $actor, TenantContext::id(), 'Account created by the seed', ['user_id' => (int)$user->id]);
            foreach ((array)($definition['role'] ?? Roles::FREGUES) as $role) {
                Roles::assign((int)$user->id, (string)$role, $actor);
            }
            foreach ((array)($definition['permissions'] ?? []) as $permission) {
                [$module, $name] = explode('/', (string)$permission, 2) + [1 => ''];
                Permissions::grant((int)$user->id, $module, $name, $actor);
            }
            if ($keptPassword === null) {
                $links[$email] = PasswordSetup::createToken((int)$user->id, $actor);
            }
        }

        return $links;
    }

/**
 * Password of the sample accounts in development: DEV_PASSWORD of the .env,
 * only when APP_ENV is local (so that a browser without a screen can log in,
 * bin/dev-server.php). Anywhere else the accounts get only the link to set
 * their password.
 *
 * @return string|null
 */
    public static function developmentPassword(): ?string {
        $password = (string)env('DEV_PASSWORD', '');
        if (env('APP_ENV') !== 'local' || strlen($password) < 12) {
            return null;
        }

        return $password;
    }

/**
 * The junta's special days of the seed: a date relative to the moment of the
 * seed ("@+2 weekdays", Lisbon time) keeps the notice on the home page.
 *
 * @param \App\Core\Tenancy\Model\Entity\Tenant $tenant Tenant.
 * @param array<int, array{date: string, label: string, hours?: array}> $days Special days.
 * @return void
 * @throws \InvalidArgumentException A date that is not a date, or no label.
 */
    private function _createSpecialDays(Tenant $tenant, array $days): void {
        $hours = $tenant->openingHours();
        foreach ($days as $day) {
            $date = (string)($day['date'] ?? '');
            $label = trim((string)($day['label'] ?? ''));
            if ($label === '') {
                throw new InvalidArgumentException('Seed: a special day without a label.');
            }
            try {
                $date = (new DateTimeImmutable(ltrim($date, '@'), new DateTimeZone('Europe/Lisbon')))->format('Y-m-d');
            } catch (Exception $exception) {
                throw new InvalidArgumentException(sprintf('Seed: invalid special day date %s.', $date));
            }
            $hours->saveSpecialDay($date, $label, (array)($day['hours'] ?? []));
        }
    }
/**
 * Dates relative to the moment of the seed, so that a demonstration never goes
 * stale: a value "@+3 days 09:00" (any expression of DateTimeImmutable, in
 * Lisbon time) of a date column (a key ending in _at, _from, _until or _on)
 * becomes that moment in UTC, as the columns store it. Reseeding
 * (or a nightly reseed of the demonstration) moves every date along.
 *
 * @param array $record Record of the seed.
 * @return array The record with its dates resolved.
 * @throws \InvalidArgumentException An expression that is not a date.
 */
    public static function resolveDates(array $record): array {
        foreach ($record as $key => $value) {
            // Only the date columns (published_at, occurs_from, ...): a title may start with "@".
            if (!is_string($value) || !str_starts_with($value, '@') || preg_match('/_(at|from|until|on)$/', (string)$key) !== 1) {
                continue;
            }
            try {
                $date = new DateTimeImmutable(substr($value, 1), new DateTimeZone('Europe/Lisbon'));
            } catch (Exception $exception) {
                throw new InvalidArgumentException(sprintf('Seed: invalid relative date %s in %s.', $value, $key));
            }
            $record[$key] = $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        }

        return $record;
    }

/**
 * A file named by a seed: in the folder of the seed, or "assets/…" in the
 * shared images of the seeds (seeds/assets/, with their origin and licence in
 * seeds/assets/ORIGEM.md). Never outside those folders.
 *
 * @param string $baseDir Folder of the seed.
 * @param string $name Name in the seed.
 * @return string Absolute path.
 * @throws \InvalidArgumentException Missing file, or a name outside the folders.
 */
    public static function seedFile(string $baseDir, string $name): string {
        $relative = str_replace(['..', '/'], ['', DS], $name);
        $path = str_starts_with($name, 'assets/')
            ? dirname($baseDir) . DS . $relative
            : $baseDir . DS . $relative;
        if (!is_file($path)) {
            throw new InvalidArgumentException(sprintf('Seed: missing file %s.', $name));
        }

        return $path;
    }

/**
 * Creates the sample content in the current tenant.
 *
 * @param array $content Type => list of records.
 * @param string $baseDir Folder of the seed (the records' files are relative to it).
 * @return array<string, int> Records created per type.
 * @throws \InvalidArgumentException Unknown content type or missing file.
 */
    private function _createContent(array $content, string $baseDir): array {
        $counts = [];
        foreach ($content as $type => $records) {
            if (!isset(self::CONTENT_TABLES[$type])) {
                throw new InvalidArgumentException(sprintf('Unknown content type in the seed: %s', $type));
            }
            $table = TableRegistry::get(self::CONTENT_TABLES[$type]);
            $counts[$type] = 0;
            foreach ((array)$records as $record) {
                $record = self::resolveDates((array)$record);
                if (isset($record['user_email'])) {
                    $user = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => Email::normalize((string)$record['user_email'])])->first();
                    if ($user === null) {
                        throw new InvalidArgumentException(sprintf('Seed: no account %s for a %s record.', $record['user_email'], $type));
                    }
                    $record['user_id'] = (int)$user->id;
                    unset($record['user_email']);
                }
                $record = self::_storeFile($record, $baseDir);
                if (isset($record['public_file'])) {
                    $path = self::seedFile($baseDir, (string)$record['public_file']['path']);
                    $column = (string)$record['public_file']['column'];
                    $record[$column] = (string)FileStorage::storePublic($path, basename($path), (string)$record['public_file']['category'])->path;
                    unset($record['public_file']);
                }
                if (array_key_exists('street_point', $record)) {
                    $record = self::_streetPoint($record);
                }
                if (in_array($type, ['issues', 'contact_requests', 'appointments'], true) && !isset($record['token_hash'])) {
                    $record['token_hash'] = hash('sha256', random_bytes(32));
                }
                if ($type === 'correspondence_entries' && !isset($record['number'])) {
                    $record['year'] = (int)substr((string)$record['entry_on'], 0, 4);
                    $record['number'] = Sequence::next($table, 'number', ['CorrespondenceEntries.direction' => (string)$record['direction'], 'CorrespondenceEntries.year' => $record['year']]);
                }
                if ($type === 'dog_licences' && !isset($record['number'])) {
                    $record['valid_from'] = substr((string)$record['valid_from'], 0, 10);
                    $record['valid_until'] = (new DateTimeImmutable($record['valid_from']))->modify('+1 year -1 day')->format('Y-m-d');
                    $record['year'] = (int)substr($record['valid_from'], 0, 4);
                    $record['number'] = Sequence::next($table, 'number', ['DogLicences.year' => $record['year']]);
                }
                if (isset($record['author_email'])) {
                    $author = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => Email::normalize((string)$record['author_email'])])->first();
                    if ($author === null) {
                        throw new InvalidArgumentException(sprintf('Seed: no account %s for a %s record.', $record['author_email'], $type));
                    }
                    $record['author_id'] = (int)$author->id;
                    unset($record['author_email']);
                }
                if (isset($record['category_slug'])) {
                    $category = TableRegistry::get('News.NewsCategories')->find()->where(['NewsCategories.slug' => (string)$record['category_slug']])->first();
                    if ($category === null) {
                        throw new InvalidArgumentException(sprintf('Seed: no news category %s for a %s record.', $record['category_slug'], $type));
                    }
                    $record['category_id'] = (int)$category->id;
                    unset($record['category_slug']);
                }
                if (isset($record['service_slug'])) {
                    $service = TableRegistry::get('Services.Services')->find()->where(['Services.slug' => (string)$record['service_slug']])->first();
                    if ($service === null) {
                        throw new InvalidArgumentException(sprintf('Seed: no service %s for a %s record.', $record['service_slug'], $type));
                    }
                    $record['service_id'] = (int)$service->id;
                    unset($record['service_slug']);
                }
                // The members of an office term are rows of their own; in other
                // records (the household of the acao social) a column.
                $members = $type === 'office_terms' ? (array)($record['members'] ?? []) : [];
                if ($type === 'office_terms') {
                    unset($record['members']);
                }
                $fields = (array)($record['fields'] ?? []);
                $inbox = isset($record['inbox']) ? (array)$record['inbox'] : null;
                $children = (array)($record['children'] ?? []);
                $photos = (array)($record['photos'] ?? []);
                unset($record['fields'], $record['inbox'], $record['children'], $record['photos']);
                $saved = $table->save($record);
                $this->_seedPhotos($saved, $photos, $baseDir, self::PHOTO_CATEGORIES[$type] ?? $type);
                $this->_saveChildren($children, (int)$saved->id, $baseDir);
                foreach (array_values($fields) as $position => $field) {
                    TableRegistry::get('Services.ServiceFields')->save(['service_id' => (int)$saved->id, 'position' => $position + 1] + (array)$field);
                }
                if ($inbox !== null) {
                    $this->_openInboxItem($inbox, (int)$saved->id);
                }
                foreach ($members as $member) {
                    TableRegistry::get('Orgaos.OrgaoMembers')->save(['office_term_id' => (int)$saved->id] + (array)$member);
                }
                $counts[$type]++;
            }
        }

        return $counts;
    }

/**
 * The photos of a seeded content (App\Core\Files\Photos): `photos` is a list
 * of `{path, description}` (path as `assets/<file>`), the first one the cover.
 * Each is stored as a public file of the record, with its copies in several
 * widths and its size.
 *
 * @param \Nata\ORM\Entity $record Saved record.
 * @param array $photos Photos of the seed.
 * @param string $baseDir Folder of the seed.
 * @param string $category Category of the files (as the management stores them).
 * @return void
 */
    private function _seedPhotos(Entity $record, array $photos, string $baseDir, string $category): void {
        foreach (array_values($photos) as $position => $photo) {
            $path = self::seedFile($baseDir, (string)$photo['path']);
            $description = trim((string)($photo['description'] ?? ''));
            $file = FileStorage::storePublic($path, basename($path), $category, null, [
                'attachedTo' => $record,
                'association' => Photos::ASSOCIATION,
                'featured' => $position === 0,
                'position' => $position,
                'description' => $description !== '' ? $description : null,
            ]);
            $size = ResponsiveImages::generate((string)$file->path);
            if ($size !== null) {
                TableRegistry::get('Files.Files')->save($file->set(['width' => $size['width'], 'height' => $size['height']]));
            }
        }
    }

/**
 * Rows that belong to a seed record (the plots of a cemetery, the
 * concessions of a plot...): `children` is a list of {table (Plugin.Table),
 * foreign_key (the column that points at the parent), rows}; each row can
 * have its own `children` and its `inbox` (as a record's: the applications
 * of a market or a garden), and `refs` {column: {table, where}} for a row
 * saved before it (the plot of an application, by its code); a row with an
 * empty `token_hash` gets a random one, and a `file` is stored as a record's
 * (the minutes of a meeting). Relative dates work as in the records.
 *
 * @param array $children Groups of child rows.
 * @param int $parentId Id of the parent row.
 * @param string $baseDir Folder of the seed (for the files).
 * @return void
 * @throws \InvalidArgumentException A group without table, foreign key or rows.
 */
    private function _saveChildren(array $children, int $parentId, string $baseDir): void {
        foreach ($children as $group) {
            $group = (array)$group;
            if (empty($group['table']) || empty($group['foreign_key']) || !isset($group['rows'])) {
                throw new InvalidArgumentException('Seed: children need table, foreign_key and rows.');
            }
            $table = TableRegistry::get((string)$group['table']);
            foreach ((array)$group['rows'] as $row) {
                $row = self::resolveDates((array)$row);
                $grandChildren = (array)($row['children'] ?? []);
                $inbox = isset($row['inbox']) ? (array)$row['inbox'] : null;
                foreach ((array)($row['refs'] ?? []) as $column => $reference) {
                    $row[$column] = $this->_referencedId((string)$column, (array)$reference);
                }
                unset($row['children'], $row['inbox'], $row['refs']);
                if (array_key_exists('token_hash', $row) && empty($row['token_hash'])) {
                    $row['token_hash'] = hash('sha256', random_bytes(32));
                }
                $row = self::_storeFile($row, $baseDir);
                $saved = $table->save([(string)$group['foreign_key'] => $parentId] + $row);
                $this->_saveChildren($grandChildren, (int)$saved->id, $baseDir);
                if ($inbox !== null) {
                    $this->_openInboxItem($inbox, (int)$saved->id);
                }
            }
        }
    }

/**
 * A point of the freguesia's map for a record (`street_point`: n), without
 * real coordinates in the seed: the middle point of the n-th street of the
 * map (by name; the count wraps around), in `latitude` and `longitude`.
 * Without a map (a demo seeded before `freguesia_map`), no point: the next
 * seed with --replace, which keeps the map, gives them.
 *
 * @param array $record Record.
 * @return array The record without `street_point`.
 */
    private static function _streetPoint(array $record): array {
        $index = (int)$record['street_point'];
        unset($record['street_point']);
        $streets = TableRegistry::get('Streets.StreetLines');
        $count = $streets->find()->count();
        if ($count === 0) {
            return $record;
        }
        $street = $streets->find()->order(['StreetLines.name' => 'ASC', 'StreetLines.id' => 'ASC'])->offset($index % $count)->limit(1)->first();
        $points = is_array($street->points) ? $street->points : (array)json_decode((string)$street->points, true);
        if ($points === []) {
            return $record;
        }
        [$longitude, $latitude] = array_values($points)[intdiv(count($points), 2)];
        $record['latitude'] = round((float)$latitude, 6);
        $record['longitude'] = round((float)$longitude, 6);

        return $record;
    }

/**
 * Stores the private file of a seed row (`file`: {path, category}, relative
 * to the seed's folder) and puts its id in `file_id`.
 *
 * @param array $row Record or child row.
 * @param string $baseDir Folder of the seed.
 * @return array The row, with `file_id` instead of `file`.
 * @throws \InvalidArgumentException The file does not exist.
 */
    private static function _storeFile(array $row, string $baseDir): array {
        if (!isset($row['file'])) {
            return $row;
        }
        $path = $baseDir . DS . str_replace(['..', '/'], ['', DS], (string)$row['file']['path']);
        if (!is_file($path)) {
            throw new InvalidArgumentException(sprintf('Seed: missing file %s.', $row['file']['path']));
        }
        $row['file_id'] = (int)FileStorage::storePrivate($path, basename($path), (string)$row['file']['category'])->id;
        unset($row['file']);

        return $row;
    }

/**
 * The id of a row saved before, for a column of a child row.
 *
 * @param string $column Column being filled (for the error).
 * @param array $reference {table (Plugin.Table), where (column => value)}.
 * @return int
 * @throws \InvalidArgumentException An incomplete reference, or no such row.
 */
    private function _referencedId(string $column, array $reference): int {
        if (empty($reference['table']) || empty($reference['where'])) {
            throw new InvalidArgumentException(sprintf('Seed: the reference of %s needs table and where.', $column));
        }
        $table = TableRegistry::get((string)$reference['table']);
        $conditions = [];
        foreach ((array)$reference['where'] as $field => $value) {
            $conditions[$table->alias() . '.' . $field] = $value;
        }
        $row = $table->find()->where($conditions)->first();
        if ($row === null) {
            throw new InvalidArgumentException(sprintf('Seed: no %s row for %s.', $reference['table'], $column));
        }

        return (int)$row->id;
    }

/**
 * Puts a seed record in the inbox with its status, its answer and its
 * history (no email: it is sample data). The answer and the internal notes
 * become entries of the history.
 *
 * @param array $inbox type, reference, title, name, email and, optionally,
 *   user_email, assignee_email (an account of the seed), follow_path ({id}: the row's id),
 *   permission, status, response, internal_notes, external_reference, due_on, closed_at and
 *   received_at (the date it arrived); the dates can be relative ("@-2 days 10:00").
 * @param int $sourceId The module's row.
 * @return void
 */
    private function _openInboxItem(array $inbox, int $sourceId): void {
        $inbox = self::resolveDates($inbox);
        if (isset($inbox['due_on'])) {
            // A date column: the local day ("@+1 day 12:00"), not the UTC one.
            $inbox['due_on'] = substr((string)$inbox['due_on'], 0, 10);
        }
        foreach (['user_email' => 'user_id', 'assignee_email' => 'assignee_id'] as $emailKey => $idKey) {
            if (isset($inbox[$emailKey])) {
                $user = TableRegistry::get('Auth.Users')->find()->where(['Users.email' => Email::normalize((string)$inbox[$emailKey])])->first();
                $inbox[$idKey] = $user === null ? null : (int)$user->id;
            }
        }
        if (isset($inbox['follow_path'])) {
            $inbox['follow_path'] = str_replace('{id}', (string)$sourceId, (string)$inbox['follow_path']);
        }
        $item = Inbox::open((string)$inbox['type'], $sourceId, $inbox);
        $item->set(array_intersect_key($inbox, array_flip(['status', 'assignee_id', 'response', 'external_reference', 'due_on', 'closed_at'])));
        $inboxItems = TableRegistry::get('Inbox.InboxItems');
        $inboxItems->save($item);
        if (isset($inbox['received_at'])) {
            // save() always writes its own `created`.
            $inboxItems->updateAll(['created' => $inbox['received_at']], ['id' => (int)$item->id]);
        }
        $this->_seedHistory($item, $inbox);
    }

/**
 * The history of a seed request, as the junta would have made it: the
 * assignee took it, wrote the note, sent the answer and changed the status,
 * an hour apart after it arrived (never after it closed nor in the future; a
 * closed request's last change is at its closing).
 *
 * @param \Nata\ORM\Entity $item Request of the inbox.
 * @param array $inbox Its seed data (resolved dates).
 * @return void
 */
    private function _seedHistory(Entity $item, array $inbox): void {
        $assigneeId = isset($inbox['assignee_id']) ? (int)$inbox['assignee_id'] : null;
        $entries = [];
        if ($assigneeId) {
            $entries[] = ['kind' => InboxEvents::ASSIGNEE, 'assignee_id' => $assigneeId];
        }
        if (!empty($inbox['internal_notes'])) {
            $entries[] = ['kind' => InboxEvents::NOTE, 'body' => (string)$inbox['internal_notes']];
        }
        if (!empty($inbox['response'])) {
            $entries[] = ['kind' => InboxEvents::MESSAGE, 'body' => (string)$inbox['response'], 'emailed' => 1];
        }
        $status = (string)($inbox['status'] ?? InboxItems::NEW);
        if ($status !== InboxItems::NEW) {
            $entries[] = ['kind' => InboxEvents::STATUS, 'status' => $status, 'emailed' => 1];
        }
        if ($entries === []) {
            return;
        }

        $utc = new DateTimeZone('UTC');
        $received = new DateTimeImmutable((string)($inbox['received_at'] ?? 'now'), $utc);
        $latest = new DateTimeImmutable(isset($inbox['closed_at']) ? (string)$inbox['closed_at'] : 'now', $utc);
        $events = TableRegistry::get('Inbox.InboxEvents');
        $last = count($entries) - 1;
        foreach ($entries as $index => $entry) {
            $at = $received->modify(sprintf('+%d hours', $index + 1));
            if ($at > $latest || ($index === $last && isset($inbox['closed_at']))) {
                // A closed request: its last change is the closing.
                $at = $latest;
            }
            $event = $events->save($entry + ['inbox_item_id' => (int)$item->id, 'user_id' => $assigneeId]);
            $events->updateAll(['created' => $at->format('Y-m-d H:i:s')], ['id' => (int)$event->id]);
        }
    }

/**
 * Command arguments.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addArgument('file', [
            'help' => 'Caminho do seed.json (por omissão seeds/vale-exemplo/seed.json).',
            'required' => false,
        ]);
        $optionParser->addOptions([
            'domain' => ['help' => 'Domínio da freguesia, em vez do que está no seed (ex.: demo.junta-aberta.pt).'],
            'replace' => [
                'help' => 'Se a freguesia já existir e for de demonstração, apaga o conteúdo e cria-o de novo (datas atualizadas). Recusa as outras freguesias.',
                'boolean' => true,
                'default' => false,
            ],
        ]);

        return $optionParser;
    }

}
