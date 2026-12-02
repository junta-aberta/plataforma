{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/orgaos">← Órgãos</a></p>
    <div class="mt-16 flex flex-wrap items-center justify-between gap-16">
        <h1 class="text-2xl-bold">Mandato {$term->name|escape}</h1>
        <a href="/gestao/orgaos/mandatos/{$term->id}/editar" class="button button-secondary">Editar o mandato</a>
    </div>
    <p class="mt-8 text-m-regular text-neutral-800">Desde {Content->date value=$term->startDate()}{if $term->endDate()} até {Content->date value=$term->endDate()}{/if}.</p>
    {include file='shared/_flash.tpl'}

    {foreach $orgaos as $key => $label}
    <section aria-labelledby="term-{$key}" class="mt-48">
        <div class="flex flex-wrap items-center justify-between gap-16">
            <h2 id="term-{$key}" class="text-xl-bold">{$label|escape}</h2>
            <a href="/gestao/orgaos/mandatos/{$term->id}/membros/novo?orgao={$key}" class="button">Novo membro<span class="sr-only"> em {$label|escape}</span></a>
        </div>
        {if $groups[$key]}
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Ordem</th>
                        <th scope="col">Nome</th>
                        <th scope="col">Cargo</th>
                        <th scope="col">Lista ou partido</th>
                        <th scope="col"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $groups[$key] as $member}
                    <tr>
                        <td>{$member->position}</td>
                        <td><a href="/gestao/orgaos/membros/{$member->id}/editar" class="text-m-semibold">{$member->name|escape}</a></td>
                        <td>{$member->role|escape}</td>
                        <td>{$member->party|escape|default:'—'}</td>
                        <td><a href="/gestao/orgaos/membros/{$member->id}/apagar">Apagar<span class="sr-only"> {$member->name|escape}</span></a></td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Ainda sem membros.</p>
        {/if}
    </section>
    {/foreach}
</div>
{/block}
