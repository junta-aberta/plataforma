{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Cortes</h1>
        <div class="flex flex-wrap gap-16">
            <a href="{$content_url}/e-redes" class="button button-secondary">Cortes da E-REDES</a>
            <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo corte</a>
        </div>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os cortes programados de luz, água e outros, a partir dos avisos das entidades. {if $subscribers == 1}1 pessoa recebe{else}{$subscribers} pessoas recebem{/if} os avisos por email.{if $eredes.configured} Os cortes de eletricidade da E-REDES chegam todas as manhãs e só aparecem no site depois de aprovados.{else} <a href="{$content_url}/e-redes">Importar os cortes de eletricidade da E-REDES</a>.{/if}</p>
    {include file='shared/_flash.tpl'}

    {if $pending > 0 || $pending_only}
    <nav aria-label="Filtrar cortes" class="mt-24 flex flex-wrap gap-16 text-m-regular">
        {if $pending_only}<a href="{$content_url}">Todos</a>{else}<span class="text-m-semibold" aria-current="page">Todos</span>{/if}
        {if $pending_only}<span class="text-m-semibold" aria-current="page">Por aprovar ({$pending})</span>{else}<a href="{$content_url}?estado=por-aprovar">Por aprovar ({$pending})</a>{/if}
    </nav>
    {/if}

    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Cortes</caption>
            <thead>
                <tr>
                    <th scope="col">Corte</th>
                    <th scope="col">Quando</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$rowName = $row->kindLabel()}
                <tr{if $row->review == 'pending'} class="is-soon"{/if}>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$rowName|escape}</a>{if $row->source} <span class="admin-muted text-s-regular">· {$row->operator|escape}</span>{/if}
                        <span class="admin-list-meta">{$row->areaText()|truncate:80:'…'|escape}</span>
                        {if $not_listed[$row->id]}<span class="admin-list-meta text-s-semibold">Já não está na lista da E-REDES: confirme se foi adiado ou cancelado.</span>{/if}
                        <span class="admin-row-actions">
                            {if $row->review == 'pending'}
                            <form method="post" action="{$content_url}/{$row->id}/aprovar" class="inline">
                                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                <button type="submit" class="admin-link-button">Aprovar<span class="sr-only"> «{$rowName|escape}»</span></button>
                            </form>
                            <span aria-hidden="true">·</span><form method="post" action="{$content_url}/{$row->id}/recusar" class="inline">
                                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                <button type="submit" class="admin-link-button admin-danger-link">Recusar<span class="sr-only"> «{$rowName|escape}»</span></button>
                            </form>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$rowName|escape}»</span></a>
                            {else}
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$rowName|escape}»</span></a>
                            {if $row->source}
                            {if $row->review != 'dismissed'}<span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Recusar<span class="sr-only"> «{$rowName|escape}»</span></a>{/if}
                            {else}
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$rowName|escape}»</span></a>
                            {/if}
                            {/if}
                        </span>
                    </td>
                    <td data-label="Quando">{Content->period start=$row->starts_at end=$row->ends_at}</td>
                    <td data-label="Estado">
                        {if $row->review}{$reviews[$row->review]|default:$row->review|escape}{elseif $row->published}Publicado{else}Escondido{/if}
                        {if $row->notified_at}<span class="admin-list-meta">Enviado por email</span>{/if}
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {elseif $pending_only}
    <p class="mt-24 text-m-regular text-neutral-800">Não há cortes por aprovar.</p>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há cortes.</p>
    {/if}
    {if $eredes.configured}<p class="mt-32 text-s-regular text-neutral-800">Fonte dos cortes da E-REDES: E-REDES, Portal de Dados Abertos (CC BY 4.0).</p>{/if}
</div>
{/block}
