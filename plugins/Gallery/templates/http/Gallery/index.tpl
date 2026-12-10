{* Photo gallery: the published albums ($albums, with their photos), each
   with its cover, its day and its number of photos. *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Galeria</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Fotografias das festas, das obras e das atividades da freguesia.</p>

    {if $albums}
    <ul class="gallery-albums">
        {foreach $albums as $album}
        {$count = $album->allPhotos()|count}
        <li class="gallery-album">
            {if $album->cover()}{Images->img of=$album sizes='(min-width: 1280px) 400px, (min-width: 768px) 50vw, 100vw' class='gallery-album-cover' decorative=true eager=$album@first}{/if}
            <h2 class="gallery-album-title"><a href="{$album->url()|escape}">{$album->title|escape}</a></h2>
            <p class="gallery-album-meta">{if $album->taken_on}{Content->date value=$album->taken_on format='date'} · {/if}{if $count == 1}1 fotografia{else}{$count} fotografias{/if}</p>
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-32 text-m-regular text-neutral-800">Ainda não há álbuns.</p>
    {/if}
</div>
{/block}
