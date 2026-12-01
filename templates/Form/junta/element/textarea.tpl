{* Multi-line text of the 'junta' theme (same states as .field). *}
{block name='element'}
    <textarea {$element->attrs()->removeClass('form-control')->addClass('field field-textarea')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if}>{$element->getValueOutput()}</textarea>
{/block}
