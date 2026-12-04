{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/cemiterio">← Cemitério</a></p>
    <div class="mt-16 flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">{$plot->label()|escape}</h1>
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
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Óbito</th>
                        <th scope="col">Inumação</th>
                        <th scope="col">Situação</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $burials as $burial}
                    <tr>
                        <td><a href="/gestao/cemiterio/inumacoes/{$burial->id}/editar" class="text-m-semibold">{$burial->deceased_name|escape}</a></td>
                        <td>{if $burial->died_on}{Content->date value=$burial->died_on format='date'}{else}—{/if}</td>
                        <td>{Content->date value=$burial->buried_on format='date'}</td>
                        <td>{if $burial->isStillBuried()}Sepultada{else}{$burial->removalLabel()|escape} a {Content->date value=$burial->removed_on format='date'}{if $burial->destination} ({$burial->destination|escape}){/if}{/if}</td>
                        <td><a href="/gestao/cemiterio/inumacoes/{$burial->id}/apagar">Apagar<span class="sr-only"> o registo de {$burial->deceased_name|escape}</span></a></td>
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
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Titular</th>
                        <th scope="col">Concessão</th>
                        <th scope="col">Período</th>
                        <th scope="col">Referência</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $concessions as $concession}
                    <tr>
                        <td><a href="/gestao/cemiterio/concessoes/{$concession->id}/editar" class="text-m-semibold">{$concession->holder_name|escape}</a>{if $concession->isCurrent($today)} <span class="status-badge status-done">Em vigor</span>{/if}</td>
                        <td>{$concession->kindLabel()|escape}</td>
                        <td>{Content->date value=$concession->starts_on format='date'}{if $concession->ends_on} a {Content->date value=$concession->ends_on format='date'}{/if}</td>
                        <td>{$concession->reference|default:'—'|escape}</td>
                        <td><a href="/gestao/cemiterio/concessoes/{$concession->id}/apagar">Apagar<span class="sr-only"> a concessão de {$concession->holder_name|escape}</span></a></td>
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
