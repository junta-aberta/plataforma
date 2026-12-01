{* Pagination of the public lists ($pagination from App::_paginatePublic()). *}
{if $pagination.pages > 1}
<nav aria-label="Paginação" class="mt-48 flex flex-wrap items-center justify-between gap-16 border-t-2 border-neutral-200 pt-24">
    {if $pagination.previous}
    <a href="{$pagination.path|escape}{if $pagination.previous > 1}?page={$pagination.previous}{/if}" rel="prev" class="text-m-semibold">← Página anterior</a>
    {else}
    <span></span>
    {/if}
    <span class="text-m-regular text-neutral-800">Página {$pagination.page} de {$pagination.pages}</span>
    {if $pagination.next}
    <a href="{$pagination.path|escape}?page={$pagination.next}" rel="next" class="text-m-semibold">Página seguinte →</a>
    {else}
    <span></span>
    {/if}
</nav>
{/if}
