{* Password of the 'junta' theme: the typed value is never sent back. *}
{block name='element'}
    <input type="password" {$element->attrs()->removeClass('form-control')->removeClass('input-show-password')->addClass('field')->set('value', null)} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
{/block}
