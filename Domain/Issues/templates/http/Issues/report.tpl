{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/ocorrencias">← Ocorrências</a></p>
    <h1 class="mt-16 text-2xl-bold">Reportar uma ocorrência</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os campos com * são obrigatórios. Numa emergência, ligue 112.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Issues.Issue/Report'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='category'}
                {Form->render field='description'}

                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Onde é</legend>
                    {Form->render field='address'}
                    {Form->render field='landmark'}
                    {Form->render field='latitude'}
                    {Form->render field='longitude'}
                    {Form->render field='location_accuracy'}
                    {* Shown by junta-aberta.js only when the browser has geolocation. *}
                    <div data-geolocation hidden>
                        <button type="button" class="button button-secondary" data-geolocation-button>Usar a minha localização</button>
                        <p class="mt-8 text-s-regular text-neutral-800" data-geolocation-status role="status" aria-live="polite"></p>
                    </div>
                </fieldset>

                <div class="field-group">
                    <label for="issue-photos" class="field-label">Fotografias</label>
                    <p id="issue-photos-description" class="field-description">Opcional. Até {$max_photos} fotografias ({$photo_types}, até {$max_photo_megabytes} MB cada). Evite que se vejam caras ou matrículas.</p>
                    <input type="file" id="issue-photos" name="photos[]" multiple accept="{$photo_accept|escape}" class="field-file" aria-describedby="issue-photos-description issue-photos-error"{if $photo_error} aria-invalid="true"{/if}>
                    <p id="issue-photos-error" class="field-error">{if $photo_error}{$photo_error|escape}{/if}</p>
                </div>

                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Contacto</legend>
                    {Form->render field='reporter_name'}
                    {Form->render field='reporter_email'}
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
