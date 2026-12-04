{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{if $entity->id}{$content_url}/{$entity->id}{else}{$content_url}{/if}">← {if $entity->id}{$entity->name|escape}{else}Feiras e mercados{/if}</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar feira{else}Nova feira{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Markets.Market/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='name'}
                {Form->render field='summary'}
                {Form->render field='description'}
                {Form->render field='place'}
                {Form->render field='schedule'}
                {Form->render field='fee'}
                {Form->render field='applications_open'}
                {Form->render field='applications_until'}
                {Form->render field='published'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
