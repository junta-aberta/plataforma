{* Modules of a freguesia. *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/plataforma/freguesias/{$tenant->id}">← {$tenant->name|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">Módulos</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Platform/Features'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='features'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/plataforma/freguesias/{$tenant->id}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
