<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use Nata\Http\Session;
use Nata\Utility\Hash;

/**
 * Sessão em memória para os testes, que conta as renovações do id.
 *
 * Na linha de comandos, a Session do core partilha o $_SESSION global (limpo ao
 * arrancar) e renew() não faz nada: não dá para ter várias sessões nem para ver
 * se o id foi renovado. Esta sessão espião resolve as duas coisas.
 */
class SessaoMemoria extends Session {

/**
 * Dados da sessão.
 *
 * @var array
 */
    private array $_dados = [];

/**
 * Número de renovações do id da sessão.
 *
 * @var int
 */
    public int $renovacoes = 0;

/**
 * Número de vezes que a sessão foi destruída.
 *
 * @var int
 */
    public int $destruicoes = 0;

/**
 * Sem configuração nem arranque do PHP.
 */
    public function __construct() {}

/**
 * Lê um valor.
 *
 * @param string|null $name Caminho.
 * @return mixed
 */
    public function read($name = null) {
        return $name === null ? $this->_dados : Hash::get($this->_dados, $name);
    }

/**
 * Escreve um valor.
 *
 * @param string|array $name Caminho.
 * @param mixed $value Valor.
 * @param mixed $timeout Ignorado.
 * @return bool
 */
    public function write($name, $value = null, $timeout = null) {
        $this->_dados = Hash::insert($this->_dados, $name, $value);

        return true;
    }

/**
 * Se existe um valor.
 *
 * @param string|null $name Caminho.
 * @return bool
 */
    public function check($name = null) {
        return Hash::get($this->_dados, (string)$name) !== null;
    }

/**
 * Apaga um valor.
 *
 * @param string $name Caminho.
 * @return void
 */
    public function delete($name) {
        $this->_dados = Hash::remove($this->_dados, $name);
    }

/**
 * Destrói a sessão.
 *
 * @return void
 */
    public function destroy() {
        $this->_dados = [];
        $this->destruicoes++;
    }

/**
 * Renova o id da sessão (aqui, só conta).
 *
 * @return void
 */
    public function renew() {
        $this->renovacoes++;
    }

}
