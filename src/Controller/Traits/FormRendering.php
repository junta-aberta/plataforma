<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller\Traits;

/**
 * Responses of the pages with forms of the Nata form builder, with and without
 * JavaScript.
 *
 * - An AJAX submission (nata.form.js: X-Requested-With and Accept JSON) gets the
 *   form state as JSON from NataPHP's Json view, which encodes every view
 *   variable: the page variables are left out (_rendersJson()).
 * - The Form component marks the response of every submitted form as JSON, also
 *   for a plain POST without JavaScript, which gets the HTML page: render() puts
 *   the HTML type back.
 */
trait FormRendering {

/**
 * Renders the view; an HTML page is never sent as JSON.
 *
 * @param string|null $template Template.
 * @param string|null $layout Layout.
 * @return \Nata\Http\Response
 */
    public function render($template = null, $layout = null) {
        $response = parent::render($template, $layout);
        if (!$this->_rendersJson() && $response->type() === 'application/json') {
            $response->type('html');
        }

        return $response;
    }

/**
 * Whether this request is answered with JSON (an AJAX submission of a form).
 *
 * @return bool
 */
    protected function _rendersJson(): bool {
        return $this->request->is('ajax') && $this->request->accepts('application/json');
    }

}
