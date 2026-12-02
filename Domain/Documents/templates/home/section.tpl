{* Documents section of the home page: the 5 latest published documents
   ($section.items, $section.files). *}
<section aria-labelledby="home-documents">
    <h2 id="home-documents" class="text-xl-bold text-neutral-900">Documentos recentes</h2>
    <ul class="mt-16 flex flex-col gap-16 list-none">
        {foreach $section.items as $item}
        {$file = $section.files[$item->file_id]|default:null}
        <li>
            <p class="text-m-semibold">{if $file}<a href="/ficheiros/{$file->uuid|escape}">{$item->title|escape}</a>{else}{$item->title|escape}{/if}</p>
            <p class="text-s-regular text-neutral-700">{$item->categoryLabel()|escape} · <time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time>{if $file} · {Content->fileInfo name=$file->original_name bytes=$file->size}{/if}</p>
        </li>
        {/foreach}
    </ul>
    <p class="mt-16"><a href="/documentos" class="text-m-semibold">Ver todos os documentos</a></p>
</section>
