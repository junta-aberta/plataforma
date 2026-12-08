{* Checkboxes of the 'junta' theme: each option with its label beside it. A single
   checkbox (not multiple) sends "0" when unchecked (hidden field before it), as
   Nata's checkbox does. The box never gets .field (:read-only matches checkboxes).
   Options are value => label (OptionRegistry::valueAsKey(true), bootstrap).

   The label of the field is not a <label for>: there is no control with the
   field's id (each box has its own, and its own label beside it). It is a
   <span> that names the list (role="group", aria-labelledby). *}
{block name='label'}
    {if $element->label()}
        <span id="{$element->attrs()->id()}-label" class="field-label">{$element->label()|escape}{if $element->required()}<span class="field-required" aria-hidden="true"> *</span>{/if}</span>
    {/if}
{/block}
{block name='element'}
    <div class="field-checkboxes"{if $element->label()} role="group" aria-labelledby="{$element->attrs()->id()}-label"{/if}>
    {foreach $element->options()->get() as $option}
        <label for="{$option->id()}" class="field-checkbox">
            {if !$element->multiple()}
                <input type="hidden" id="{$option->id()}-hidden" name="{$element->attrs()->name()}" value="0">
            {/if}
            <input type="checkbox" id="{$option->id()}" name="{$element->attrs()->name()}" value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->checked()} checked{/if} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error">
            <span>{$option->label()|escape}</span>
        </label>
    {/foreach}
    </div>
{/block}
