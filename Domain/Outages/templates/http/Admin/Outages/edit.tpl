{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Cortes</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar corte{else}Novo corte{/if}</h1>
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
    <div class="mt-32 max-w-prose">
        {Form->open form='Outages.Outage/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='kind'}
                {Form->render field='area'}
                {Form->render field='starts_at'}
                {Form->render field='ends_at'}
                {Form->render field='operator'}
                {Form->render field='source_url'}
                {Form->render field='notes'}
                {Form->render field='published'}
                {if $entity->notified_at}<p class="text-m-regular">Já enviado por email em {Content->date value=$entity->notified_at format='datetime'}.</p>{else}{Form->render field='notify'}{/if}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
