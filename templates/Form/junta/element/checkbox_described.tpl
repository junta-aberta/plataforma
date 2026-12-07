{* A single checkbox whose option has a help line under its text (the
   element's description, e.g. "Destacar na página inicial" and "Aparece em
   grande no topo dos destaques."). Sends "0" when unchecked, as checkbox.tpl. *}
{block name='label'}{/block}
{block name='element'}
    {foreach $element->options()->get() as $option}
        <label for="{$option->id()}" class="field-checkbox field-checkbox-described">
            <input type="hidden" id="{$option->id()}-hidden" name="{$element->attrs()->name()}" value="0">
            <input type="checkbox" id="{$option->id()}" name="{$element->attrs()->name()}" value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->checked()} checked{/if} aria-describedby="{$element->attrs()->id()}-error">
            <span>{$option->label()|escape}{if $element->description()}<br><span class="field-description">{$element->description()|escape}</span>{/if}</span>
        </label>
    {/foreach}
{/block}
