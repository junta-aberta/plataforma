{* Albums of the gallery in the management, with their cover, day, number of
   photos and state. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Galeria</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo álbum</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Álbuns</caption>
            <thead>
                <tr>
                    <th scope="col">Álbum</th>
                    <th scope="col">Fotografias</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                {$count = $row->allPhotos()|count}
                <tr>
                    <td>
                        <div class="flex items-center gap-16">
                            {if $row->cover()}{Images->img of=$row sizes='96px' class='gallery-admin-cover' decorative=true}{/if}
                            <div>
                                <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->title|escape}</a>
                                {if $row->taken_on}<span class="block text-s-regular text-neutral-800">{Content->date value=$row->taken_on format='date'}</span>{/if}
                                <span class="admin-row-actions">
                                    <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->title|escape}»</span></a>
                                    {if $row->published}<span aria-hidden="true">·</span><a href="{$row->url()|escape}">Ver<span class="sr-only"> «{$row->title|escape}» no site</span></a>{/if}
                                    <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                                </span>
                            </div>
                        </div>
                    </td>
                    <td>{$count}{if $row->lacksImageDescription()} <span class="admin-tag admin-tag-draft">Fotografia sem descrição</span>{/if}</td>
                    <td><span class="admin-tag {if $row->published}admin-tag-published{else}admin-tag-draft{/if}">{if $row->published}Publicado{else}Rascunho{/if}</span></td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há álbuns.</p>
    {/if}
</div>
{/block}
