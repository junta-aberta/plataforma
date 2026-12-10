{* Upload control of the 'junta' theme (App\Form\Traits\UploadFieldTrait).

   The dashed box of the file fields ("Escolher ficheiro", the types and the
   size) is the Dropzone area of the NataPHP uploader (nata.form.js): choosing
   or dropping a file sends it at once to the tenant's uploads store, and the
   sent files appear in the box (each with "Remover"). public/js/junta-aberta.js
   makes the box a button for the keyboard (Enter or Space opens the file
   dialog). Its .text-background takes the place of the uploader's own text
   (Upload.js skips its information block when there is one).

   The texts come from the element's widgetOptions: choose, icon, hint,
   fallbackAccept and, for the file the record already has, currentName,
   currentUrl, currentInfo or currentImage and currentAlt. The label is a
   <span id="<id>-label"> (labelable false in Form.themes.junta).

   Without JavaScript the uploader does nothing: the box is only the hint and
   the <noscript> file input of the same name sends the file with the form
   (multipart), read by App\Core\Files\Uploads::fromForm() like the uploaded ones. *}
{$uploadId = $field.id}
{$uploadIcon = $options.icon|default:'document'}
{if $options.currentImage|default:''}
<img src="{$options.currentImage|escape}" alt="{$options.currentAlt|default:'Imagem atual'|escape}" class="file-field-current-image">
{elseif $options.currentName|default:''}
<p class="file-field-current">{include file="file:{$smarty.const.ROOT}templates/http/shared/_icon.tpl" name='document' size=20}<span>Atual: {if $options.currentUrl|default:''}<a href="{$options.currentUrl|escape}">{$options.currentName|escape}</a>{else}{$options.currentName|escape}{/if}{if $options.currentInfo|default:''} <span class="admin-muted">({$options.currentInfo|escape})</span>{/if}</span></p>
{/if}
<input type="hidden" name="{$element->attributes()->name()}" class="remove-me">
<div{foreach $attributes as $attrName => $attrValue}{if $attrName !== 'aria-labelledby' && $attrName !== 'aria-describedby' && $attrValue !== null && $attrValue !== false} {$attrName|escape}{if $attrValue !== true}="{$attrValue|escape}"{/if}{/if}{/foreach} aria-labelledby="{$uploadId}-label {$uploadId}-choose" aria-describedby="{$uploadId}-hint {$uploadId}-error">
    <div class="text-background upload-field-box">
        {include file="file:{$smarty.const.ROOT}templates/http/shared/_icon.tpl" name=$uploadIcon size=24}
        <span id="{$uploadId}-choose" class="text-m-semibold upload-field-choose">{$options.choose|default:'Escolher ficheiro'|escape}</span>
        <span id="{$uploadId}-hint" class="text-s-regular admin-muted">{$options.hint|default:''|escape}<span class="upload-field-drop"> Arraste para aqui ou clique para escolher.</span></span>
    </div>
</div>
<noscript>
    <input type="file" id="{$uploadId}-file" name="{$element->name()|escape}[]" accept="{$options.fallbackAccept|default:''|escape}"{if $element->multiple()} multiple{/if} class="upload-field-fallback" aria-labelledby="{$uploadId}-label" aria-describedby="{$uploadId}-hint {$uploadId}-error">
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
