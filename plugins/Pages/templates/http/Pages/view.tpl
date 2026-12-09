{block name='content'}
<article class="content py-48">
    <h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">{$page->title|escape}</h1>
    <div class="mt-24 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">
        {Content->paragraphs text=$page->body}
    </div>
</article>
{/block}
