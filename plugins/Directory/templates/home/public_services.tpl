{* «Serviços públicos online» in the side column of the home page: the public
   services of the directory marked for it ($section.items), each a link to
   its site, with its description. Only links: nothing of those sites is
   loaded on the page. *}
<section aria-labelledby="home-public-services" class="useful-contacts">
    <h2 id="home-public-services" class="useful-contacts-title">Serviços públicos online</h2>
    <ul class="public-services-list">
        {foreach $section.items as $entry}
        <li>
            <a href="{$entry->website|escape}" rel="noopener noreferrer">{$entry->name|escape}</a>
            {if $entry->description}<p>{$entry->description|escape}</p>{/if}
        </li>
        {/foreach}
    </ul>
    <p class="useful-contacts-note"><a href="/diretorio?categoria=public_services">Ver todos</a></p>
</section>
