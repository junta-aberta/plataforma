{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/servicos">← Serviços</a></p>
    <h1 class="admin-page-title">Assinatura dos documentos</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Quem assina os atestados e as declarações emitidos a partir de agora. A assinatura digitalizada fica guardada como ficheiro privado e só aparece nos PDF.</p>
    <div class="mt-24">
        {Form->open form='Services.Signature/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='signatory_name'}
                {Form->render field='signatory_role'}
                <div class="field-group">
                    <label for="document-signature" class="field-label">Assinatura digitalizada</label>
                    <p id="document-signature-description" class="field-description">{if $has_signature}Já existe uma assinatura. Escolha um ficheiro só para a substituir.{else}Imagem PNG ou JPG da assinatura, de preferência com fundo transparente (até 2 MB).{/if}</p>
                    <input type="file" id="document-signature" name="signature[]" accept="{$signature_accept|escape}" class="field-file" aria-describedby="document-signature-description document-signature-error"{if $signature_error} aria-invalid="true"{/if}>
                    <p id="document-signature-error" class="field-error">{if $signature_error}{$signature_error|escape}{/if}</p>
                </div>
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/servicos" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
