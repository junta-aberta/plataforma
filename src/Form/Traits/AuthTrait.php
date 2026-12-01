<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Form\Traits;

use App\Form\App;

/**
 * Reusable fields of the login forms (tenants and platform).
 */
trait AuthTrait {

/**
 * Email of the account (the username for password managers).
 *
 * @param array $config Element config overrides.
 * @return array Element config.
 */
    protected function fieldLoginEmail(array $config = []): array {
        return $config + [
            'type' => 'email',
            'name' => 'email',
            'label' => 'Email',
            'attrs' => ['autocomplete' => 'username', 'inputmode' => 'email', 'spellcheck' => 'false'],
            'required' => true,
        ];
    }

/**
 * Password of the login (the password manager fills it in).
 *
 * @param array $config Element config overrides.
 * @return array Element config.
 */
    protected function fieldCurrentPassword(array $config = []): array {
        return $config + [
            'type' => 'password',
            'name' => 'password',
            'label' => 'Palavra-passe',
            'attrs' => ['autocomplete' => 'current-password'],
            'required' => true,
        ];
    }

/**
 * New password (the password manager may suggest one).
 *
 * @param array $config Element config overrides.
 * @return array Element config.
 */
    protected function fieldNewPassword(array $config = []): array {
        return $config + [
            'type' => 'password',
            'name' => 'password',
            'label' => 'Nova palavra-passe',
            'attrs' => ['autocomplete' => 'new-password'],
            'required' => true,
        ];
    }

/**
 * Hidden username of a password form (the account's email, from the form's
 * data: readOnly, never from the request), so that password managers save the
 * new password for the right account.
 *
 * @param array $config Element config overrides.
 * @return array Element config.
 */
    protected function fieldUsername(array $config = []): array {
        return $config + [
            'type' => 'hidden',
            'name' => 'username',
            'readOnly' => true,
            'attrs' => ['autocomplete' => 'username'],
        ];
    }

/**
 * One-time code of the authenticator app (6 digits) or a recovery code.
 *
 * @param array $config Element config overrides.
 * @return array Element config.
 */
    protected function fieldOneTimeCode(array $config = []): array {
        return $config + [
            'type' => 'text',
            'name' => 'code',
            'label' => 'Código',
            'maxLength' => 20,
            'description' => '',
            'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'spellcheck' => 'false'],
            'required' => true,
        ];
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
            'name' => App::FORM_ERROR_ELEMENT,
            'template' => 'form_error',
            'layout' => false,
        ];
    }

/**
 * Hidden marker of a form without fields (Nata only sees a form as submitted
 * when the request has data under the form's name).
 *
 * @param array $config Element config overrides.
 * @return array Element config.
 */
    protected function fieldConfirm(array $config = []): array {
        return $config + [
            'type' => 'hidden',
            'name' => 'confirm',
            'value' => 1,
            'readOnly' => true,
        ];
    }

}
