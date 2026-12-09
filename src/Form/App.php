<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form;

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
 * policy) go on their field (fieldError()) or on the form (formError(), the
 * core's error box at the top of the form); the core puts both in the JSON of
 * an AJAX submission and never sends a typed password back.
 */
class App extends Form {

/**
 * Shows a message for the whole form, in the core's role="alert" box at the
 * top of the form (form.error in the JSON), e.g. the single login failure
 * message.
 *
 * @param string $message Message (pt-PT).
 * @return void
 */
    public function formError(string $message): void {
        $this->error($message);
    }

/**
 * Shows an error on a field.
 *
 * @param string $field Field name.
 * @param string $message Message (pt-PT).
 * @return void
 */
    public function fieldError(string $field, string $message): void {
        $this->invalidate($field, $message);
    }

}
