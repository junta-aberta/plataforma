<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use Nata\Http\Request;
use Nata\Http\Session;

/**
 * HTTP request (read from the environment, like the real one) with a given session.
 *
 * Used with MemorySession, so that the HTTP tests see the session of each request
 * (including the id renewals).
 */
class RequestWithSession extends Request {

/**
 * Builds the request from the environment, with the given session.
 *
 * @param \Nata\Http\Session $session Session.
 */
    public function __construct(Session $session) {
        parent::__construct();
        $this->_session = $session;
    }

}
