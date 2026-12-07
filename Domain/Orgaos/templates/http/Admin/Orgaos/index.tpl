{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Órgãos</h1>
        <a href="/gestao/orgaos/mandatos/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo mandato</a>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">A composição do executivo e da assembleia em cada mandato. Os mandatos anteriores continuam visíveis no site.</p>
    {include file='shared/_flash.tpl'}
    {if $terms}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Mandato</th>
                    <th scope="col">Início</th>
                    <th scope="col">Fim</th>
                    <th scope="col">Membros</th>
                    <th scope="col"><span class="sr-only">Estado</span></th>
                </tr>
            </thead>
            <tbody>
                {foreach $terms as $term}
                <tr>
                    <td><a href="/gestao/orgaos/mandatos/{$term->id}" class="text-m-semibold">{$term->name|escape}</a></td>
                    <td>{Content->date value=$term->startDate()}</td>
                    <td>{if $term->endDate()}{Content->date value=$term->endDate()}{else}—{/if}</td>
                    <td>{$counts[$term->id]|default:0}</td>
                    <td>{if $term->id == $current_id}<span class="status-badge status-done">Atual</span>{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há mandatos. Comece pelo atual.</p>
    {/if}
</div>
{/block}
