{* Multi-line text with its length shown under it ("118 de 200 caracteres"),
   for a textarea with maxLength (e.g. the summary of a news item). The count
   is written by the server and kept up to date by public/js/junta-aberta.js
   ([data-char-counter]); it is part of the field's description
   (aria-describedby), not a live region, so it is read when the field is. *}
{block name='element'}
    {$max = $element->maxLength()}
    {$length = $element->value()|count_characters:true}
    <textarea {$element->attrs()->removeClass('form-control')->addClass('field field-textarea')} aria-describedby="{if $element->description()}{$element->attrs()->id()}-description {/if}{$element->attrs()->id()}-count {$element->attrs()->id()}-error"{if $element->hasError()} aria-invalid="true"{/if} data-char-counter="{$element->attrs()->id()}-count">{$element->getValueOutput()}</textarea>
    <p id="{$element->attrs()->id()}-count" class="field-description text-right" data-max="{$max}">{$length} de {$max} caracteres</p>
{/block}
