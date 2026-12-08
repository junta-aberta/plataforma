{* Widget 'textarea_counter' of the 'junta' theme: multi-line text with its
   length shown under it ("118 de 200 caracteres"), for a textarea with
   maxLength (e.g. the summary of a news item). The count is written by the
   server and kept up to date by public/js/junta-aberta.js ([data-char-counter]);
   it is part of the field's description (aria-describedby), not a live
   region, so it is read when the field is. *}
{$max = $element->maxLength()}
{$length = $element->value()|count_characters:true}
<textarea{foreach $attributes as $attrName => $attrValue}{if $attrName !== 'aria-describedby' && $attrValue !== null && $attrValue !== false} {$attrName|escape}{if $attrValue !== true}="{$attrValue|escape}"{/if}{/if}{/foreach} aria-describedby="{if $field.description !== ''}{$field.descriptionId} {/if}{$field.id}-count {$field.errorId}" data-char-counter="{$field.id}-count">{$element->getValueOutput()}</textarea>
<p id="{$field.id}-count" class="field-description text-right" data-max="{$max}">{$length} de {$max} caracteres</p>
