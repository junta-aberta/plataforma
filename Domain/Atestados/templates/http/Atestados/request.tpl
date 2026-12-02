{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/atestados">← Atestados</a></p>
    <h1 class="mt-16 text-2xl-bold">Pedir um atestado</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os campos com * são obrigatórios. A junta confirma os dados antes de emitir o atestado e pode pedir-lhe documentos.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Atestados.AtestadoRequest/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='type'}
                {Form->render field='full_name'}
                {Form->render field='tax_number'}
                {Form->render field='address'}
                {Form->render field='resident_since'}
                {Form->render field='purpose'}
                {Form->render field='details'}

                <div class="field-group">
                    <label for="atestado-attachments" class="field-label">Documentos</label>
                    <p id="atestado-attachments-description" class="field-description">Opcional. Por exemplo, um comprovativo de morada. Até {$max_attachments} ficheiros ({$attachment_types}, até {$max_attachment_megabytes} MB cada).</p>
                    <input type="file" id="atestado-attachments" name="attachments[]" multiple accept="{$attachment_accept|escape}" class="field-file" aria-describedby="atestado-attachments-description atestado-attachments-error"{if $attachment_error} aria-invalid="true"{/if}>
                    <p id="atestado-attachments-error" class="field-error">{if $attachment_error}{$attachment_error|escape}{/if}</p>
                </div>

                <p class="text-s-regular text-neutral-800">Os dados do pedido só são vistos por quem trata os atestados na junta e servem para emitir o atestado.</p>
                <div>
                    <button type="submit" class="button">Enviar o pedido</button>
                </div>
            </div>
        {Form->close}
        {include file='shared/_streets_datalist.tpl'}
    </div>
</div>
{/block}
