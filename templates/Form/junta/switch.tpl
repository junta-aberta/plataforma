{* Layout 'switch' of the 'junta' theme: a single checkbox shown as an on/off
   switch (role="switch", read as «ligado»/«desligado»), with its text and a
   help line under it (the element's description). Sends "0" when off. The
   track is drawn by CSS over the real checkbox, which keeps the focus and
   works without JavaScript. *}
<div class="{$field.class}">
    {foreach $element->options()->get() as $option}
        <label for="{$option->id()}" class="field-switch">
            <input type="hidden" id="{$option->id()}-hidden" name="{$element->attributes()->name()}" value="0">
            <input type="checkbox" role="switch" id="{$option->id()}" name="{$element->attributes()->name()}" value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->checked()} checked{/if} aria-describedby="{$option->id()}-description {$field.errorId}">
            <span class="field-switch-track" aria-hidden="true"></span>
            <span class="field-switch-text"><span class="field-switch-label">{$option->label()|escape}</span>{if $field.description !== ''}<span id="{$option->id()}-description" class="field-description">{$field.description}</span>{/if}</span>
        </label>
    {/foreach}
    <p id="{$field.errorId}" class="{$field.errorClass}"><span data-nata-form-error-message>{$field.error}</span></p>
</div>
