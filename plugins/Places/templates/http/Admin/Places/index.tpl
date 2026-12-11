{* Places of interest in the management, with their cover, category, the
   point on the map (or its absence) and whether they are on the site. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Locais de interesse</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo local</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Locais de interesse</caption>
            <thead>
                <tr>
                    <th scope="col">Local</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">No mapa</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <div class="flex items-center gap-16">
                            {if $row->cover()}{Images->img of=$row sizes='96px' class='gallery-admin-cover' decorative=true}{/if}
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
                    <td data-label="Categoria">{$row->categoryLabel()|escape}</td>
                    <td data-label="No mapa">{if $row->hasPoint()}Sim{else}<span class="admin-tag admin-tag-draft">Sem localização</span>{/if}</td>
                    <td data-label="Estado">{if $row->lacksImageDescription()}<span class="admin-tag admin-tag-draft">Fotografia sem descrição</span> {/if}<span class="admin-tag {if $row->published}admin-tag-published{else}admin-tag-draft{/if}">{if $row->published}No site{else}Escondido{/if}</span></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 max-w-prose text-m-regular text-neutral-800">Ainda não há locais. Cada monumento, capela, miradouro, parque ou festa da freguesia pode ter aqui a sua página, com as fotografias, o ponto no mapa e a informação para quem o visita, e aparece no site em «Locais de interesse».</p>
    {/if}
</div>
{/block}
