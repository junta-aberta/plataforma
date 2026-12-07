{* Time of the 'junta' theme: a native time input (value H:i, no timezone). *}
{block name='input'}
    <input type="time" {$element->attrs()->removeClass('form-control form-datetimepicker')->addClass('field field-datetime')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
{/block}
