{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/ocorrencias">← Ocorrências</a></p>
    <h1 class="mt-16 text-2xl-bold">Reportar uma ocorrência</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os campos com * são obrigatórios. Numa emergência, ligue 112.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Issues.Issue/Report'}
            <div class="flex flex-col gap-24">
                {Form->field name='category'}
                {Form->field name='description'}

                {* Shown by junta-aberta.js only when the browser has geolocation. *}
                {capture name='geolocation'}
                    <div data-geolocation hidden>
                        <button type="button" class="button button-secondary" data-geolocation-button>Usar a minha localização</button>
                        <p class="mt-8 text-s-regular text-neutral-800" data-geolocation-status role="status" aria-live="polite"></p>
                    </div>
                {/capture}
                <div class="flex flex-col gap-24">
                    {* With the freguesia's map: the phone's location and the
                       pin come first, and write the nearest street in the
                       address; without it (or without JavaScript), the address
                       and then the phone's location. *}
                    {if $street_map}
                    {$smarty.capture.geolocation nofilter}
                    {include file='shared/_street_map.tpl'}
                    {/if}
                    {Form->field name='address'}
                    {Form->field name='landmark'}
                    {Form->field name='latitude'}
                    {Form->field name='longitude'}
                    {Form->field name='location_accuracy'}
                    {if !$street_map}
                    {$smarty.capture.geolocation nofilter}
                    {/if}
                </div>

                {Form->field name='photos'}

                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Contacto</legend>
                    {Form->field name='reporter_name'}
                    {Form->field name='reporter_email'}
                </fieldset>

                <p class="text-s-regular text-neutral-800">Os seus dados só são usados pela junta para tratar a ocorrência e para lhe responder.</p>
                <div>
                    <button type="submit" class="button">Enviar</button>
                </div>
            </div>
        {Form->close}
        {include file='shared/_streets_datalist.tpl'}
    </div>
</div>
{/block}
