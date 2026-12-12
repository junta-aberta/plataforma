{* An entry of the register: new or existing (its number, the document, the
   entry it answers and the replies to it). *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/correspondencia">← Correspondência</a></p>
    <h1 class="admin-page-title">{if $entity->id}{$entity->directionLabel()|escape} {$entity->code()|escape}{elseif $incoming}Registar uma entrada{else}Registar uma saída{/if}</h1>
    {include file='shared/_flash.tpl'}
    {if $entity->id}
    <div class="mt-16 flex flex-col gap-8 text-m-regular">
        {if $file}<p>Documento: <a href="/ficheiros/{$file->uuid|escape}">{$file->name|escape}</a></p>{/if}
        {if $answered}<p>{if $incoming}Resposta à saída{else}Em resposta à entrada{/if} <a href="/gestao/correspondencia/{$answered->id}">{$answered->code()|escape}</a>.</p>{/if}
        {if $replies_to_this}<p>{if $incoming}Respondida por{else}Resposta recebida:{/if} {foreach $replies_to_this as $reply}<a href="/gestao/correspondencia/{$reply->id}">{$reply->code()|escape}</a>{if !$reply@last}, {/if}{/foreach}.</p>{/if}
        {if $incoming}<p><a href="/gestao/correspondencia/nova?resposta={$entity->id}">Registar a resposta (saída)</a></p>{/if}
    </div>
    {/if}
    <div class="mt-24">
        {Form->open form='Correspondence.CorrespondenceEntry/Main'}
            <div class="admin-form-fields">
                {Form->field name='entry_on'}
                {Form->field name='medium'}
                {Form->field name='party'}
                {Form->field name='party_reference'}
                {Form->field name='subject'}
                {Form->field name='summary'}
                {Form->field name='reply_to_id'}
                {if $incoming}
                {Form->field name='assignee_id'}
                {Form->field name='due_on'}
                {Form->field name='done'}
                {/if}
                {Form->field name='document'}
                <div class="flex flex-wrap gap-16"><button type="submit" class="button">{if $entity->id}Guardar{else}Registar{/if}</button></div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
