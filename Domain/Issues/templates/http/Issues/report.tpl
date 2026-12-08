{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/ocorrencias">← Ocorrências</a></p>
    <h1 class="mt-16 text-2xl-bold">Reportar uma ocorrência</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os campos com * são obrigatórios. Numa emergência, ligue 112.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Issues.Issue/Report'}
            <div class="flex flex-col gap-24">
                {Form->field name='form_error'}
                {Form->field name='category'}
                {Form->field name='description'}

                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Onde é</legend>
                    {Form->field name='address'}
                    {Form->field name='landmark'}
                    {Form->field name='latitude'}
                    {Form->field name='longitude'}
                    {Form->field name='location_accuracy'}
                    {* Shown by junta-aberta.js only when the browser has geolocation. *}
                    <div data-geolocation hidden>
                        <button type="button" class="button button-secondary" data-geolocation-button>Usar a minha localização</button>
                        <p class="mt-8 text-s-regular text-neutral-800" data-geolocation-status role="status" aria-live="polite"></p>
                    </div>
                </fieldset>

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
