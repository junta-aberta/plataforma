<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form;

use Nata\Form\Element\Password;
use Nata\Form\Form;
use Nata\Routing\Router;

/**
 * Base of every form of the application (NataPHP form builder, theme
 * templates/Form/junta).
 *
 * The forms are AJAX by default (nata.form.min.js sends them as JSON, with the
 * X-CSRF-Token header) and also work as a plain POST without JavaScript: this
 * base adds the CSRF token as a hidden field when the CsrfProtection middleware
 * gave the request one (the Form component only does it for non-AJAX forms).
 *
 * Errors that only appear after isValid() (a refused login, the password
 * policy) are set on their element with error(); toArray() puts them back in
 * the JSON of an AJAX submission.
 */
class App extends Form {

/**
 * Name of the element of the form-level message (FORM_ERROR_ELEMENT).
 *
 * @var string
 */
    public const FORM_ERROR_ELEMENT = 'form_error';

/**
 * Project theme and the CSRF field.
 *
 * @return void
 */
    public function initialize() {
        $this->theme('junta');
        $this->_addCsrfField();
    }

/**
 * Region of the form-level message (role="alert"), e.g. the single login
 * failure message.
 *
 * @param array $config Element config overrides.
 * @return array Element config.
 */
    protected function fieldFormError(array $config = []): array {
        return $config + [
            'type' => 'static_text',
            'name' => self::FORM_ERROR_ELEMENT,
            'template' => 'form_error',
            'layout' => false,
        ];
    }

/**
 * Shows a message for the whole form (in its role="alert" region, the element
 * fieldFormError() of the form).
 *
 * @param string $message Message (pt-PT).
 * @return void
 */
    public function formError(string $message): void {
        $this->elements()->get(self::FORM_ERROR_ELEMENT)->error($message);
    }

/**
 * Shows an error on a field.
 *
 * @param string $field Field name.
 * @param string $message Message (pt-PT).
 * @return void
 */
    public function fieldError(string $field, string $message): void {
        $this->elements()->get($field)->error($message);
    }

/**
 * Form state sent to nata.form.js after an AJAX submission.
 *
 * Nata snapshots each element while isValid() runs, so an error set later (a
 * refused login) would be missing from the JSON: they are applied again here and
 * the form is marked invalid. A typed password is never sent back.
 *
 * @return array Form state.
 */
    public function toArray() {
        $state = parent::toArray();
        foreach ($this->elements()->get() as $element) {
            $elementId = $element->attrs()->id();
            if ($element instanceof Password && isset($state['elements'][$elementId])) {
                $state['elements'][$elementId]['value'] = null;
            }
            if ($element->error() === null || !isset($state['elements'][$elementId])) {
                continue;
            }
            $state['elements'][$elementId]['error'] = $element->error();
            $state['elements'][$elementId]['isValid'] = false;
            $state['isValid'] = false;
        }

        return $state;
    }

/**
 * Hidden _csrfToken field (top-level name, as the CSRF check reads it), so
 * that the form also works as a plain POST without JavaScript. It is readOnly:
 * its value never comes from the request (the CSRF check removes the token
 * from the request data), so a form shown again after a refused submission
 * still has it.
 *
 * CONTORNO-NATAPHP-26: the view's Form helper keeps one list of the element
 * names already rendered for the whole page, and {Form->close} skips a hidden
 * element whose name is on it. The "Sair" form of the header renders its
 * _csrfToken first, so the field the Form component adds to a non-AJAX form
 * (the multipart ones) was never written and its POST was refused (403).
 * Every form gets the field here, AJAX or not, with an element name of its own
 * (the HTML name stays _csrfToken). Sentinel: tests/TestCase/View/FormHelperRenderedSentinelTest.php.
 *
 * @return void
 */
    protected function _addCsrfField(): void {
        $request = Router::getRequest();
        $csrfToken = $request === null ? '' : (string)($request->params['_csrfToken'] ?? '');
        if ($csrfToken === '') {
            return;
        }
        $this->elements()->load([
            'type' => 'hidden',
            'name' => '_csrfToken_' . preg_replace('/[^a-z0-9_]/i', '_', (string)$this->id()),
            'value' => $csrfToken,
            'readOnly' => true,
        ])->attributes()->set('name', '_csrfToken');
    }

}
