{* Pagination of the lists, as Ágora's (https://zeroheight.com/1be481dc2/p/600b68):
   round arrows and the page numbers, the first, the last and the current one
   with its neighbours, with gaps (…) between them. $pagination comes from
   App::_pagination() (`numbers` from App\Core\Http\PageNumbers; `query` keeps
   the other parameters of the list, e.g. "estado=resolvidas"). An arrow with no
   page behind it is not a link and is hidden from screen readers; on a narrow
   screen the row wraps. *}
{if $pagination.pages > 1}
{if $pagination.query}{$base = "`$pagination.path`?`$pagination.query`"}{$join = '&'}{else}{$base = $pagination.path}{$join = '?'}{/if}
<nav aria-label="Paginação" class="pagination">
    <ul>
        <li>
            {if $pagination.previous}
            <a href="{$base|escape}{if $pagination.previous > 1}{$join}page={$pagination.previous}{/if}" rel="prev" class="pagination-arrow">{include file='shared/_icon.tpl' name='chevron-left' size=20}<span class="sr-only">Página anterior</span></a>
            {else}
            <span class="pagination-arrow is-disabled" aria-hidden="true">{include file='shared/_icon.tpl' name='chevron-left' size=20}</span>
            {/if}
        </li>
        {foreach $pagination.numbers as $number}
        {if $number === null}
        <li class="pagination-gap" aria-hidden="true">…</li>
        {elseif $number === $pagination.page}
        <li><a href="{$base|escape}{if $number > 1}{$join}page={$number}{/if}" aria-current="page" class="pagination-page"><span class="sr-only">Página </span>{$number}</a></li>
        {else}
        <li><a href="{$base|escape}{if $number > 1}{$join}page={$number}{/if}" class="pagination-page"><span class="sr-only">Página </span>{$number}</a></li>
        {/if}
        {/foreach}
        <li>
            {if $pagination.next}
            <a href="{$base|escape}{$join}page={$pagination.next}" rel="next" class="pagination-arrow">{include file='shared/_icon.tpl' name='chevron-right' size=20}<span class="sr-only">Página seguinte</span></a>
            {else}
            <span class="pagination-arrow is-disabled" aria-hidden="true">{include file='shared/_icon.tpl' name='chevron-right' size=20}</span>
            {/if}
        </li>
    </ul>
</nav>
{/if}
