{* Where the page is, for any public page of a module: «Início › A Freguesia
   › Tempo e avisos», from the main menu ($menu, PublicMenu): the group with
   the current entry (a link only when the group is one, with a page of its
   own) and the page, marked aria-current. Without a current entry: «Início ›
   page».

   Parameters:
     current  title of the page *}
<nav aria-label="Caminho" class="breadcrumb">
    <ol>
        <li><a href="/">Início</a></li>
        {foreach $menu as $group}
        {if $group.current && !$group.url}
        <li>{$group.label|escape}</li>
        {/if}
        {/foreach}
        <li aria-current="page">{$current|escape}</li>
    </ol>
</nav>
