{* Personalities in the management, with the photo, the area, the years and
   whether they are on the site (a living person without consent is not). *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Personalidades</h1>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova personalidade</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Personalidades</caption>
            <thead>
                <tr>
                    <th scope="col">Personalidade</th>
                    <th scope="col">Área</th>
                    <th scope="col">Anos</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$blocked = $row->isLiving() && !$row->living_consent}
                <tr>
                    <td>
                        <div class="flex items-center gap-16">
                            {if $row->cover()}{Images->img of=$row sizes='96px' class='gallery-admin-cover' decorative=true}{/if}
                            <div>
                                <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->name|escape}</a>
                                <span class="admin-row-actions">
                                    <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->name|escape}»</span></a>
                                    {if $row->published && !$blocked}<span aria-hidden="true">·</span><a href="{$row->url()|escape}">Ver no site<span class="sr-only"> «{$row->name|escape}»</span></a>{/if}
                                    <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->name|escape}»</span></a>
                                </span>
                            </div>
                        </div>
                    </td>
                    <td data-label="Área">{$row->kindLabel()|escape}</td>
                    <td data-label="Anos">{$row->years()|escape}</td>
                    <td data-label="Estado">{if $blocked}<span class="admin-tag admin-tag-draft">Pessoa viva sem consentimento: não aparece</span>{else}<span class="admin-tag {if $row->published}admin-tag-published{else}admin-tag-draft{/if}">{if $row->published}No site{else}Escondida{/if}</span>{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 max-w-prose text-m-regular text-neutral-800">Ainda não há personalidades. Os escritores, os artistas, os benfeitores, os desportistas e as outras pessoas que marcaram a freguesia podem ter aqui o seu cartão, com a fotografia, os anos e quem foram, e uma página com a biografia.</p>
    {/if}
</div>
{/block}
