{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/servicos">← Serviços</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">{$service->title|escape}</h1>
        <div class="flex flex-wrap gap-16">
            {if $service->published}<a href="/servicos/{$service->slug|escape}" class="button button-secondary">Ver no site</a>{/if}
            <a href="/gestao/servicos/{$service->id}/editar" class="button">Editar</a>
        </div>
    </div>
    {include file='shared/_flash.tpl'}
    {if $template_note}
    <div class="mt-24 panel max-w-prose">
        <h2 class="text-m-bold">Notas do serviço pronto a usar</h2>
        <p class="mt-8 text-s-regular">{$template_note|escape}</p>
    </div>
    {/if}

    <div class="mt-32 grid gap-48 xl:grid-cols-2">
        <section aria-labelledby="service-settings">
            <h2 id="service-settings" class="text-l-bold">Configuração</h2>
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                <dt class="font-semibold">Site</dt>
                <dd>{if $service->published}Visível{else}Escondido{/if}</dd>
                <dt class="font-semibold">Como se pede</dt>
                <dd>{$service->requestModeLabel()|escape}</dd>
                <dt class="font-semibold">Identidade</dt>
                <dd>{if $service->requiresAccount()}Conta de freguês e identificação presencial{else}Email confirmado, sem conta{/if}</dd>
                <dt class="font-semibold">Testemunhas</dt>
                <dd>{if $service->witnesses > 0}{$service->witnesses}: {$witness_labels|escape}{if $service->witnesses_registered} (recenseadas na freguesia){/if}{else}Nenhuma{/if}</dd>
                <dt class="font-semibold">Tratado</dt>
                <dd>{if $service->isExternal()}Noutro sistema: {$service->external_system|escape}{else}Na plataforma{/if}</dd>
                <dt class="font-semibold">Documento</dt>
                <dd>{if $service->issuesDocument()}{$service->document_title|default:$service->title|escape}, numerado e com código de verificação{else}Não emite{/if}</dd>
                <dt class="font-semibold">Prazo</dt>
                <dd>{if $service->response_days}{$service->response_days} dias úteis{else}—{/if}</dd>
                <dt class="font-semibold">Dados sensíveis</dt>
                <dd>{if $service->restricted}Sim: só quem tem a permissão{else}Não{/if}</dd>
                <dt class="font-semibold">Conservação</dt>
                <dd>{if $service->retention_months}{$service->retention_months} meses depois de fechado{else}Os pedidos nunca são apagados{/if}</dd>
                <dt class="font-semibold">Taxa</dt>
                <dd>{if $service->fee}{$service->fee|escape}{elseif !$service->feeRows()}—{/if}
                    {if $service->feeRows()}
                    <ul class="list-none">
                        {foreach $service->feeRows() as $row}<li>{$row.label|escape}: {if $row.amount === null}<strong>valor por definir</strong>{else}{$row.amount|escape} €{/if}</li>{/foreach}
                    </ul>
                    {/if}
                    {if $service->exemptionList()}<p class="mt-8">{$service->exemptionList()|count} {if $service->exemptionList()|count == 1}isenção{else}isenções{/if}</p>{/if}
                </dd>
                <dt class="font-semibold">Pedidos</dt>
                <dd>{$request_count}</dd>
            </dl>
            {if !$service->feesComplete()}
            <p class="mt-16 callout is-danger">Falta o valor de pelo menos uma categoria da tabela de taxas. Escreva-o em «Editar» antes de publicar o serviço.</p>
            {/if}
            {if $service->issuesDocument()}
            <h3 class="mt-32 text-m-bold">Texto do documento</h3>
            {if $unknown_placeholders}
            <p class="mt-8 callout is-danger">O texto usa {foreach $unknown_placeholders as $key}<code>{literal}{{/literal}{$key|escape}{literal}}{/literal}</code>{if !$key@last}, {/if}{/foreach}, que não {if count($unknown_placeholders) == 1}é uma pergunta{else}são perguntas{/if} deste serviço. Corrija o texto ou acrescente a pergunta antes de emitir documentos.</p>
            {/if}
            <div class="mt-8 panel text-s-regular">{Content->paragraphs text=$service->document_text}</div>
            <p class="mt-8 text-s-regular text-neutral-800">Além das chaves das perguntas: {foreach $document_placeholders as $key => $meaning}<code>{literal}{{/literal}{$key|escape}{literal}}{/literal}</code> ({$meaning|escape}){if !$meaning@last}, {/if}{/foreach}.</p>
            {/if}
            {if $request_count == 0}
            <p class="mt-24"><a href="/gestao/servicos/{$service->id}/apagar">Apagar este serviço</a></p>
            {/if}
        </section>

        <section aria-labelledby="service-fields">
            <div class="flex flex-wrap items-center justify-between gap-16">
                <h2 id="service-fields" class="text-l-bold">Formulário online</h2>
                {if $service->allowsOnline()}<a href="/gestao/servicos/{$service->id}/campos/novo" class="button button-secondary">Nova pergunta</a>{/if}
            </div>
            {if !$service->allowsOnline()}
            <p class="mt-16 text-m-regular text-neutral-800">Este serviço só se pede presencialmente. Para ter formulário online, edite-o e mude «Como se pede».</p>
            {else}
            <p class="mt-8 text-s-regular text-neutral-800">O nome{if !$service->requiresAccount()}, o email{/if} e o telefone são sempre pedidos{if $service->witnesses > 0}, tal como os dados das testemunhas{/if}, e o freguês pode juntar documentos.</p>
            {if $fields}
            <ol class="mt-16 flex flex-col gap-16 list-none">
                {foreach $fields as $field}
                <li class="panel flex flex-wrap items-center gap-16">
                    <div class="flex-1">
                        <a href="/gestao/servicos/campos/{$field->id}/editar" class="text-m-semibold">{$field->label|escape}</a>{if $field->required} *{/if}
                        <p class="mt-8 text-s-regular text-neutral-800">{$field->typeLabel()|escape} · <code>{literal}{{/literal}{$field->field_key|escape}{literal}}{/literal}</code></p>
                        {if isset($conditions[$field->id])}
                        <p class="mt-8 text-s-regular{if $conditions[$field->id].broken} callout is-danger{else} text-neutral-800{/if}">Só quando {$conditions[$field->id].text|escape}.{if $conditions[$field->id].broken} Essa resposta já não existe: a pergunta nunca aparece. Edite-a e escolha outra.{/if}</p>
                        {/if}
                    </div>
                    <div class="flex flex-wrap gap-8">
                        {if !$field@first}
                        <form method="post" action="/gestao/servicos/campos/{$field->id}/subir">
                            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                            <button type="submit" class="button button-secondary">Subir<span class="sr-only"> «{$field->label|escape}»</span></button>
                        </form>
                        {/if}
                        {if !$field@last}
                        <form method="post" action="/gestao/servicos/campos/{$field->id}/descer">
                            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                            <button type="submit" class="button button-secondary">Descer<span class="sr-only"> «{$field->label|escape}»</span></button>
                        </form>
                        {/if}
                        <a href="/gestao/servicos/campos/{$field->id}/apagar" class="button button-secondary">Apagar<span class="sr-only"> «{$field->label|escape}»</span></a>
                    </div>
                </li>
                {/foreach}
            </ol>
            {else}
            <p class="mt-16 text-m-regular text-neutral-800">Ainda sem perguntas próprias.</p>
            {/if}
            {/if}
        </section>
    </div>
</div>
{/block}
