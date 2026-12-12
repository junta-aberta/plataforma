{* «Galeria» on the home page: the first photos of the latest published album
   with photos ($section.album, $section.photos, $section.count), each a link
   to the album, and its name, day and number of photos. The thumbnails are
   decorative: the link's text says which photo. *}
<section aria-labelledby="home-gallery" class="content home-block home-gallery">
    {include file='shared/_section_head.tpl' id='home-gallery' title='Galeria' url='/galeria' link='Todos os álbuns'}
    <ul class="home-gallery-photos">
        {foreach $section.photos as $photo}
        <li>
            <a href="{$section.album->url()|escape}" class="gallery-photo-link">
                {Images->img photo=$photo title=$section.album->title number=$photo@iteration sizes='(min-width: 1280px) 290px, 25vw' class='gallery-photo-thumb' decorative=true}
                <span class="sr-only">{Images->alt photo=$photo title=$section.album->title number=$photo@iteration}</span>
            </a>
        </li>
        {/foreach}
    </ul>
    <p class="home-gallery-album"><a href="{$section.album->url()|escape}" class="home-item-title">{$section.album->title|escape}</a> <span class="home-item-meta">{if $section.album->taken_on}· {Content->date value=$section.album->taken_on format='date'} {/if}· {if $section.count === 1}1 fotografia{else}{$section.count} fotografias{/if}</span></p>
</section>
