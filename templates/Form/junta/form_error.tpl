{* Layout 'form_error' of the 'junta' theme: the form-level message
   (App\Form\App::formError()), a role="alert" region that is always in the
   page, so that the message filled in by nata.form.js after an AJAX
   submission is also announced. *}
<div id="{$field.errorId}" role="alert" class="form-alert nata-field-error{if $field.invalid} nata-field-error--visible{/if}">
    <span data-nata-form-error-message>{$field.error}</span>
</div>
