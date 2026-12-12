{* The end of the home page ($links, from HomeLinks): the other parts of the
   site. «Encontre também», compact links; when the page has little else
   ($large), «Conheça a junta», large cards with a description. *}
<section aria-labelledby="home-links" class="home-links{if $large} is-large{/if}">
    <div class="content home-links-inner">
        <h2 id="home-links" class="home-links-title">{if $large}Conheça a junta{else}Encontre também{/if}</h2>
        <ul class="home-links-list">
            {foreach $links as $link}
            <li>
                <a href="{$link.url|escape}" class="home-link">
                    {if $large}
                    <span class="home-link-label">{$link.label|escape}</span>
                    {if $link.description}<span class="home-link-description">{$link.description|escape}</span>{/if}
                    {else}
                    {$link.label|escape}<span aria-hidden="true">→</span>
                    {/if}
                </a>
            </li>
            {/foreach}
        </ul>
    </div>
</section>
