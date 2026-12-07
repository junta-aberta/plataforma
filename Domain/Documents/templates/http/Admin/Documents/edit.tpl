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
                {$currentFileName = ''}{$currentFileUrl = ''}{$currentFileInfo = ''}
                {if $current_file}
                    {$currentFileName = $current_file->original_name}
                    {$currentFileUrl = "/ficheiros/`$current_file->uuid`"}
                    {capture assign=currentFileInfo}{Content->fileInfo name=$current_file->original_name bytes=$current_file->size}{/capture}
                {/if}
                {include file='Admin/shared/_file_chooser.tpl' fc_id='document-file' fc_name='file[]' fc_accept=$file_accept fc_label='Ficheiro' fc_required=!$current_file fc_hint="`$file_types`, até `$max_file_megabytes` MB." fc_error=$file_error fc_current_name=$currentFileName fc_current_url=$currentFileUrl fc_current_info=$currentFileInfo}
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
