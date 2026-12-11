{* The head of a block of the home page: the title ($title, with $id for
   aria-labelledby) and, when there is one, the link to the whole list ($url,
   $link: «Todas as notícias»), with an arrow. *}
<div class="section-head home-block-head">
    <h2 id="{$id|escape}" class="section-title">{$title|escape}</h2>
    {if $url|default:''}<a href="{$url|escape}" class="section-head-link">{$link|escape} <span aria-hidden="true">→</span></a>{/if}
</div>
