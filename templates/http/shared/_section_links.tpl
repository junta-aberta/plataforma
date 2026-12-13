{* The entries of a section of the main menu (PublicMenu::group()), as a list
   of links: on the page of the section («Sobre a freguesia», «Todos os
   serviços», /seccao/<slug>), which the top entry of the menu links without
   JavaScript, so every page of the section is reachable from it.

   Parameters:
     entries  the entries (`label`, `url`, `current`)
     heading  the heading above the list («Nesta secção»), or false *}
{$heading = $heading|default:'Nesta secção'}
{if $entries}
<nav aria-label="{if $heading}{$heading|escape}{else}Páginas da secção{/if}" class="section-links">
    {if $heading}<h2 class="text-l-bold text-neutral-900">{$heading|escape}</h2>{/if}
    <ul>
        {foreach $entries as $entry}
        <li><a href="{$entry.url|escape}"{if $entry.current} aria-current="page"{/if}>{$entry.label|escape}</a></li>
        {/foreach}
    </ul>
</nav>
{/if}
