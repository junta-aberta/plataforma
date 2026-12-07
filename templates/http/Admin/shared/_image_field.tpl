{* Image of a content form (App\Controller\Admin\Traits\ManagesImage and
   App\Form\Traits\ImageFieldsTrait), inside {Form->open}: the file input, the
   current image with its point of interest, the warning when it is too small
   for the large use (from the server for the current image; from
   public/js/junta-aberta.js as soon as a file is chosen), the description, the
   "decorative" mark and "retirar". *}
<fieldset class="flex flex-col gap-24" data-image-field data-large-min-width="{$image_large_min.width}" data-large-min-height="{$image_large_min.height}">
    <legend class="text-l-bold">{if isset($image_legend)}{$image_legend|escape}{else}Imagem{/if}</legend>
    <div class="field-group">
        <label for="content-image" class="field-label">Ficheiro da imagem (opcional)</label>
        <p id="content-image-description" class="field-description">{$image_types|escape}, até 8 MB. Para {$image_large_use|escape}, pelo menos {$image_large_min.width} × {$image_large_min.height} píxeis, na horizontal; mais pequena, aparece só em tamanho pequeno.{if $current_image} Escolha outra só para a substituir.{/if}</p>
        {if $current_image}
        <div class="focus-preview" data-focus-preview>
            <img src="/{$current_image|escape}" alt="Imagem atual">
            <span class="focus-marker" aria-hidden="true"></span>
        </div>
        {/if}
        {if $image_warning}<p class="field-warning">{$image_warning|escape}</p>{/if}
        <input type="file" id="content-image" name="image[]" accept="{$image_accept|escape}" class="field-file" aria-describedby="content-image-description content-image-size content-image-error"{if $image_error} aria-invalid="true"{/if}>
        <p id="content-image-size" class="field-warning" data-image-size-warning aria-live="polite" hidden></p>
        <p id="content-image-error" class="field-error">{if $image_error}{$image_error|escape}{/if}</p>
    </div>
    {Form->render field='image_alt'}
    {Form->render field='image_decorative'}
    <fieldset class="focus-picker" aria-describedby="image-focus-description">
        <legend class="field-label">Ponto de interesse</legend>
        <p id="image-focus-description" class="field-description">A parte da imagem que fica sempre à vista quando é recortada (miniaturas, grelha, destaque grande).</p>
        {Form->render field='image_focus'}
    </fieldset>
    {if $current_image}{Form->render field='remove_image'}{/if}
</fieldset>
