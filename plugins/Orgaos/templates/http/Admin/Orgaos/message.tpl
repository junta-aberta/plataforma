{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/orgaos/mandatos/{$term->id}">← Mandato {$term->name|escape}</a></p>
    <h1 class="admin-page-title">Mensagem do presidente</h1>
    {if $president}
    <p class="mt-8 text-m-regular text-neutral-800">Assinada por {$president->name|escape}, {$president->role|escape}.</p>
    {else}
    <p class="mt-8 text-m-regular text-neutral-800">O mandato ainda não tem presidente no executivo: a mensagem aparece sem assinatura até o acrescentar.</p>
    {/if}
    <div class="mt-24">
        {Form->open form='Orgaos.OfficeTerm/Message'}
            <div class="admin-form-fields">
                {Form->field name='president_message'}
                {Form->field name='president_message_on_home'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/orgaos/mandatos/{$term->id}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
