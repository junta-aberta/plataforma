<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Ficheiros;

use App\Core\Tenancy\TenantContext;
use InvalidArgumentException;
use Nata\Core\Configure;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use RuntimeException;

/**
 * Guarda os ficheiros de cada freguesia.
 *
 * - Privados (anexos, PDFs de atestados, fotos de ocorrências): fora da pasta
 *   pública, em storage/tenants/{tenant_id}/{categoria}/{uuid}. Só são servidos
 *   pelo controlador Ficheiros, que confirma o tenant e a permissão.
 * - Públicos (brasão, imagens de notícias): public/tenants/{tenant_id}/{categoria}/{uuid}.{ext}
 *   (o caminho guardado, relativo a public/, é também o URL).
 * Os nomes no disco são UUID aleatórios, nunca sequenciais nem o nome original.
 */
class ArmazenamentoFicheiros {

/**
 * Guarda um ficheiro privado do tenant atual.
 *
 * @param string $origem Caminho do ficheiro a guardar (upload ou temporário).
 * @param string $nomeOriginal Nome indicado por quem o enviou (só para descarregar).
 * @param string $categoria Categoria (decide a política de acesso).
 * @param string|null $mime Tipo MIME (detetado se null).
 * @return \Nata\ORM\Entity Registo em ficheiros.
 */
    public static function guardarPrivado(string $origem, string $nomeOriginal, string $categoria, ?string $mime = null): Entity {
        return self::_guardar($origem, $nomeOriginal, $categoria, $mime, false);
    }

/**
 * Guarda um ficheiro público do tenant atual.
 *
 * @param string $origem Caminho do ficheiro a guardar.
 * @param string $nomeOriginal Nome original (dá a extensão).
 * @param string $categoria Categoria (ex. 'brasao', 'noticias').
 * @param string|null $mime Tipo MIME (detetado se null).
 * @return \Nata\ORM\Entity Registo em ficheiros; caminho é relativo a public/.
 */
    public static function guardarPublico(string $origem, string $nomeOriginal, string $categoria, ?string $mime = null): Entity {
        return self::_guardar($origem, $nomeOriginal, $categoria, $mime, true);
    }

/**
 * Caminho absoluto de um ficheiro guardado.
 *
 * @param \Nata\ORM\Entity $ficheiro Registo em ficheiros.
 * @return string
 */
    public static function caminhoAbsoluto(Entity $ficheiro): string {
        $base = $ficheiro->publico ? self::pastaPublica() : self::pastaPrivada();

        return $base . str_replace('/', DS, (string)$ficheiro->caminho);
    }

/**
 * Pasta dos ficheiros privados (fora de public/).
 *
 * @return string Com separador final.
 */
    public static function pastaPrivada(): string {
        return rtrim((string)Configure::read('Ficheiros.pastaPrivada'), '/\\') . DS;
    }

/**
 * Pasta pública (public/): os caminhos dos ficheiros públicos são relativos a ela.
 *
 * @return string Com separador final.
 */
    public static function pastaPublica(): string {
        return rtrim((string)Configure::read('Ficheiros.pastaPublica'), '/\\') . DS;
    }

/**
 * UUID v4 aleatório.
 *
 * @return string
 */
    public static function uuid(): string {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
    }

/**
 * Copia o ficheiro para a pasta do tenant e cria o registo.
 *
 * @param string $origem Caminho do ficheiro a guardar.
 * @param string $nomeOriginal Nome original.
 * @param string $categoria Categoria.
 * @param string|null $mime Tipo MIME.
 * @param bool $publico Se vai para a pasta pública.
 * @return \Nata\ORM\Entity
 * @throws \InvalidArgumentException Categoria inválida ou origem inexistente.
 * @throws \RuntimeException Se a cópia falhar.
 */
    private static function _guardar(string $origem, string $nomeOriginal, string $categoria, ?string $mime, bool $publico): Entity {
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,40}$/', $categoria)) {
            throw new InvalidArgumentException('Categoria de ficheiro inválida.');
        }
        if (!is_file($origem)) {
            throw new InvalidArgumentException('Ficheiro de origem inexistente.');
        }

        $tenantId = TenantContext::id();
        $uuid = self::uuid();
        $nomeNoDisco = $uuid;
        if ($publico) {
            $extensao = strtolower((string)pathinfo($nomeOriginal, PATHINFO_EXTENSION));
            if (preg_match('/^[a-z0-9]{1,8}$/', $extensao)) {
                $nomeNoDisco .= '.' . $extensao;
            }
        }
        // Público: relativo a public/ (é também o URL). Privado: relativo a storage/tenants/.
        $caminho = ($publico ? 'tenants/' : '') . $tenantId . '/' . $categoria . '/' . $nomeNoDisco;

        $destino = ($publico ? self::pastaPublica() : self::pastaPrivada()) . str_replace('/', DS, $caminho);
        $pasta = dirname($destino);
        if (!is_dir($pasta) && !mkdir($pasta, 0750, true) && !is_dir($pasta)) {
            throw new RuntimeException('Não foi possível criar a pasta do ficheiro.');
        }

        $copiado = is_uploaded_file($origem) ? move_uploaded_file($origem, $destino) : copy($origem, $destino);
        if (!$copiado) {
            throw new RuntimeException('Não foi possível guardar o ficheiro.');
        }

        return TableRegistry::get('Ficheiros.Ficheiros')->save([
            'uuid' => $uuid,
            'categoria' => $categoria,
            'nome_original' => mb_substr(basename($nomeOriginal), 0, 255),
            'mime' => $mime ?? (mime_content_type($destino) ?: 'application/octet-stream'),
            'tamanho' => (int)filesize($destino),
            'publico' => $publico ? 1 : 0,
            'caminho' => $caminho,
        ]);
    }

}
