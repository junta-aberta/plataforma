{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <p class="text-s-regular"><a class="link-standalone" href="/servicos">← Serviços</a></p>
        <h1 class="mt-16 text-2xl-bold">{$service->title|escape}</h1>
        <p class="mt-8 text-l-regular text-neutral-800">{$service->summary|escape}</p>
        {if $service->description}
        <div class="mt-24 text-m-regular">{Content->paragraphs text=$service->description}</div>
        {/if}

        <dl class="mt-32 flex flex-col gap-16 text-m-regular">
            <div>
                <dt class="font-semibold">Como pedir</dt>
                <dd>{$service->requestModeLabel()|escape}.{if $service->allowsOnline() && $service->requiresAccount()} O pedido online precisa de uma conta.{/if}</dd>
            </div>
            {if $service->checksIdentityInPerson()}
            <div>
                <dt class="font-semibold">Identificação</dt>
                <dd>Traga o seu documento de identificação: a junta confirma a sua identidade ao balcão.</dd>
            </div>
            {/if}
            {if $service->requiredDocumentList()}
            <div>
                <dt class="font-semibold">Documentos necessários</dt>
                <dd>
                    <ul class="mt-8 list-disc pl-24">
                        {foreach $service->requiredDocumentList() as $document}<li>{$document|escape}</li>{/foreach}
                    </ul>
                </dd>
            </div>
            {/if}
            {if $service->witnesses > 0}
            <div>
                <dt class="font-semibold">Testemunhas</dt>
                <dd>{if $service->witnesses == 1}Precisa de uma testemunha{else}Precisa de {$service->witnesses} testemunhas{/if}, que vêm à junta consigo com o documento de identificação.{if $service->witnesses_registered} Têm de estar recenseadas nesta freguesia.{/if}</dd>
            </div>
            {/if}
            {if $service->response_days}
            <div>
                <dt class="font-semibold">Prazo de resposta</dt>
                <dd>{if $service->response_days == 1}1 dia útil{else}{$service->response_days} dias úteis{/if}.</dd>
            </div>
            {/if}
            {if $service->retention_months}
            <div>
                <dt class="font-semibold">Conservação dos dados</dt>
                <dd>Os pedidos são apagados {if $service->retention_months == 1}1 mês{else}{$service->retention_months} meses{/if} depois de fechados (<a href="/privacidade">política de privacidade</a>).</dd>
            </div>
            {/if}
            {if $service->fee || $service->feeRows()}
            <div>
                <dt class="font-semibold">Taxa</dt>
                <dd>
                    {if $service->fee}<p>{$service->fee|escape}.</p>{/if}
                    {if $service->feeRows()}
                    <table class="service-fees mt-8">
                        <caption class="sr-only">Taxas por categoria</caption>
                        <thead><tr><th scope="col">Categoria</th><th scope="col">Valor</th></tr></thead>
                        <tbody>
                            {foreach $service->feeRows() as $row}
                            <tr><th scope="row">{$row.label|escape}</th><td>{if $row.amount === null}A definir{else}{$row.amount|escape} €{/if}</td></tr>
                            {/foreach}
                        </tbody>
                    </table>
                    {/if}
                    <p class="mt-8">Paga-se ao balcão.</p>
                </dd>
            </div>
            {/if}
            {if $service->exemptionList()}
            <div>
                <dt class="font-semibold">Isenções</dt>
                <dd>
                    <p>Não pagam a taxa:</p>
                    <ul class="mt-8 list-disc pl-24">
                        {foreach $service->exemptionList() as $exemption}<li>{$exemption|escape}</li>{/foreach}
                    </ul>
                </dd>
            </div>
            {/if}
            {if $service->attendance}
            <div>
                <dt class="font-semibold">Atendimento</dt>
                <dd>{Content->paragraphs text=$service->attendance}</dd>
            </div>
            {/if}
            {if $service->isExternal()}
            <div>
                <dt class="font-semibold">Onde é tratado</dt>
                <dd>{$service->external_system|escape}. A junta trata do pedido por si e avisa-o quando estiver concluído.</dd>
            </div>
            {/if}
        </dl>

        {if $service->allowsOnline()}
        <p class="mt-32"><a href="/servicos/{$service->slug|escape}/pedir" class="button">Pedir online</a></p>
        {if $service->requiresAccount() && !$auth_user}
        <p class="mt-16 text-s-regular text-neutral-800">Ainda não tem conta? <a href="/criar-conta">Crie uma</a>; leva um minuto.</p>
        {/if}
        {/if}
    </div>
</div>
{/block}
