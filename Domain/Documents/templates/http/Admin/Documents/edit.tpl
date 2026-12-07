{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Documentos</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar documento{else}Novo documento{/if}</h1>
    <div class="mt-24">
        {Form->open form='Documents.Document/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='category'}
                {Form->render field='description'}
                <div class="field-group">
                    <label for="document-file" class="field-label">Ficheiro{if !$current_file}<span class="field-required" aria-hidden="true"> *</span>{/if}</label>
                    <p id="document-file-description" class="field-description">
                        {if $current_file}Atual: <a href="/ficheiros/{$current_file->uuid|escape}">{$current_file->original_name|escape}</a> ({Content->fileInfo name=$current_file->original_name bytes=$current_file->size}). Escolha outro só para o substituir. {/if}{$file_types}, até {$max_file_megabytes} MB.
                    </p>
                    <input type="file" id="document-file" name="file[]" accept="{$file_accept|escape}" class="field-file" aria-describedby="document-file-description document-file-error"{if !$current_file} required{/if}{if $file_error} aria-invalid="true"{/if}>
                    <p id="document-file-error" class="field-error">{if $file_error}{$file_error|escape}{/if}</p>
                </div>
                {Form->render field='published_at'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
