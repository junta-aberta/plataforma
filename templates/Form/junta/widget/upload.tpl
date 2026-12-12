{* Upload control of the 'junta' theme (App\Form\Traits\UploadFieldTrait).

   With JavaScript, the NataPHP uploader as the core draws it: the hidden input
   and the empty box, which nata.form.js fills (its information block with the
   size and the number of files, a card for each sent file, «Capa», the order,
   the description). Nothing here changes its look. Choosing or dropping a file
   sends it at once to the tenant's uploads store; public/js/junta-aberta.js
   only makes the box a button for the keyboard (Enter or Space).

   Around it, what the core does not do: the file the record already has, for
   a field of one file (widgetOptions currentName, currentUrl, currentInfo or
   currentImage and currentAlt), and, without JavaScript, the <noscript> file
   input of the same name, which sends the file with the form (multipart),
   read by App\Core\Files\Uploads::fromForm() like the uploaded ones, with the
   photos the record has (each with its description, «Capa» and «Retirar»).
   The types and the size are the field's description. *}
{$uploadId = $field.id}
{if $options.currentImage|default:''}
<img src="{$options.currentImage|escape}" alt="{$options.currentAlt|default:'Imagem atual'|escape}" class="file-field-current-image">
{elseif $options.currentName|default:''}
<p class="file-field-current">{include file="file:{$smarty.const.ROOT}templates/http/shared/_icon.tpl" name='document' size=20}<span>Atual: {if $options.currentUrl|default:''}<a href="{$options.currentUrl|escape}">{$options.currentName|escape}</a>{else}{$options.currentName|escape}{/if}{if $options.currentInfo|default:''} <span class="admin-muted">({$options.currentInfo|escape})</span>{/if}</span></p>
{/if}
<input type="hidden" name="{$element->attributes()->name()}" class="remove-me">
<div{foreach $attributes as $attrName => $attrValue}{if $attrName !== 'aria-labelledby' && $attrValue !== null && $attrValue !== false} {$attrName|escape}{if $attrValue !== true}="{$attrValue|escape}"{/if}{/if}{/foreach} aria-labelledby="{$uploadId}-label"></div>
<noscript>
    <input type="file" id="{$uploadId}-file" name="{$element->name()|escape}[]" accept="{$options.fallbackAccept|default:''|escape}"{if $element->multiple()} multiple{/if} class="upload-field-fallback" aria-labelledby="{$uploadId}-label" aria-describedby="{$uploadId}-description {$uploadId}-error">
    {if $options.withoutJsInput|default:''}
    <input type="hidden" name="{$options.withoutJsInput|escape}" value="1">
    {if $options.photos|default:[]}
    <ul class="upload-field-photos">
        {foreach $options.photos as $photo}
        <li>
            <img src="{$photo.url|escape}" alt="{$photo.alt|escape}" loading="lazy">
            <label class="text-s-regular" for="{$uploadId}-description-{$photo.id}">Descrição</label>
            <input type="text" id="{$uploadId}-description-{$photo.id}" name="{$options.descriptionInput|escape}[{$photo.id}]" value="{$photo.description|escape}" class="field">
            {if !$options.single}<label class="text-s-regular"><input type="radio" name="{$options.coverInput|escape}" value="{$photo.id}"{if $photo.cover} checked{/if}> Capa</label>{/if}
            <label class="text-s-regular"><input type="checkbox" name="{$options.removeInput|escape}" value="{$photo.id}"> Retirar</label>
        </li>
        {/foreach}
    </ul>
    {/if}
    {/if}
</noscript>
