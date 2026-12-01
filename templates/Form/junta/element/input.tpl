{* Text-like input of the 'junta' theme (extended by email, text and password). *}
{block name='element'}
    {block name='input'}
        <input type="text" {$element->attrs()->removeClass('form-control')->addClass('field')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
    {/block}
{/block}
