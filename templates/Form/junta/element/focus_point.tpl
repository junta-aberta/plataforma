{* Point of interest of an image: nine radio buttons laid out over the preview
   of the image (3 × 3), as dots; the chosen one is larger. The preview is the
   element's data-image attribute (the current image; public/js/junta-aberta.js
   puts there the file just chosen). Without an image the grid is not shown
   (the radios stay, with their labels, for whoever has no preview). The
   legend is the element's label, for screen readers; the help is written by
   the template that renders the field. *}
{block name='label'}{/block}
{block name='element'}
    {$image = $element->attrs()->get('data-image')}
    <fieldset class="focus-grid-field" data-focus-grid{if !$image} data-empty{/if}>
        <legend class="sr-only">{$element->label()|escape}</legend>
        <div class="focus-grid-frame">
            <img src="{if $image}/{$image|escape}{/if}" alt="" class="focus-grid-image" data-focus-image{if !$image} hidden{/if}>
            <div class="focus-grid">
                {foreach $element->options()->get() as $option}
                <label for="{$option->id()}" class="focus-grid-cell">
                    <input type="radio" id="{$option->id()}" name="{$element->attrs()->name()}" value="{$option->value()|escape}" class="focus-grid-input"{if $option->checked()} checked{/if} data-focus-label="{$option->label()|escape}">
                    <span class="focus-grid-dot" aria-hidden="true"></span>
                    <span class="sr-only">Ponto de interesse {$option->label()|lower|escape}</span>
                </label>
                {/foreach}
            </div>
        </div>
    </fieldset>
{/block}
