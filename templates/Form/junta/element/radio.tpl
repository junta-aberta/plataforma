{* Radio buttons of the 'junta' theme, each option with its label beside it.
   With a label, a fieldset whose legend is the label (a group has no single
   input for a <label for>); without one, the template that renders the field
   writes the fieldset and its legend around it (e.g. the point of interest of
   an image, Admin/shared/_image_field.tpl). Options are value => label
   (OptionRegistry::valueAsKey(true)). *}
{block name='label'}{/block}
{block name='element'}
    {if $element->label()}
    <fieldset class="field-radios-group" aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error">
        <legend class="field-label">{$element->label()|escape}{if $element->required()}<span class="field-required" aria-hidden="true"> *</span>{/if}</legend>
    {/if}
        <div class="field-radios">
            {foreach $element->options()->get() as $option}
            <label for="{$option->id()}" class="field-checkbox">
                <input type="radio" id="{$option->id()}" name="{$element->attrs()->name()}" value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->checked()} checked{/if}>
                <span>{$option->label()|escape}</span>
            </label>
            {/foreach}
        </div>
    {if $element->label()}
    </fieldset>
    {/if}
{/block}
