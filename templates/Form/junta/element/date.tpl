{* Date of the 'junta' theme: a native date input (value Y-m-d, no timezone). *}
{block name='input'}
    <input type="date" {$element->attrs()->removeClass('form-control form-datetimepicker')->addClass('field field-datetime')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>
{/block}
