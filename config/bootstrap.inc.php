<?php
/**
 * Junta Aberta: configuração da aplicação.
 *
 * Valores por ambiente vêm do .env (ver .env.example). Tudo o que é específico de
 * uma freguesia está na base de dados (tenants, tenant_features), nunca aqui.
 *
 * @license EUPL-1.2
 */

use Nata\Cache\Cache;
use Nata\Core\Configure;
use Nata\I18n\I18n;

/**
 * Plataforma
 */
    Configure::write('Config', [
        'name' => 'Junta Aberta',
        'pageTitleSeparator' => ' · ',
        'displayTimezone' => 'Europe/Lisbon',
    ]);

    Configure::write('App.base', '');

/**
 * Multi-tenancy: subdomínios <slug>.<dominioBase>. Os domínios próprios das
 * juntas estão em tenants.dominio.
 */
    Configure::write('Tenancy', [
        'dominioBase' => (string)env('TENANCY_DOMINIO_BASE', 'junta-aberta.pt'),
        // Host dedicado da administração da plataforma (sem freguesia).
        'hostPlataforma' => (string)env('TENANCY_HOST_PLATAFORMA', 'admin.junta-aberta.pt'),
    ]);

/**
 * Chaves de segurança (base64 de 32 bytes, geradas por ambiente; ver .env.example).
 * Sem elas, o login e a auditoria recusam funcionar.
 */
    Configure::write('Seguranca', [
        // HMAC dos emails nas falhas de login (audit_log e limites de tentativas).
        'chaveHmac' => (string)env('SEGURANCA_CHAVE_HMAC', ''),
        // Cifra dos segredos TOTP dos administradores da plataforma.
        'chaveSegredos' => (string)env('SEGURANCA_CHAVE_SEGREDOS', ''),
    ]);

/**
 * Login: limites de tentativas falhadas, sessões e tokens.
 */
    Configure::write('Login', [
        // Tentativas FALHADAS numa janela: por (freguesia, email) e por (freguesia, IP).
        // Os logins com sucesso nunca contam (a rede da junta partilha o IP).
        'falhasPorEmail' => 5,
        'falhasPorIp' => 20,
        'janelaSegundos' => 15 * 60,
        // Sessão: inatividade e duração máxima.
        'inatividadeSegundos' => 2 * 3600,
        'duracaoMaximaSegundos' => 12 * 3600,
        // Link para definir a palavra-passe.
        'validadeTokenSegundos' => 24 * 3600,
        'minimoPalavraPasse' => 12,
        // Plataforma: passo do código 2FA.
        'pendente2faSegundos' => 5 * 60,
        'tentativas2fa' => 5,
    ]);

/**
 * Auditoria: prazo de conservação por ação (dias). Aplicado pelo comando
 * auditoria_limpar (cron diário).
 */
    Configure::write('Auditoria.conservacaoDias', [
        'auth.login_falhado' => 90,
        'auth.2fa_falhado' => 90,
    ]);

/**
 * Features (módulos) que uma freguesia pode ativar: chave => nome.
 */
    Configure::write('Features.disponiveis', require __DIR__ . DS . 'features.php');

/**
 * Ficheiros: privados fora de public/, públicos em public/tenants/.
 */
    Configure::write('Ficheiros', [
        'pastaPrivada' => (string)env('FICHEIROS_PASTA_PRIVADA', ROOT . 'storage' . DS . 'tenants'),
        'pastaPublica' => ROOT . 'public',
    ]);

/**
 * Núcleo e domínios (cada domínio é um plugin local em Domain/).
 */
    require __DIR__ . DS . 'plugins.php';

/**
 * Idioma: português de Portugal.
 */
    Configure::write('I18n.localeRoots', [
        ROOT . 'resources' . DS . 'locales',
    ]);
    I18n::defaultLocale('pt');
    I18n::locale('pt');

/**
 * Cache. O código de domínio usa App\Core\Cache\CacheTenant (chaves por tenant).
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
    // Limites de tentativas de login (RateLimiter do NataPHP).
    Cache::config('rate_limit', ['duration' => '60 minutes', 'prefix' => 'junta_aberta_limite_'] + $cacheConfig);
    unset($cacheConfig);

    Configure::write('Routing', [
        'prefixes' => ['admin'],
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
 * Sessão: cookie só do host (sem cookieDomain: nunca partilhado entre
 * freguesias), Secure, HttpOnly e SameSite=Lax. A sessão fica ligada ao tenant
 * onde foi criada (App\Core\Auth\Middleware\SessaoTenant).
 */
    Configure::write('Session', [
        'defaults' => 'php',
        'cookie' => 'junta_aberta',
        'cookieTimeout' => 60 * 8,
        'timeout' => 60 * 8,
        'ini' => [
            'session.cookie_secure' => 1,
            'session.cookie_httponly' => 1,
            'session.cookie_samesite' => 'Lax',
            'session.use_strict_mode' => 1,
            'session.save_path' => ROOT . 'var' . DS . 'sessions',
        ],
    ]);

    Configure::write('Security', [
        'level' => 'medium',
        'salt' => env('SECURITY_SALT', 'mudar-no-env'),
        'cipherSeed' => env('SECURITY_CIPHER_SEED', '00000000000000000000000000000'),
    ]);
