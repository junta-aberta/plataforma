{* Layout of a field of the 'junta' form theme (App\Form\App).

   Ágora classes of resources/css/app.css: .field-label, .field, .field-error.
   The label is tied to the input (for/id); a required field has a visual marker
   (the input carries `required`); the error element has the id
   "<id>-error", which the input references with aria-describedby, and the
   input gets aria-invalid when invalid (on an AJAX submission, nata.form.js
   fills the same element and layout.tpl's script sets aria-invalid). The
   label is never replaced by a placeholder.

   `form-group` and the "<id>" class are what nata.form.js looks for. *}
<div class="form-group field-group {$element->attrs()->id()}{if $element->hasError()} nata-field--invalid{/if}">
    {block name='label'}
        {if $element->label()}
            <label for="{$element->attrs()->id()}" class="field-label">{$element->label()|escape}{if $element->required()}<span class="field-required" aria-hidden="true"> *</span>{/if}</label>
        {/if}
    {/block}

    {if $element->description()}
        <p id="{$element->attrs()->id()}-description" class="field-description">{$element->description()|escape}</p>
    {/if}

    {block name='element'}{/block}

    <p id="{$element->attrs()->id()}-error" class="nata-field-error field-error{if $element->hasError()} nata-field-error--visible{/if}">
        <span data-nata-form-error-message>{if $element->hasError()}{$element->error()|escape}{/if}</span>
    </p>
</div>
