{* Associations and institutions in the management, with the logo, the
   kind, whether the seat is on the map and whether they are on the site. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Associações e instituições</h1>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova associação</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Associações e instituições</caption>
            <thead>
                <tr>
                    <th scope="col">Associação ou instituição</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Sede no mapa</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <div class="flex items-center gap-16">
                            {if $row->cover()}{Images->img of=$row sizes='64px' class='association-admin-logo' decorative=true}{/if}
                            <div>
                                <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->name|escape}</a>
                                <span class="admin-row-actions">
                                    <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->name|escape}»</span></a>
                                    {if $row->published}<span aria-hidden="true">·</span><a href="{$row->url()|escape}">Ver no site<span class="sr-only"> «{$row->name|escape}»</span></a>{/if}
                                    <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->name|escape}»</span></a>
                                </span>
                            </div>
                        </div>
                    </td>
                    <td data-label="Tipo">{$row->kindLabel()|escape}</td>
                    <td data-label="Sede no mapa">{if $row->hasPoint()}Sim{else}Não{/if}</td>
                    <td data-label="Estado"><span class="admin-tag {if $row->published}admin-tag-published{else}admin-tag-draft{/if}">{if $row->published}No site{else}Escondida{/if}</span></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 max-w-prose text-m-regular text-neutral-800">Ainda não há associações nem instituições. Cada clube, banda, agrupamento de escuteiros, associação de pais ou instituição de apoio social da freguesia pode ter aqui o seu cartão, com o logótipo, o que faz e os contactos, e aparece no site em «Associações e instituições».</p>
    {/if}
</div>
{/block}
