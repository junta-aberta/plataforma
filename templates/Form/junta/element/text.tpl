{block name='input'}
    <input type="text" {$element->attrs()->removeClass('form-control')->addClass('field')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
{/block}
