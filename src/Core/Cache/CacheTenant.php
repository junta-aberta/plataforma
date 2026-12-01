<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Cache;

use App\Core\Tenancy\TenantContext;
use Nata\Cache\Cache;

/**
 * Cache com as chaves prefixadas pelo tenant atual.
 *
 * O código de domínio (Domain/) só usa a cache por aqui: duas freguesias nunca
 * partilham uma entrada, mesmo com a mesma chave. Sem tenant, falha fechado
 * (TenantContextAusenteException).
 */
class CacheTenant {

/**
 * Lê um valor.
 *
 * @param string $chave Chave (sem prefixo).
 * @param string $config Configuração de cache.
 * @return mixed Valor, ou false se não existir.
 */
    public static function read(string $chave, string $config = 'default') {
        return Cache::read(self::chave($chave), $config);
    }

/**
 * Escreve um valor.
 *
 * @param string $chave Chave (sem prefixo).
 * @param mixed $valor Valor.
 * @param string $config Configuração de cache.
 * @return bool
 */
    public static function write(string $chave, $valor, string $config = 'default'): bool {
        return Cache::write(self::chave($chave), $valor, $config);
    }

/**
 * Apaga um valor.
 *
 * @param string $chave Chave (sem prefixo).
 * @param string $config Configuração de cache.
 * @return bool
 */
    public static function delete(string $chave, string $config = 'default'): bool {
        return (bool)Cache::delete(self::chave($chave), $config);
    }

/**
 * Lê um valor ou calcula-o e guarda-o.
 *
 * @param string $chave Chave (sem prefixo).
 * @param callable $calcular Devolve o valor quando não está em cache.
 * @param string $config Configuração de cache.
 * @return mixed
 */
    public static function remember(string $chave, callable $calcular, string $config = 'default') {
        return Cache::remember(self::chave($chave), $calcular, $config);
    }

/**
 * Chave com o prefixo do tenant atual.
 *
 * @param string $chave Chave (sem prefixo).
 * @return string
 */
    public static function chave(string $chave): string {
        return 'tenant_' . TenantContext::id() . '_' . $chave;
    }

}
