{* «Documentos e editais» on the home page: the latest published documents
   ($section.items, $section.files): the title (the link to the file), the
   category, the date and the kind and size of the file. In two columns when
   it has the width to itself. *}
<section aria-labelledby="home-documents" class="home-pub-block">
    {include file='shared/_section_head.tpl' id='home-documents' title='Documentos e editais' url='/documentos' link='Todos os documentos'}
    <ul class="divided-list is-compact home-rows home-documents">
        {foreach $section.items as $item}
        {$file = $section.files[$item->file_id]|default:null}
        <li class="home-row">
            <span class="home-row-icon" aria-hidden="true">{include file='shared/_icon.tpl' name='document' size=24}</span>
            <div>
                {if $file}<a href="/ficheiros/{$file->uuid|escape}" class="home-item-title">{$item->title|escape}</a>{else}<span class="home-item-title">{$item->title|escape}</span>{/if}
                <p class="home-item-meta">{$item->categoryLabel()|escape} · <time datetime="{Content->isoDate value=$item->published_at}">{Content->date value=$item->published_at format='shortDate'}</time>{if $file} · {Content->fileInfo name=$file->name bytes=$file->size}{/if}</p>
            </div>
        </li>
        {/foreach}
    </ul>
</section>
