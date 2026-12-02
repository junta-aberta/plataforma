{* Colour picker of the 'junta' theme (native input; the value is #rrggbb). *}
{block name='input'}
    <input type="color" {$element->attrs()->removeClass('form-control')->addClass('field field-color')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
{/block}
