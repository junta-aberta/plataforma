{* Pagination of the lists ($pagination from App::_pagination(); `query` keeps
   the other parameters of the list, e.g. "estado=resolvidas"). *}
{if $pagination.pages > 1}
{if $pagination.query}{$base = "`$pagination.path`?`$pagination.query`"}{$join = '&'}{else}{$base = $pagination.path}{$join = '?'}{/if}
<nav aria-label="Paginação" class="mt-48 flex flex-wrap items-center justify-between gap-16 border-t-2 border-neutral-200 pt-24">
    {if $pagination.previous}
    <a href="{$base|escape}{if $pagination.previous > 1}{$join}page={$pagination.previous}{/if}" rel="prev" class="text-m-semibold">← Página anterior</a>
    {else}
    <span></span>
    {/if}
    <span class="text-m-regular text-neutral-800">Página {$pagination.page} de {$pagination.pages}</span>
    {if $pagination.next}
    <a href="{$base|escape}{$join}page={$pagination.next}" rel="next" class="text-m-semibold">Página seguinte →</a>
    {else}
    <span></span>
    {/if}
</nav>
{/if}
