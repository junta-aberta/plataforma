{* Map of the freguesia (App\Controller\App::_streetMap(), public/js/street-map.js),
   when the freguesia has one (`php bin/nata.php freguesia_map`). Everything is
   served by the installation (public/map/, the tiles in public/tenants/<id>/map/).
   Hidden until the script shows it: without JavaScript, nothing is shown.

   In a form, with the hidden latitude, longitude and location_accuracy fields
   and the address field: the pin fills them in. With readonly=true: only the
   pin of $street_map (the issue in the management). *}
{if $street_map}
{assign var='map_readonly' value=$readonly|default:false}
<link rel="stylesheet" href="/map/maplibre-gl.css?v={$street_map_versions.css}">
<div class="street-map{if $map_readonly} street-map-readonly{/if}" data-street-map data-map-config="{$street_map|escape}"{if $map_readonly} data-map-readonly{/if} hidden>
    {if !$map_readonly}
    <p class="text-m-bold">Marque o local no mapa</p>
    <p class="mt-4 mb-8 text-s-regular text-neutral-800">Arraste o marcador até ao sítio do problema, ou toque nesse sítio. A rua mais próxima fica escrita no campo «Onde é?».</p>
    {/if}
    <div class="street-map-frame">
        <div class="street-map-canvas" data-map-canvas></div>
        {if !$map_readonly}<p class="street-map-hint text-s-bold" data-map-hint>Arraste o marcador ou toque no local</p>{/if}
    </div>
    {if !$map_readonly}
    <div class="mt-8 flex flex-wrap gap-8">
        <button type="button" class="button button-secondary" data-map-centre>Marcar este local</button>
        <button type="button" class="button button-secondary" data-map-clear hidden>Tirar o marcador</button>
    </div>
    <p class="mt-8 text-s-regular text-neutral-800" data-map-status role="status" aria-live="polite"></p>
    {/if}
</div>
<script src="/map/pmtiles.js?v={$street_map_versions.pmtiles}" defer></script>
<script type="module" src="/js/street-map.js?v={$street_map_versions.script}"></script>
{/if}
