{* Layout 'toggle_button' of the 'junta' theme: a single checkbox shown as a
   secondary button (e.g. "Remover" of an image). The box is visually hidden
   inside the label, and the "button" looks pressed while it is checked (CSS
   :has(:checked)). It is still a checkbox for the keyboard and the screen
   readers. Sends "0" when unchecked. *}
<div class="{$field.class}">
    {foreach $element->options()->get() as $option}
        <label for="{$option->id()}" class="button button-secondary toggle-button">
            <input type="hidden" id="{$option->id()}-hidden" name="{$element->attributes()->name()}" value="0">
            <input type="checkbox" id="{$option->id()}" class="sr-only" name="{$element->attributes()->name()}" value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->checked()} checked{/if}>
            <span>{$option->label()|escape}</span>
        </label>
    {/foreach}
    <p id="{$field.errorId}" class="{$field.errorClass}"><span data-nata-form-error-message>{$field.error}</span></p>
</div>
