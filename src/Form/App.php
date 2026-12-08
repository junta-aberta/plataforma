<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form;

use Nata\Form\Element\Password;
use Nata\Form\Form;

/**
 * Base of every form of the application (NataPHP form builder; the theme is
 * 'junta', Form.themes.junta in config/bootstrap.inc.php, with its templates in
 * templates/Form/junta).
 *
 * The forms are AJAX by default (nata.form.min.js sends them as JSON, with the
 * X-CSRF-Token header) and also work as a plain POST without JavaScript: the
 * Form component gives every POST form its read-only _csrfToken field.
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
            'layout' => 'form_error',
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

}
