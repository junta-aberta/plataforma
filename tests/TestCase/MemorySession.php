<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use Nata\Http\Session;
use Nata\Utility\Hash;

/**
 * In-memory session for the tests, which counts the id renewals.
 *
 * On the command line, the core Session shares the global $_SESSION (cleared on
 * start) and renew() does nothing: there is no way to have several sessions nor to
 * see whether the id was renewed. This spy session solves both.
 */
class MemorySession extends Session {

/**
 * Session data.
 *
 * @var array
 */
    private array $_data = [];

/**
 * Number of session id renewals.
 *
 * @var int
 */
    public int $renewals = 0;

/**
 * Number of times the session was destroyed.
 *
 * @var int
 */
    public int $destructions = 0;

/**
 * No PHP configuration and no session start.
 */
    public function __construct() {}

/**
 * Reads a value.
 *
 * @param string|null $name Path.
 * @return mixed
 */
    public function read($name = null) {
        return $name === null ? $this->_data : Hash::get($this->_data, $name);
    }

/**
 * Writes a value.
 *
 * @param string|array $name Path.
 * @param mixed $value Value.
 * @param mixed $timeout Ignored.
 * @return bool
 */
    public function write($name, $value = null, $timeout = null) {
        $this->_data = Hash::insert($this->_data, $name, $value);

        return true;
    }

/**
 * Whether a value exists.
 *
 * @param string|null $name Path.
 * @return bool
 */
    public function check($name = null) {
        return Hash::get($this->_data, (string)$name) !== null;
    }

/**
 * Deletes a value.
 *
 * @param string $name Path.
 * @return void
 */
    public function delete($name) {
        $this->_data = Hash::remove($this->_data, $name);
    }

/**
 * Destroys the session.
 *
 * @return void
 */
    public function destroy() {
        $this->_data = [];
        $this->destructions++;
    }

/**
 * Renews the session id (here, it only counts).
 *
 * @return void
 */
    public function renew() {
        $this->renewals++;
    }

}
