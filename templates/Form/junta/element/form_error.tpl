{* Form-level message of the 'junta' theme (App\Form\App::formError()): a
   role="alert" region that is always in the page, so that the message filled in
   by nata.form.js after an AJAX submission is also announced. *}
<div id="{$element->attrs()->id()}-error" role="alert" class="form-alert nata-field-error{if $element->hasError()} nata-field-error--visible{/if}">
    <span data-nata-form-error-message>{if $element->hasError()}{$element->error()|escape}{/if}</span>
</div>
