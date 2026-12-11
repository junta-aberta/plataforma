{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Recrutamento</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar procedimento concursal{else}Novo procedimento concursal{/if}</h1>
    {include file='shared/_flash.tpl'}
    <div class="mt-24">
        {Form->open form='Recruitment.RecruitmentProcedure/Main'}
            <div class="admin-form-fields">
                {Form->field name='title'}
                {Form->field name='positions'}
                {Form->field name='employment'}
                {Form->field name='reference'}
                {Form->field name='bep_code'}
                {Form->field name='applications_from'}
                {Form->field name='applications_until'}
                {Form->field name='summary'}
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Acrescentar um documento</legend>
                    <p class="text-m-regular text-neutral-800 max-w-prose">Um documento de cada vez: o aviso de abertura, depois as listas, as atas do júri e a lista unitária de ordenação final, à medida que são publicados. Ao guardar, volta a esta página para acrescentar o seguinte.</p>
                    {Form->field name='document_kind'}
                    {Form->field name='document_title'}
                    {Form->field name='document_on'}
                    {Form->field name='document'}
                </fieldset>
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Estado e publicação</legend>
                    {Form->field name='stage'}
                    {Form->field name='stage_note'}
                    {Form->field name='published'}
                </fieldset>
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Voltar à lista</a>
                </div>
            </div>
        {Form->close}
    </div>
    {if $documents}
    <section aria-labelledby="recruitment-documents" class="mt-48">
        <h2 id="recruitment-documents" class="text-l-bold">Documentos no site</h2>
        <ul class="mt-16 flex flex-col gap-16 list-none">
            {foreach $documents as $document}
            <li class="flex flex-wrap items-center gap-16">
                <span><a href="/ficheiros/{$document.file->uuid|escape}">{$document.title|escape}</a>
                <span class="text-s-regular text-neutral-700">({Content->fileInfo name=$document.file->name bytes=$document.file->size}, publicado a {Content->date value=$document.row->published_on})</span></span>
                <form method="post" action="{$content_url}/documentos/{$document.row->id}/apagar">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <button type="submit" class="button button-secondary">Remover<span class="sr-only"> {$document.title|escape}</span></button>
                </form>
            </li>
            {/foreach}
        </ul>
    </section>
    {/if}
</div>
{/block}
