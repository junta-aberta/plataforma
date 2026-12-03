{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Avisos</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar aviso{else}Novo aviso{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Notices.Notice/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='body'}
                {Form->render field='urgent'}
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Data do acontecimento</legend>
                    {Form->render field='occurs_from'}
                    {Form->render field='occurs_until'}
                </fieldset>
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Publicação no site</legend>
                    {Form->render field='starts_at'}
                    {Form->render field='ends_at'}
                </fieldset>
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
