{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Reuniões e sessões</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar reunião ou sessão{else}Nova reunião ou sessão{/if}</h1>
    {include file='shared/_flash.tpl'}
    <div class="mt-24">
        {Form->open form='Meetings.Meeting/Main'}
            <div class="admin-form-fields">
                {Form->field name='orgao'}
                {Form->field name='kind'}
                {Form->field name='starts_at'}
                {Form->field name='place'}
                {Form->field name='public'}
                {Form->field name='agenda'}
                {Form->field name='notes'}
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Documentos</legend>
                    <p class="text-m-regular text-neutral-800 max-w-prose">A convocatória antes da reunião; a ata depois de aprovada. Uma nova convocatória ou ata substitui a anterior.</p>
                    {Form->field name='convocation'}
                    {Form->field name='minutes'}
                    {if $unattached_minutes && empty($documents.minutes)}{Form->field name='existing_minutes'}{/if}
                    {Form->field name='others'}
                </fieldset>
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Cancelamento e publicação</legend>
                    {Form->field name='cancelled'}
                    {Form->field name='cancel_reason'}
                    {Form->field name='published'}
                </fieldset>
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
    {if !empty($documents)}
    <section aria-labelledby="meeting-documents" class="mt-48">
        <h2 id="meeting-documents" class="text-l-bold">Documentos no site</h2>
        <ul class="mt-16 flex flex-col gap-16 list-none">
            {foreach $documents as $kind => $items}
            {foreach $items as $document}
            <li class="flex flex-wrap items-center gap-16">
                <span><span class="text-s-semibold">{if $kind === 'convocation'}Convocatória{elseif $kind === 'minutes'}Ata{else}Outro documento{/if}:</span>
                <a href="/ficheiros/{$document.file->uuid|escape}">{$document.file->original_name|escape}</a>
                <span class="text-s-regular text-neutral-700">({Content->fileInfo name=$document.file->original_name bytes=$document.file->size})</span></span>
                <form method="post" action="{$content_url}/documentos/{$document.row->id}/apagar">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <button type="submit" class="button button-secondary">Remover<span class="sr-only"> {$document.file->original_name|escape}</span></button>
                </form>
            </li>
            {/foreach}
            {/foreach}
        </ul>
    </section>
    {/if}
</div>
{/block}
