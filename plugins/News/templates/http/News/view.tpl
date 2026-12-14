{* A news item. Its cover, when it has one, with its description, never
   larger than the photo itself: a small photo is shown in its own size, not
   stretched. The other photos are a gallery after the text (shared/_gallery.tpl). The text is formatted (cleaned again by
   {Content->richText}). In the preview of the management area ($preview), a
   banner says so, with the way back to the editor; a draft has no date yet.
   The side column (_aside.tpl) beside the text from xl. *}
{block name='content'}
{if $preview}
<div class="preview-banner" role="note">
    <div class="content flex flex-wrap items-center justify-between gap-16 py-16">
        <p class="text-m-semibold">Pré-visualização: {$item->statusLabel()|lower|escape}. Ainda não é o que está no site{if $item->isOut()}, até guardar{/if}.</p>
        <a href="{$edit_url|escape}" class="button button-secondary">Voltar ao editor</a>
    </div>
</div>
{/if}
<div class="content py-48 news-layout">
<article class="news-layout-main">
    <p class="text-s-regular"><a class="link-standalone" href="/noticias">← Notícias</a></p>
    {if $category}<p class="kicker mt-16"><a class="link-standalone" href="/noticias?categoria={$category->slug|escape}">{$category->name|escape}</a></p>{/if}
    <h1 class="mt-16 text-2xl-bold md:text-3xl-bold text-neutral-900">{if $item->title}{$item->title|escape}{else}Notícia sem título{/if}</h1>
    {if $item->published_at}
    <p class="mt-8 text-s-regular text-neutral-700">{if $preview && $item->isFuture()}Agendada para{else}Publicada a{/if} <time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time></p>
    {/if}
    {if $item->summary}<p class="mt-24 max-w-prose text-l-regular text-neutral-900">{$item->summary|escape}</p>{/if}
    {$cover = $item->cover()}
    {if $cover}
    <div class="news-hero"{if $cover->width && $cover->width < 800} style="max-width: {$cover->width|string_format:'%d'}px"{/if}>
        {Images->img photo=$cover title=$item->title sizes='(min-width: 864px) 800px, 100vw' class='news-hero-image' eager=true}
    </div>
    {/if}
    <div class="mt-24 max-w-prose rich-text text-m-regular text-neutral-900">
        {Content->richText html=$item->body}
    </div>
    {include file='shared/_gallery.tpl' photos=$item->galleryPhotos() title=$item->title}
</article>
{include file="file:`$smarty.current_dir`/_aside.tpl"}
</div>
{/block}
