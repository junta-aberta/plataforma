{* Create or edit page of a concession or a burial of a plot: the controller
   passes the form (`form_name`) and the order of its fields (`fields`). *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/cemiterio/sepulturas/{$plot->id}">← {$plot->label()|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">{$heading|escape}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form=$form_name}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {foreach $fields as $field}
                {Form->render field=$field}
                {/foreach}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/cemiterio/sepulturas/{$plot->id}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
