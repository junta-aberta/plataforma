{* Layout 'checkbox_described' of the 'junta' theme: a single checkbox whose
   option has a help line under its text (the element's description, e.g.
   "Destacar na página inicial" and "Aparece em grande no topo dos
   destaques."). Sends "0" when unchecked. *}
<div class="{$field.class}">
    {foreach $element->options()->get() as $option}
        <label for="{$option->id()}" class="field-checkbox field-checkbox-described">
            <input type="hidden" id="{$option->id()}-hidden" name="{$element->attributes()->name()}" value="0">
            <input type="checkbox" id="{$option->id()}" name="{$element->attributes()->name()}" value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->checked()} checked{/if} aria-describedby="{$field.errorId}">
            <span>{$option->label()|escape}{if $field.description !== ''}<br><span class="field-description">{$field.description}</span>{/if}</span>
        </label>
    {/foreach}
    <p id="{$field.errorId}" class="{$field.errorClass}"><span data-nata-form-error-message>{$field.error}</span></p>
</div>
