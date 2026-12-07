{* Select of the 'junta' theme (single choice; same states as .field).
   Options are value => label (OptionRegistry::valueAsKey(true), bootstrap).
   The core drops an option with an empty value: the empty choice ("Escolha…",
   "Ninguém", "Sem categoria") is the element's 'placeholder', which the core
   adds first with the value ' '; it goes out here with an empty value, so that
   nothing is chosen for the person and the request has '' as before. *}
{block name='element'}
    <select {$element->attrs()->removeClass('form-control')->addClass('field field-select')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
        {foreach $element->options()->get() as $option}
            {if $option->value() === ' '}
            <option value=""{if $option->selected()} selected{/if}>{$option->label()|escape}</option>
            {else}
            <option value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->selected()} selected{/if}>{$option->label()|escape}</option>
            {/if}
        {/foreach}
    </select>
{/block}
