{* Upload element of the 'junta' theme (App\Form\Traits\UploadFieldTrait).

   The dashed box of the file fields ("Escolher ficheiro", the types and the
   size) is the Dropzone area of the NataPHP uploader (nata.form.js): choosing
   or dropping a file sends it at once to the tenant's uploads store, and the
   sent files appear in the box (each with "Remover"). public/js/junta-aberta.js
   makes the box a button for the keyboard (Enter or Space opens the file
   dialog). Its .text-background takes the place of the uploader's own text
   (Upload.js skips its information block when there is one).

   Without JavaScript the uploader does nothing: the box is only the hint and
   the <noscript> file input of the same name sends the file with the form
   (multipart), read by App\Core\Files\Uploads::fromForm() like the uploaded ones. *}
{block name='label'}
    {if $element->label()}
        <span id="{$element->attrs()->id()}-label" class="field-label">{$element->label()|escape}{if $element->attrs()->get('data-required-marker')}<span class="field-required" aria-hidden="true"> *</span>{/if}</span>
    {/if}
{/block}
{block name='element'}
    {$uploadId = $element->attrs()->id()}
    {$uploadChoose = $element->attrs()->get('data-choose')}
    {$uploadIcon = $element->attrs()->get('data-icon')|default:'document'}
    {$uploadHint = $element->attrs()->get('data-hint')}
    {$uploadAccept = $element->attrs()->get('data-fallback-accept')}
    {$uploadCurrentImage = $element->attrs()->get('data-current-image')}
    {$uploadCurrentName = $element->attrs()->get('data-current-name')}
    {if $uploadCurrentImage}
    <img src="{$uploadCurrentImage|escape}" alt="{$element->attrs()->get('data-current-alt')|default:'Imagem atual'|escape}" class="file-field-current-image">
    {elseif $uploadCurrentName}
    <p class="file-field-current">{include file="file:{$smarty.const.ROOT}templates/http/shared/_icon.tpl" name='document' size=20}<span>Atual: {if $element->attrs()->get('data-current-url')}<a href="{$element->attrs()->get('data-current-url')|escape}">{$uploadCurrentName|escape}</a>{else}{$uploadCurrentName|escape}{/if}{if $element->attrs()->get('data-current-info')} <span class="admin-muted">({$element->attrs()->get('data-current-info')|escape})</span>{/if}</span></p>
    {/if}
    <input type="hidden" name="{$element->attrs()->name()}" class="remove-me">
    <div {$element->attrs()->remove('data-choose')->remove('data-icon')->remove('data-hint')->remove('data-required-marker')->remove('data-fallback-accept')->remove('data-current-image')->remove('data-current-alt')->remove('data-current-name')->remove('data-current-url')->remove('data-current-info')->addClass('upload-field')->toHtml()} aria-labelledby="{$uploadId}-label {$uploadId}-choose" aria-describedby="{$uploadId}-hint {$uploadId}-error">
        <div class="text-background upload-field-box">
            {include file="file:{$smarty.const.ROOT}templates/http/shared/_icon.tpl" name=$uploadIcon size=24}
            <span id="{$uploadId}-choose" class="text-m-semibold upload-field-choose">{$uploadChoose|escape}</span>
            <span id="{$uploadId}-hint" class="text-s-regular admin-muted">{$uploadHint|escape}<span class="upload-field-drop"> Arraste para aqui ou clique para escolher.</span></span>
        </div>
    </div>
    <noscript>
        <input type="file" id="{$uploadId}-file" name="{$element->name()|escape}[]" accept="{$uploadAccept|escape}"{if $element->multiple()} multiple{/if} class="upload-field-fallback" aria-labelledby="{$uploadId}-label" aria-describedby="{$uploadId}-hint {$uploadId}-error">
    </noscript>
{/block}
