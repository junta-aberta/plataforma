<?php
/**
 * Junta Aberta: application configuration.
 *
 * Per-environment values come from .env (see .env.example). Everything specific
 * to a tenant is in the database (tenants, tenant_features), never here.
 *
 * @license EUPL-1.2
 */

use App\Core\Files\FileStorage;
use App\Core\Navigation\PublicMenu;
use App\Core\Notify\Notifications;
use App\Core\Portability\DataExports;
use App\Core\Privacy\PrivacyNotices;
use App\Core\Retention\RetentionJobs;
use App\Core\Scheduler\ScheduledJobs;
use App\Core\Shortcuts\Shortcuts;
use Nata\Cache\Cache;
use Nata\Core\Configure;
use Nata\Form\OptionRegistry;
use Nata\I18n\I18n;

/**
 * Inflection rules for the Portuguese institutional terms (glossary).
 */
    require __DIR__ . DS . 'inflections.php';

/**
 * Platform
 */
    Configure::write('Config', [
        'name' => 'Junta Aberta',
        'pageTitleSeparator' => ' · ',
        'displayTimezone' => 'Europe/Lisbon',
    ]);

    Configure::write('App.base', '');

/**
 * Multi-tenancy: subdomains <slug>.<baseDomain>. The juntas' own domains are in
 * tenants.domain.
 */
    Configure::write('Tenancy', [
        'baseDomain' => (string)env('TENANCY_BASE_DOMAIN', 'junta-aberta.pt'),
        // Dedicated host of the platform administration (without a tenant).
        'platformHost' => (string)env('TENANCY_PLATFORM_HOST', 'plataforma.junta-aberta.pt'),
    ]);

/**
 * Product site (junta-aberta.pt): its own host, without a freguesia, served by
 * the site plugin of another repository (App\Core\Site\SiteArea). Empty host:
 * no site area. SITE_PLUGIN_PATH (development): the folder of the site's
 * repository, read in place; otherwise the Composer package of
 * composer.producao.json.
 */
    Configure::write('Site', [
        'host' => (string)env('SITE_HOST', ''),
        'pluginPath' => (string)env('SITE_PLUGIN_PATH', ''),
    ]);

/**
 * Installation: who maintains the freguesias' sites of this installation, shown
 * in their footers ("Mantido por …", the link is optional) after the
 * attribution to Junta Aberta, which is always shown (MARCA.md). Empty: not shown.
 */
    Configure::write('Installation', [
        'maintainer' => [
            'name' => (string)env('SITE_MAINTAINER_NAME', ''),
            'url' => (string)env('SITE_MAINTAINER_URL', ''),
        ],
    ]);

/**
 * Security keys (base64 of 32 bytes, generated per environment; see .env.example).
 * Without them, login and auditing refuse to work.
 */
    Configure::write('Secrets', [
        // HMAC of the emails in the login failures (audit_log and attempt limits).
        'hmacKey' => (string)env('SECRETS_HMAC_KEY', ''),
        // Encryption of the TOTP secrets of the platform administrators.
        'encryptionKey' => (string)env('SECRETS_ENCRYPTION_KEY', ''),
    ]);

/**
 * Visitor IP (Request::clientIp() of NataPHP >= 1.2.0: REMOTE_ADDR, or the
 * proxy's header only for connections from a trusted proxy).
 * HTTP_TRUST_CF_CONNECTING_IP=true when the installation is behind Cloudflare:
 * the trusted proxies are then Cloudflare's ranges and the visitor is
 * CF-Connecting-IP, so a request straight to the origin cannot pick its own IP.
 * Ranges from https://www.cloudflare.com/ips-v4 and
 * https://www.cloudflare.com/ips-v6, read on 2026-10-28 (same list as the
 * author's other projects); refresh them when Cloudflare announces a change.
 */
    $cloudflareRanges = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];
    Configure::write('Http', [
        'cloudflareRanges' => $cloudflareRanges,
        'trustedProxies' => filter_var(env('HTTP_TRUST_CF_CONNECTING_IP', ''), FILTER_VALIDATE_BOOLEAN) ? $cloudflareRanges : [],
        'clientIpHeader' => 'CF-Connecting-IP',
    ]);
    unset($cloudflareRanges);

/**
 * Bot trap of the public forms sent without an account (NataPHP's form
 * botProtection, turned on by App::_trapsBot()): a hidden trap field, a
 * signed minimum time and a signed id spent by the first valid submission
 * (kept in the 'rate_limit' cache). No proof of work: it needs JavaScript,
 * and every form works without it. A trapped submission gets the page of a
 * real one, with nothing saved nor sent.
 */
    Configure::write('BotProtection', [
        'enabled' => true,
        'minSeconds' => 3,
        'replay' => true,
        'label' => 'Página na internet',
    ]);

/**
 * Login: limits of failed attempts, sessions and tokens.
 */
    Configure::write('Login', [
        // FAILED attempts in a window: per (tenant, email) and per (tenant, IP).
        // Successful logins never count (the junta's network shares the IP).
        'failuresPerEmail' => 5,
        'failuresPerIp' => 20,
        'windowSeconds' => 15 * 60,
        // Session: idle time and maximum duration.
        'idleSeconds' => 2 * 3600,
        'maxDurationSeconds' => 12 * 3600,
        // Link to set the password.
        'tokenValiditySeconds' => 24 * 3600,
        'passwordMinLength' => 12,
        // Platform: 2FA code step.
        'pending2faSeconds' => 5 * 60,
        'attempts2fa' => 5,
    ]);

/**
 * Audit: retention period per action (days). Applied by the audit_purge
 * command (daily cron).
 */
    Configure::write('Audit.retentionDays', [
        'auth.login_failed' => 90,
        'auth.2fa_failed' => 90,
    ]);

/**
 * Privacy policy (/privacidade): the treatments of the core, always on. The
 * modules register theirs in their bootstraps.
 */
    PrivacyNotices::register('accounts', PrivacyNotices::CORE, 10, fn (): array => [
        'title' => 'Contas do balcão digital',
        'data' => 'Nome, email, palavra-passe (guardada cifrada, nunca legível) e o papel da conta (freguês ou trabalhador da junta). Nas contas de gestão, quando abriram cada entrada do menu «Criar».',
        'purpose' => 'Entrar no balcão digital para fazer pedidos e acompanhar os pedidos e os documentos emitidos. Nas contas de gestão, pôr no topo do menu «Criar» a entrada que a conta mais usa.',
        'basis' => 'Exercício de funções de interesse público da junta (artigo 6.º, n.º 1, alínea e), do RGPD).',
        'retention' => sprintf('Enquanto a conta estiver ativa. A conta pode ser desativada a pedido. O uso do menu «Criar» é apagado ao fim de %d dias.', (int)Configure::read('Shortcuts.days')),
    ]);
    PrivacyNotices::register('uploads', PrivacyNotices::CORE, 85, fn (): array => [
        'title' => 'Ficheiros enviados nos formulários',
        'data' => 'As fotografias e os documentos escolhidos num formulário, guardados à parte logo que são escolhidos, antes de o formulário ser enviado.',
        'purpose' => 'Juntar os ficheiros ao pedido ou ao conteúdo quando o formulário é enviado.',
        'basis' => 'O mesmo do formulário em que são enviados.',
        'retention' => sprintf('Quando o formulário é enviado, passam a fazer parte do pedido ou do conteúdo; os de um formulário que nunca chega a ser enviado são apagados ao fim de %d horas.', (int)Configure::read('Files.uploadsKeepHours')),
    ]);
    PrivacyNotices::register('security', PrivacyNotices::CORE, 90, fn (): array => [
        'title' => 'Registos de segurança',
        'data' => 'Entradas e saídas das contas, tentativas de entrada falhadas (o email só cifrado) e o endereço IP de quem as fez.',
        'purpose' => 'Proteger as contas contra acessos indevidos e saber quem fez cada alteração na gestão.',
        'basis' => 'Obrigação de segurança do tratamento (artigo 32.º do RGPD).',
        'retention' => sprintf('As tentativas falhadas são apagadas ao fim de %d dias; os restantes registos são guardados enquanto forem precisos para a segurança e a prestação de contas da junta.', (int)((array)Configure::read('Audit.retentionDays'))['auth.login_failed']),
    ]);

/**
 * Features (modules) a tenant can enable: key => name. Each module adds its
 * entries to the public menu (PublicMenu, grouped by subject) and the path of
 * its management in Features.adminUrls.<key> and the group of the management
 * menu in Features.adminGroups.<key> (App\Controller\Admin\App::MENU_GROUPS), in its
 * config/bootstrap.inc.php.
 */
    Configure::write('Features.available', require __DIR__ . DS . 'features.php');
    Configure::write('Features.surfaces', require __DIR__ . DS . 'surfaces.php');
    // The streets are core (other modules suggest them in their addresses).
    PublicMenu::add('freguesia', 'streets', 40, 'Ruas', '/ruas');
    Configure::write('Features.adminUrls.streets', '/gestao/ruas');
    Configure::write('Features.adminGroups.streets', 'freguesia');

/**
 * Files (App\Core\Files\FileStorage): two stores, 'public' and 'private',
 * saved in files.store. By default the local disk: the private ones outside
 * public/ (privateDir), the public ones in public/tenants/ (publicDir). With
 * FILES_STORE_ADAPTER (a NataPHP adapter for an S3-compatible object storage:
 * AwsS3, CloudflareR2, Hetzner, DigitalOceanSpaces; needs aws/aws-sdk-php),
 * both go to buckets: the public one with a public ACL, read from
 * FILES_PUBLIC_HOST (its public domain), the private one served through
 * /ficheiros/<uuid> with a signed address that expires (signedUrlExpires).
 * Moving the files of an installation to another store is copying the keys:
 * the paths stay the same.
 */
    $objectStorage = (string)env('FILES_STORE_ADAPTER', '');
    $objectStorageConfig = [
        'adapter' => $objectStorage,
        'endpoint' => env('FILES_STORE_ENDPOINT') ?: null,
        'region' => (string)env('FILES_STORE_REGION', 'auto'),
        'accountId' => env('FILES_STORE_ACCOUNT_ID') ?: null,
        'publicKey' => env('FILES_STORE_KEY') ?: null,
        'secretKey' => env('FILES_STORE_SECRET') ?: null,
    ];
    Configure::write('Files', [
        'privateDir' => (string)env('FILES_PRIVATE_DIR', ROOT . 'storage' . DS . 'tenants'),
        'publicDir' => ROOT . 'public',
        'stores' => $objectStorage === '' ? [] : [
            'public' => $objectStorageConfig + [
                'bucket' => (string)env('FILES_PUBLIC_BUCKET'),
                'host' => env('FILES_PUBLIC_HOST') ?: null,
                'acl' => 'public',
            ],
            'private' => $objectStorageConfig + [
                'bucket' => (string)env('FILES_PRIVATE_BUCKET'),
                'acl' => 'private',
            ],
        ],
        'signedUrlExpires' => '+5 minutes',
        // Files sent by the upload fields (storage/tenants/{id}/uploads/tmp/)
        // before the form is saved: at most this many per IP and per hour, in
        // each tenant (App\Core\Files\Middleware\LimitUploads), and the ones
        // never saved are deleted after uploadsKeepHours (retention_purge).
        'uploadsPerIpPerHour' => 60,
        'uploadsKeepHours' => 24,
    ]);
    RetentionJobs::register('files.uploads', fn (): int => FileStorage::purgeUploads((int)Configure::read('Files.uploadsKeepHours') * 3600));

/**
 * Notifications of the modules (App\Core\Notify, nataphp/notify): the days
 * the Notify ledger keeps each send.
 */
    Configure::write('Notify.keepDays', 90);
    RetentionJobs::register('notify.deliveries', fn (): int => Notifications::purgeDeliveries());

/**
 * Exports of all the data of a freguesia (App\Core\Portability, /gestao/exportar):
 * built by the scheduled_run (portability.exports), kept keepDays in
 * dir/{tenant_id}/ (by default var/exports/: outside the freguesia's folders,
 * which the export reads, and outside what the deploy's rsync replaces) and
 * then deleted (retention_purge); one left building for staleHours failed.
 * workDir: where the tables are written before going into the ZIP (default:
 * the system's temporary folder).
 */
    Configure::write('Exports', [
        'dir' => (string)env('EXPORTS_DIR', '') ?: ROOT . 'var' . DS . 'exports',
        'workDir' => (string)env('EXPORTS_WORK_DIR', ''),
        'keepDays' => 7,
        'staleHours' => 12,
    ]);
    ScheduledJobs::register('portability.exports', null, fn (): ?string => DataExports::runPending());
    RetentionJobs::register('portability.exports', fn (): int => DataExports::purge());

/**
 * The «Criar» menu of the management area (App\Core\Shortcuts): the entry
 * the account opened most in the last `days` days comes first; the uses are
 * deleted after those days (retention_purge).
 */
    Configure::write('Shortcuts.days', 30);
    RetentionJobs::register('shortcuts.uses', fn (): int => Shortcuts::purge());

/**
 * Core and modules (each module is a local plugin in plugins/).
 */
    require __DIR__ . DS . 'plugins.php';

/**
 * Language: European Portuguese.
 */
    Configure::write('I18n.localeRoots', [
        ROOT . 'resources' . DS . 'locales',
    ]);
    I18n::defaultLocale('pt');
    I18n::locale('pt');

/**
 * Options of the form elements (select, checkbox, radio) are written
 * value => label, as in the author's other projects (Nata's default is
 * label => value).
 */
    OptionRegistry::valueAsKey(true);

/**
 * Form theme 'junta' (NataPHP >= 3.0): the Ágora classes of
 * resources/css/app.css for each part of a field, the layout in
 * templates/Form/junta/field.tpl and the controls of our own in
 * templates/Form/junta/widget/. Every key of the core's 'nata' theme is
 * given, so none of its Tailwind classes reaches a form. Lists of options are
 * a fieldset with a legend; the character count is the textarea_counter widget
 * ("118 de 200 caracteres"), not the core's counter. No field gets the
 * maxlength attribute (a long paste would be cut without a word): the
 * server's error says it.
 */
    Configure::write('Form.theme', 'junta');
    Configure::write('Form.themes.junta', [
        'extends' => 'nata',
        'groups' => 'fieldset',
        'counter' => false,
        // No automatic "No máximo N caracteres." under each field: where the
        // limit matters, the textarea_counter widget shows it.
        'lengthHint' => false,
        // No maxlength: the browser would cut a long text (a paste) without a
        // word; the server's error says it instead.
        'constraints' => ['maxlength' => false],
        // Dates and times are the browser's own inputs (calendar, keyboard and
        // screen readers of the system), not the core's flatpickr.
        'datePicker' => false,
        // Every field that is not required says so under the control, in the
        // Ágora's words (templates/Form/junta/field.tpl; not on a lone
        // checkbox; a field where it makes no sense, as a list of radios that
        // always has a value, sets 'label.optional' => false).
        'optionalCue' => 'Este campo é opcional',
        'labelable' => ['upload' => false, 'focus_point' => false],
        'classes' => [
            'field' => 'field-group',
            'label' => 'field-label',
            'required' => 'field-required',
            // The optional cue under the control; the tooltip is the core's
            // (nata.form.css), with the colours in resources/css/app.css.
            'optional' => 'field-optional',
            'head' => 'field-head',
            'tooltip.button' => '',
            'tooltip.bubble' => '',
            'description' => 'field-description',
            'counter' => 'field-description text-right',
            'counter.limit' => '',
            'error' => 'field-error',
            // The box of the form's own error ($form->error(), formError()), at
            // the top of every form; its look is at the end of app.css.
            'formError' => 'form-error-box',
            'input' => 'field',
            'input.color' => 'field field-color',
            'input.range' => 'field',
            'input.date' => 'field field-datetime',
            'input.time' => 'field field-datetime',
            'input.datetime-local' => 'field field-datetime',
            'textarea' => 'field field-textarea',
            'textarea_counter' => 'field field-textarea',
            'select' => 'field field-select',
            'checkbox' => '',
            'radio' => '',
            'toggle' => 'field-toggle',
            'upload' => 'upload-field',
            'segmented' => 'field-segmented',
            'segmented.option' => 'field-segmented-option',
            'segmented.input' => 'sr-only',
            'choices' => 'field-choices',
            'choice' => 'field-checkbox',
            'choice.inline' => '',
            'choice.disabled' => '',
            'choice.label' => '',
            'choice.text' => '',
            'choice.title' => '',
            'choice.description' => 'field-description',
            'choice.icon' => '',
            'group' => '',
            'grouped' => '',
            'addon' => '',
            'addon.button' => 'button button-secondary',
            'invalid' => '',
            'static' => '',
            'empty' => 'admin-muted',
            'password.group' => 'password-group',
            'password.toggle' => 'password-toggle',
            'search.button' => 'button button-primary',
            'button' => 'button button-secondary',
            'button.submit' => 'button button-primary',
            'button.link' => '',
            'button.block' => '',
            'row' => '',
        ],
    ]);

/**
 * Cache. Module code (plugins/) uses App\Core\Cache\TenantCache (keys per tenant).
 */
    $cacheConfig = [
        'engine' => ['File'],
        'duration' => 60,
        'probability' => 90,
        'prefix' => 'junta_aberta_',
        'lock' => false,
        'serialize' => 'php',
    ];
    Cache::config('default', ['duration' => 60] + $cacheConfig);
    Cache::config('hourly', ['duration' => '60 minutes'] + $cacheConfig);
    // Login attempt limits (NataPHP's RateLimiter).
    Cache::config('rate_limit', ['duration' => '60 minutes', 'prefix' => 'junta_aberta_throttle_'] + $cacheConfig);
    // Holidays of each tenant's concelho (App\Core\Calendar\HolidayCalendar keeps its own expiry inside).
    Cache::config('holidays', ['duration' => '40 days'] + $cacheConfig);
    // One reminder a day per thing (App\Core\Admin\Reminders: the key has the day).
    Cache::config('daily', ['duration' => '+1 day'] + $cacheConfig);
    unset($cacheConfig);

/**
 * Email. MAIL_TRANSPORT: Log (default, development: writes the messages to
 * var/logs/email.log, App\Email\Mailer\Transport\Log) or Smtp (production, the
 * server's Postfix on SMTP_HOST:SMTP_PORT). Smtp upgrades to STARTTLS when the
 * server offers it; a local Postfix presents a certificate that does not match
 * "localhost", so the certificate is only verified for a remote host
 * (SMTP_VERIFY_PEER overrides it). As in the author's other projects.
 *
 * Every email goes out from MAIL_FROM_ADDRESS with the tenant's name as the
 * sender's name and the tenant's email as Reply-To (App\Core\Mail\TenantMail).
 */
    $mailTransport = (string)env('MAIL_TRANSPORT', 'Log');
    $mailTransportConfig = ['className' => $mailTransport];
    if ($mailTransport === 'Smtp') {
        $smtpHost = (string)env('SMTP_HOST', 'localhost');
        $smtpVerifyPeer = env('SMTP_VERIFY_PEER');
        $mailTransportConfig += [
            'host' => $smtpHost,
            'port' => (int)env('SMTP_PORT', 25),
            'secure' => '',
            'auth' => false,
            'timeout' => 30,
            'verifyPeer' => $smtpVerifyPeer === null || $smtpVerifyPeer === ''
                ? !in_array($smtpHost, ['localhost', '127.0.0.1', '::1'], true)
                : filter_var($smtpVerifyPeer, FILTER_VALIDATE_BOOLEAN),
        ];
        unset($smtpHost, $smtpVerifyPeer);
    }
/**
 * Calendas (api.calendas.pt): the holidays of each concelho (national, regional
 * and municipal) for the business days of the deadlines. Optional: without a
 * key, or when it fails or is slow, the national holidays are computed here and
 * the municipal one comes from the tenant's settings (App\Core\Calendar).
 */
    Configure::write('Calendas', [
        'apiKey' => (string)env('CALENDAS_API_KEY', ''),
        'baseUrl' => rtrim((string)env('CALENDAS_BASE_URL', 'https://api.calendas.pt'), '/'),
        // Seconds: a slow answer never holds a request for longer.
        'timeout' => 2,
        // Seconds before trying again after a failure.
        'retryAfter' => 900,
        // Seconds the holidays of a year are kept.
        'cacheSeconds' => 7 * 86400,
    ]);

/**
 * Map of each freguesia (App\Core\Streets\StreetMap): the boundary comes from
 * the OpenStreetMap API, the map tiles (and the streets in them) from a
 * Protomaps build of OpenStreetMap, both read once by `php bin/nata.php
 * freguesia_map`. The pages never call them: the map is served by the
 * installation.
 */
    Configure::write('Map', [
        'osmApiUrl' => (string)env('MAP_OSM_API_URL', 'https://api.openstreetmap.org/api/0.6'),
        // Daily builds of the whole world ({date}: YYYYMMDD); only the last
        // days are kept, so the command tries today and the days before.
        'tilesSourceUrl' => (string)env('MAP_TILES_SOURCE_URL', 'https://build.protomaps.com/{date}.pmtiles'),
        // Zooms of a freguesia's extract (the builds stop at 15; the map
        // zooms in further on the same tiles).
        'minZoom' => 10,
        'maxZoom' => 15,
        // Metres of map around the boundary.
        'marginMetres' => 1500,
        // Metres of boundary simplification (it only draws the line and says
        // whether a point is inside).
        'boundaryToleranceMetres' => 5,
        // A street farther from the pin is not suggested.
        'nearestStreetMetres' => 150,
    ]);

/**
 * Facebook (Graph API of Meta): a freguesia connects its page in
 * /gestao/facebook and the news published with «Publicar também no Facebook»
 * are posted on it, from the server (no script of Meta in the pages). Needs a
 * Meta app of the installation (FACEBOOK_APP_ID, FACEBOOK_APP_SECRET); without
 * it, nothing of Facebook is shown. The address /gestao/facebook/retorno of
 * each freguesia must be in the app's "Valid OAuth Redirect URIs".
 */
    Configure::write('Facebook', [
        'appId' => (string)env('FACEBOOK_APP_ID', ''),
        'appSecret' => (string)env('FACEBOOK_APP_SECRET', ''),
        'graphVersion' => (string)env('FACEBOOK_GRAPH_VERSION', 'v23.0'),
        'graphUrl' => rtrim((string)env('FACEBOOK_GRAPH_URL', 'https://graph.facebook.com'), '/'),
        'dialogUrl' => rtrim((string)env('FACEBOOK_DIALOG_URL', 'https://www.facebook.com'), '/'),
        // Seconds: a post never holds the editor for longer.
        'timeout' => 10,
        // Class of the client (the tests use a fake one: they never call Meta).
        'clientClass' => null,
    ]);

    Configure::write('Mail.fromAddress', (string)env('MAIL_FROM_ADDRESS', 'nao-responder@junta-aberta.pt'));
    Configure::write('Email', [
        'Mailer' => [
            'default' => [
                'from' => (string)env('MAIL_FROM_ADDRESS', 'nao-responder@junta-aberta.pt'),
                'contentType' => 'text/html',
                'priority' => 'normal',
                'domain' => (string)env('TENANCY_BASE_DOMAIN', 'junta-aberta.pt'),
                'transport' => $mailTransportConfig,
            ],
        ],
    ]);
    unset($mailTransport, $mailTransportConfig);

/**
 * Routing prefixes: management area (/gestao) and platform administration
 * (the routes of the platform host, config/routes.inc.php).
 */
    Configure::write('Routing', [
        'prefixes' => ['admin', 'platform'],
    ]);

    Configure::write('View', [
        'cache' => [
            'disabled' => true,
        ],
        'minifyHtml' => !Configure::read('development'),
        'type' => 'html',
    ]);

    Configure::write('Response', [
        'compress' => !Configure::read('development'),
    ]);

/**
 * Session: host-only cookie (no cookieDomain: never shared between tenants),
 * Secure, HttpOnly and SameSite=Lax. The session is bound to the tenant where
 * it was created (App\Core\Auth\Middleware\TenantSession).
 *
 * How long a login lasts is decided by Login.idleSeconds and
 * Login.maxDurationSeconds (App\Core\Auth\UserSession). The cookie lasts until
 * the browser is closed: PHP never renews a cookie lifetime, so any fixed one
 * would end a working day at a set hour after the login. The core's own idle
 * limit (timeout, in minutes) only has to outlast Login.maxDurationSeconds.
 */
    Configure::write('Session', [
        'defaults' => 'php',
        'cookie' => 'junta_aberta',
        'timeout' => 60 * 12,
        'ini' => [
            'session.cookie_lifetime' => 0,
            'session.cookie_secure' => 1,
            'session.cookie_httponly' => 1,
            'session.cookie_samesite' => 'Lax',
            'session.use_strict_mode' => 1,
            'session.save_path' => ROOT . 'var' . DS . 'sessions',
        ],
    ]);

    // Security.salt is SECURITY_SALT, written by NataPHP after this file (>= 2.1), which
    // refuses an empty or public salt in production.
    Configure::write('Security', [
        'level' => 'medium',
        'cipherSeed' => env('SECURITY_CIPHER_SEED', '00000000000000000000000000000'),
    ]);
