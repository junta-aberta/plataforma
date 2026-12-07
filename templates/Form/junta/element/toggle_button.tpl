{* A single checkbox shown as a secondary button (e.g. "Remover" of an image):
   the box is visually hidden inside the label, and the "button" looks pressed
   while it is checked (CSS :has(:checked)). It is still a checkbox for the
   keyboard and the screen readers. Sends "0" when unchecked. *}
{block name='label'}{/block}
{block name='element'}
    {foreach $element->options()->get() as $option}
        <label for="{$option->id()}" class="button button-secondary toggle-button">
            <input type="hidden" id="{$option->id()}-hidden" name="{$element->attrs()->name()}" value="0">
            <input type="checkbox" id="{$option->id()}" class="sr-only" name="{$element->attrs()->name()}" value="{$option->value()|escape}"{if $option->disabled()} disabled{/if}{if $option->checked()} checked{/if}>
            <span>{$option->label()|escape}</span>
        </label>
    {/foreach}
{/block}
