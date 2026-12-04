{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{if $entity->id}/gestao/cemiterio/sepulturas/{$entity->id}{else}/gestao/cemiterio{/if}">← {if $entity->id}{$entity->label()|escape}{else}Cemitério{/if}</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar sepultura{else}Nova sepultura{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Cemetery.Plot/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='cemetery_id'}
                {Form->render field='section'}
                {Form->render field='number'}
                {Form->render field='type'}
                {Form->render field='status'}
                {Form->render field='notes'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{if $entity->id}/gestao/cemiterio/sepulturas/{$entity->id}{else}/gestao/cemiterio{/if}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
