{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Cortes</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar corte{else}Novo corte{/if}</h1>
    {if $entity->source == 'eredes'}
    <div class="mt-16 max-w-prose panel text-m-regular">
        {if $entity->review == 'pending'}
        <p class="text-m-semibold">Importado da E-REDES, por aprovar.</p>
        <p class="mt-8">Só aparece no site depois de aprovado: marque «Visível no site» e guarde, ou use «Aprovar» na lista. Enquanto está por aprovar, segue as alterações da E-REDES.</p>
        {elseif $entity->review == 'dismissed'}
        <p class="text-m-semibold">Importado da E-REDES e recusado.</p>
        <p class="mt-8">Não aparece no site. Para o publicar, marque «Visível no site» e guarde.</p>
        {else}
        <p class="text-m-semibold">Importado da E-REDES e aprovado.</p>
        <p class="mt-8">As alterações da E-REDES já não mudam este corte: confirme as datas na página da E-REDES se mudarem.</p>
        {/if}
    </div>
    {/if}
    <div class="mt-24">
        {Form->open form='Outages.Outage/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='kind'}
                {Form->field name='area'}
                {Form->field name='starts_at'}
                {Form->field name='ends_at'}
                {Form->field name='operator'}
                {Form->field name='source_url'}
                {Form->field name='notes'}
                {Form->field name='published'}
                {if $entity->notified_at}<p class="text-m-regular">Já enviado por email em {Content->date value=$entity->notified_at format='datetime'}.</p>{else}{Form->field name='notify'}{/if}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
