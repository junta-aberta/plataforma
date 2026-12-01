<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Ficheiros;

use Nata\Http\Request;
use Nata\ORM\Entity;

/**
 * Quem pode descarregar os ficheiros privados de cada categoria.
 *
 * Cada domínio regista a política das suas categorias no seu bootstrap
 * (ex. 'atestados' => só o requerente e os funcionários). Sem política
 * registada, o acesso é recusado.
 */
class PoliticaFicheiros {

/**
 * Políticas por categoria.
 *
 * @var array<string, callable>
 */
    private static array $_politicas = [];

/**
 * Regista a política de uma categoria.
 *
 * @param string $categoria Categoria (ex. 'atestados').
 * @param callable $politica fn(Entity $ficheiro, Request $request): bool
 * @return void
 */
    public static function registar(string $categoria, callable $politica): void {
        self::$_politicas[$categoria] = $politica;
    }

/**
 * Remove a política de uma categoria (testes).
 *
 * @param string $categoria Categoria.
 * @return void
 */
    public static function remover(string $categoria): void {
        unset(self::$_politicas[$categoria]);
    }

/**
 * Se o pedido pode descarregar o ficheiro.
 *
 * @param \Nata\ORM\Entity $ficheiro Ficheiro (já do tenant do pedido).
 * @param \Nata\Http\Request $request Pedido.
 * @return bool
 */
    public static function permite(Entity $ficheiro, Request $request): bool {
        $politica = self::$_politicas[(string)$ficheiro->categoria] ?? null;
        if ($politica === null) {
            return false;
        }

        return $politica($ficheiro, $request) === true;
    }

}
