{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/cemiterio">← Cemitério</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">{$plot->label()|escape}</h1>
        <a href="/gestao/cemiterio/sepulturas/{$plot->id}/editar" class="button button-secondary">Editar</a>
    </div>
    {include file='shared/_flash.tpl'}

    <dl class="mt-24 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular max-w-prose">
        <dt class="font-semibold">Cemitério</dt>
        <dd>{if $cemetery}{$cemetery->name|escape}{else}—{/if}</dd>
        <dt class="font-semibold">Estado</dt>
        <dd>{$plot->statusLabel()|escape}</dd>
        <dt class="font-semibold">Concessão em vigor</dt>
        <dd>{if $current_concession}{$current_concession->kindLabel()|escape}, {$current_concession->holder_name|escape}{if $current_concession->ends_on} (até {Content->date value=$current_concession->ends_on format='date'}){/if}{else}Nenhuma{/if}</dd>
        {if $plot->notes}
        <dt class="font-semibold">Notas</dt>
        <dd>{Content->paragraphs text=$plot->notes}</dd>
        {/if}
    </dl>

    <section aria-labelledby="plot-burials" class="mt-48">
        <div class="flex flex-wrap items-center justify-between gap-16">
            <h2 id="plot-burials" class="text-l-bold">Inumações</h2>
            <a href="/gestao/cemiterio/sepulturas/{$plot->id}/inumacoes/nova" class="button button-secondary">Nova inumação</a>
        </div>
        {if $burials}
        <div class="mt-16 admin-box admin-list">
            <table>
                <caption class="sr-only">Inumações</caption>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Óbito</th>
                        <th scope="col">Inumação</th>
                        <th scope="col">Situação</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $burials as $burial}
                    <tr>
                        <td>
                            <a href="/gestao/cemiterio/inumacoes/{$burial->id}/editar" class="admin-list-title">{$burial->deceased_name|escape}</a>
                            <span class="admin-row-actions">
                                <a href="/gestao/cemiterio/inumacoes/{$burial->id}/editar">Editar<span class="sr-only"> o registo de {$burial->deceased_name|escape}</span></a>
                                <span aria-hidden="true">·</span>
                                <a href="/gestao/cemiterio/inumacoes/{$burial->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> o registo de {$burial->deceased_name|escape}</span></a>
                            </span>
                        </td>
                        <td data-label="Óbito">{if $burial->died_on}{Content->date value=$burial->died_on format='date'}{else}—{/if}</td>
                        <td data-label="Inumação">{Content->date value=$burial->buried_on format='date'}</td>
                        <td data-label="Situação">{if $burial->isStillBuried()}Sepultada{else}{$burial->removalLabel()|escape} a {Content->date value=$burial->removed_on format='date'}{if $burial->destination} ({$burial->destination|escape}){/if}{/if}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Sem inumações registadas.</p>
        {/if}
    </section>

    <section aria-labelledby="plot-concessions" class="mt-48">
        <div class="flex flex-wrap items-center justify-between gap-16">
            <h2 id="plot-concessions" class="text-l-bold">Concessões</h2>
            <a href="/gestao/cemiterio/sepulturas/{$plot->id}/concessoes/nova" class="button button-secondary">Nova concessão</a>
        </div>
        {if $concessions}
        <div class="mt-16 admin-box admin-list">
            <table>
                <caption class="sr-only">Concessões</caption>
                <thead>
                    <tr>
                        <th scope="col">Titular</th>
                        <th scope="col">Concessão</th>
                        <th scope="col">Período</th>
                        <th scope="col">Referência</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $concessions as $concession}
                    <tr>
                        <td>
                            <a href="/gestao/cemiterio/concessoes/{$concession->id}/editar" class="admin-list-title">{$concession->holder_name|escape}</a>{if $concession->isCurrent($today)} <span class="admin-tag admin-tag-published">Em vigor</span>{/if}
                            <span class="admin-row-actions">
                                <a href="/gestao/cemiterio/concessoes/{$concession->id}/editar">Editar<span class="sr-only"> a concessão de {$concession->holder_name|escape}</span></a>
                                <span aria-hidden="true">·</span>
                                <a href="/gestao/cemiterio/concessoes/{$concession->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> a concessão de {$concession->holder_name|escape}</span></a>
                            </span>
                        </td>
                        <td data-label="Concessão">{$concession->kindLabel()|escape}</td>
                        <td data-label="Período">{Content->date value=$concession->starts_on format='date'}{if $concession->ends_on} a {Content->date value=$concession->ends_on format='date'}{/if}</td>
                        <td data-label="Referência">{$concession->reference|default:'—'|escape}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Sem concessões registadas.</p>
        {/if}
    </section>

    <p class="mt-48 text-s-regular"><a href="/gestao/cemiterio/sepulturas/{$plot->id}/apagar">Apagar esta sepultura</a> (só sem concessões nem inumações)</p>
</div>
{/block}
