{* Photos of a content form (App\Controller\Admin\Traits\ManagesPhotos and
   App\Form\Traits\ImageFieldsTrait::fieldsPhotos()), inside {Form->open}: the
   photos field (the cover, the order and the description of each), the
   warning when the cover is too small for the large use (from the server for
   the saved cover; from public/js/junta-aberta.js for the first photo sent
   while there is none) and the point of interest of the cover, over its
   preview. *}
<fieldset class="flex flex-col gap-24" data-image-field data-large-min-width="{$image_large_min.width}" data-large-min-height="{$image_large_min.height}"{if $current_image} data-has-image{/if}>
    <legend class="text-l-bold">{if isset($image_legend)}{$image_legend|escape}{else}Fotografias{/if}</legend>
    <div class="flex flex-col gap-8">
        {Form->field name='photos'}
        <p class="field-description">Para {$image_large_use|escape}, a capa precisa de pelo menos {$image_large_min.width} × {$image_large_min.height} píxeis, na horizontal; mais pequena, aparece só em tamanho pequeno.</p>
        {if $image_warning}<p class="callout is-warning is-compact mt-8">{$image_warning|escape}</p>{/if}
        <p class="callout is-warning is-compact mt-8" data-image-size-warning aria-live="polite" hidden></p>
    </div>
    {if $current_image}
    <div class="flex flex-col gap-8">
        <p class="field-label" aria-hidden="true">Ponto de interesse da capa</p>
        <p class="field-description">A parte da fotografia que fica sempre à vista quando é recortada (miniaturas, grelha, destaque grande). Agora: <strong class="text-neutral-900">{$focus_label|escape}</strong>.</p>
        {Form->field name='image_focus'}
    </div>
    {/if}
</fieldset>
