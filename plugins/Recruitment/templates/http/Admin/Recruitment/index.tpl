{* The procedimentos concursais in the management: the post, the dates of
   the applications, the status, the number of documents and the state on
   the site. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Recrutamento</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo procedimento</a>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os procedimentos concursais publicados em «Recrutamento» no site, com os documentos que a lei manda publicar na página da junta: o aviso de abertura, as listas, as atas do júri e a lista unitária de ordenação final.</p>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Procedimentos concursais</caption>
            <thead>
                <tr>
                    <th scope="col">Procedimento</th>
                    <th scope="col">Candidaturas</th>
                    <th scope="col">Documentos</th>
                    <th scope="col">Site</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$status = $row->status()}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->title|escape}</a>
                        <span class="block text-s-regular text-neutral-800">{$status.label|escape}</span>
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->title|escape}»</span></a>
                            {if $row->published}<span aria-hidden="true">·</span><a href="{$row->url()|escape}">Ver<span class="sr-only"> «{$row->title|escape}» no site</span></a>{/if}
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                        </span>
                    </td>
                    <td>{Content->date value=$row->applications_from} a {Content->date value=$row->applications_until}</td>
                    <td>{if isset($documents[$row->id])}{$documents[$row->id]|count}{else}0{/if}</td>
                    <td><span class="admin-tag {if $row->published}admin-tag-published{else}admin-tag-draft{/if}">{if $row->published}Publicado{else}Rascunho{/if}</span></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há procedimentos.</p>
    {/if}
</div>
{/block}
