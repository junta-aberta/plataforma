{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/orgaos">← Órgãos</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">Mandato {$term->name|escape}</h1>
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
        <div class="mt-16 admin-box admin-list">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Cargo</th>
                        <th scope="col">Lista ou partido</th>
                        <th scope="col">Ordem</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $groups[$key] as $member}
                    <tr>
                        <td>
                            <a href="/gestao/orgaos/membros/{$member->id}/editar" class="admin-list-title">{$member->name|escape}</a>
                            <span class="admin-row-actions">
                                <a href="/gestao/orgaos/membros/{$member->id}/editar">Editar<span class="sr-only"> {$member->name|escape}</span></a>
                                <span aria-hidden="true">·</span>
                                <a href="/gestao/orgaos/membros/{$member->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> {$member->name|escape}</span></a>
                            </span>
                        </td>
                        <td data-label="Cargo">{$member->role|escape}</td>
                        <td data-label="Lista ou partido">{$member->party|escape|default:'—'}</td>
                        <td data-label="Ordem">{$member->position}</td>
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
