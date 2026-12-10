{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Reuniões e sessões</h1>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova reunião ou sessão</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Reuniões e sessões</caption>
            <thead>
                <tr>
                    <th scope="col">Reunião ou sessão</th>
                    <th scope="col">Dia e hora</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Ata</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$status = $row->status()}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->title()|escape}</a>{if !$row->published} <span class="admin-tag admin-tag-draft">Escondida</span>{/if}
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->title()|escape}», {Content->date value=$row->starts_at}</span></a>
                            {if $row->published}<span aria-hidden="true">·</span><a href="/reunioes/{$row->id}">Ver no site<span class="sr-only"> «{$row->title()|escape}», {Content->date value=$row->starts_at}</span></a>{/if}
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->title()|escape}», {Content->date value=$row->starts_at}</span></a>
                        </span>
                    </td>
                    <td data-label="Dia e hora">{Content->date value=$row->starts_at format='datetime'}</td>
                    <td data-label="Estado">{$status.label|escape}</td>
                    <td data-label="Ata">{if !empty($documents[$row->id].minutes)}No site{elseif $status.state === 'past'}<span class="admin-tag admin-tag-soon">Falta a ata</span>{else}—{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 max-w-prose text-m-regular text-neutral-800">Ainda não há reuniões nem sessões. Acrescente a próxima com o dia, a hora, o local e a ordem do dia; depois de aprovada, acrescente a ata na mesma reunião.</p>
    {/if}
</div>
{/block}
