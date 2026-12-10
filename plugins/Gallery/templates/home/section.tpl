{* Gallery section of the home page: the latest published album with photos
   ($section.album) and its first photos ($section.photos), each a link to
   the album. The thumbnails are decorative: the link's text says which photo. *}
<section aria-labelledby="home-gallery" class="home-gallery">
    <h2 id="home-gallery" class="section-title">Galeria</h2>
    <p class="home-gallery-album"><a href="{$section.album->url()|escape}">{$section.album->title|escape}</a>{if $section.album->taken_on} · {Content->date value=$section.album->taken_on format='date'}{/if}</p>
    <ul class="home-gallery-photos">
        {foreach $section.photos as $photo}
        <li>
            <a href="{$section.album->url()|escape}" class="gallery-photo-link">
                {Images->img photo=$photo title=$section.album->title number=$photo@iteration sizes='(min-width: 1280px) 200px, 25vw' class='gallery-photo-thumb' decorative=true}
                <span class="sr-only">{Images->alt photo=$photo title=$section.album->title number=$photo@iteration}</span>
            </a>
        </li>
        {/foreach}
    </ul>
    <p><a href="/galeria" class="more-link">Todos os álbuns{include file='shared/_icon.tpl' name='arrow' size=18}</a></p>
</section>
