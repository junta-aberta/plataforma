{* Create or edit page of a concession or a burial of a plot: the controller
   passes the form (`form_name`) and the order of its fields (`fields`). *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/cemiterio/sepulturas/{$plot->id}">← {$plot->label()|escape}</a></p>
    <h1 class="admin-page-title">{$heading|escape}</h1>
    <div class="mt-24">
        {Form->open form=$form_name}
            <div class="admin-form-fields">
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
