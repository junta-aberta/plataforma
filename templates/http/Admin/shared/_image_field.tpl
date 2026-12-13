{* Image of a content form (App\Controller\Admin\Traits\ManagesImage and
   App\Form\Traits\ImageFieldsTrait), inside {Form->open}: the current image
   with its point of interest, the file (the upload field 'image'), the
   warning when it is too small for the large use (from the server for the
   current image; from public/js/junta-aberta.js as soon as a file is sent),
   the description, the "decorative" mark and "retirar". *}
<fieldset class="flex flex-col gap-24" data-image-field data-large-min-width="{$image_large_min.width}" data-large-min-height="{$image_large_min.height}">
    <legend class="text-l-bold">{if isset($image_legend)}{$image_legend|escape}{else}Imagem{/if}</legend>
    {if $current_image}
    <div class="focus-preview" data-focus-preview>
        <img src="{Images->url path=$current_image}" alt="Imagem atual">
        <span class="focus-marker" aria-hidden="true"></span>
    </div>
    {/if}
    {if $image_warning}<p class="callout is-warning is-compact mt-8">{$image_warning|escape}</p>{/if}
    <div class="flex flex-col gap-8">
        {Form->field name='image'}
        <p class="field-description">Para {$image_large_use|escape}, pelo menos {$image_large_min.width} × {$image_large_min.height} píxeis, na horizontal; mais pequena, aparece só em tamanho pequeno.</p>
        <p class="callout is-warning is-compact mt-8" data-image-size-warning aria-live="polite" hidden></p>
    </div>
    {Form->field name='image_alt'}
    {Form->field name='image_decorative'}
    <fieldset class="focus-picker" aria-describedby="image-focus-description">
        <legend class="field-label">Ponto de interesse</legend>
        <p id="image-focus-description" class="field-description">A parte da imagem que fica sempre à vista quando é recortada (miniaturas, grelha, destaque grande).</p>
        {Form->field name='image_focus'}
    </fieldset>
    {if $current_image}{Form->field name='remove_image'}{/if}
</fieldset>
