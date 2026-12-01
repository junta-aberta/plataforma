{* Date and time of the 'junta' theme: a native datetime-local input. The model
   value is UTC; the element shows and reads it in its `timezone` (Europe/Lisbon). *}
{block name='input'}
    <input type="datetime-local" {$element->attrs()->removeClass('form-control')->addClass('field field-datetime')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
{/block}
