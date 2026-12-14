{* An album of the gallery: its text and all its photos, as the gallery of
   the contents (shared/_gallery.tpl, from the first photo). *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/galeria">← Galeria</a></p>
    <h1 class="mt-16 text-2xl-bold md:text-3xl-bold text-neutral-900">{$album->title|escape}</h1>
    {if $album->taken_on}<p class="mt-8 text-m-regular text-neutral-800">{Content->date value=$album->taken_on format='date'}</p>{/if}
    {if $album->description}<div class="mt-16 max-w-prose flex flex-col gap-16 text-m-regular">{Content->paragraphs text=$album->description}</div>{/if}

    {$photos = $album->allPhotos()}
    {if $photos}
    {include file='shared/_gallery.tpl' photos=$photos title=$album->title first_number=1}
    {else}
    <p class="mt-32 text-m-regular text-neutral-800">Este álbum ainda não tem fotografias.</p>
    {/if}
</div>
{/block}
