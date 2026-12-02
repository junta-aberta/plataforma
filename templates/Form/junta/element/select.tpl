{* Select of the 'junta' theme (single choice; same states as .field).
   Options are value => label (OptionRegistry::valueAsKey(true), bootstrap).
   A required select starts on an empty "Escolha…" option, so that a choice is
   never made for the person. *}
{block name='element'}
    <select {$element->attrs()->removeClass('form-control')->addClass('field field-select')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
        {foreach $element->options()->get() as $option}
            <option value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->selected()} selected{/if}>{$option->label()|escape}</option>
        {/foreach}
    </select>
{/block}
