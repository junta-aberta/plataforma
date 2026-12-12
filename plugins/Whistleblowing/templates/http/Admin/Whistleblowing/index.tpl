{* The reporting channel, management: the open reports (oldest first, with
   the deadline of the measures) or the concluded ones. Never what was
   reported nor who reported it in the list. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Canal de denúncia</h1>
        <a href="/gestao/denuncias/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Registar uma denúncia</a>
    </div>
    {include file='shared/_flash.tpl'}
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Confidencial: cada abertura de uma denúncia fica registada na auditoria. As medidas são comunicadas a quem denunciou no prazo máximo de três meses desde a receção. <a href="/gestao/denuncias/configuracao">Configuração</a></p>
    <nav aria-label="Estado" class="mt-16 flex flex-wrap gap-16 text-m-regular">
        {if $closed}<a href="/gestao/denuncias">Em curso</a><span aria-current="page" class="font-semibold">Concluídas e arquivadas</span>{else}<span aria-current="page" class="font-semibold">Em curso</span><a href="/gestao/denuncias?estado=concluidas">Concluídas e arquivadas</a>{/if}
    </nav>
    {if $rows}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <caption class="sr-only">{if $closed}Denúncias concluídas e arquivadas{else}Denúncias em curso{/if}</caption>
            <thead><tr><th scope="col">Referência</th><th scope="col">Recebida</th><th scope="col">Assunto</th><th scope="col">Estado</th><th scope="col">{if $closed}Concluída{else}Medidas{/if}</th></tr></thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="/gestao/denuncias/{$row.report->id}" class="font-semibold">{$row.report->reference|escape}</a></td>
                    <td>{Content->date value=$row.report->received_at format='date'}<br><span class="text-s-regular">{$row.report->channelLabel()|escape}</span></td>
                    <td>{$row.report->categoryLabel()|escape}</td>
                    <td>{$row.report->statusLabel()|escape}</td>
                    <td>
                        {if $closed}{Content->date value=$row.report->closed_at format='date'}
                        {elseif $row.report->measures_at}Comunicadas a {Content->date value=$row.report->measures_at format='date'}
                        {elseif $row.late}<strong class="text-danger-700">Prazo passou a {Content->date value=$row.due format='date'}</strong>
                        {else}Até {Content->date value=$row.due format='date'}{if $row.soon} <strong>(menos de 15 dias)</strong>{/if}{/if}
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {else}
    <p class="mt-24 text-m-regular">{if $closed}Nenhuma denúncia concluída.{else}Nenhuma denúncia em curso.{/if}</p>
    {/if}
</div>
{/block}
