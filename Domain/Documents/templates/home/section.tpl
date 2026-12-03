{* Documents section of the home page: the 5 latest published documents
   ($section.items, $section.files), as rows like the news. *}
<section aria-labelledby="home-documents" class="home-news">
    <h2 id="home-documents" class="section-title">Documentos recentes</h2>
    <ul class="news-rows">
        {foreach $section.items as $item}
        {$file = $section.files[$item->file_id]|default:null}
        <li class="news-row">
            <div class="news-row-text">
                <h3 class="news-row-title">{if $file}<a href="/ficheiros/{$file->uuid|escape}">{$item->title|escape}</a>{else}{$item->title|escape}{/if}</h3>
                <p class="news-row-date">{$item->categoryLabel()|escape} · <time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at}</time>{if $file} · {Content->fileInfo name=$file->original_name bytes=$file->size}{/if}</p>
            </div>
        </li>
        {/foreach}
    </ul>
    <p><a href="/documentos" class="more-link">Todos os documentos{include file='shared/_icon.tpl' name='arrow' size=18}</a></p>
</section>
