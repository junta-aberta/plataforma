{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Documentos</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Editais, atas, prestações de contas, orçamentos e regulamentos da junta.</p>

    {* A plain GET form: works without JavaScript. *}
    <form method="get" action="/documentos" class="mt-32 flex flex-wrap items-end gap-16" aria-label="Filtrar documentos">
        <div class="field-group">
            <label for="documents-category" class="field-label">Categoria</label>
            <select id="documents-category" name="categoria" class="field field-select">
                <option value="">Todas</option>
                {foreach $categories as $key => $label}
                <option value="{$key|escape}"{if $key == $category} selected{/if}>{$label|escape}</option>
                {/foreach}
            </select>
        </div>
        <div class="field-group">
            <label for="documents-year" class="field-label">Ano</label>
            <select id="documents-year" name="ano" class="field field-select">
                <option value="">Todos</option>
                {foreach $years as $item}
                <option value="{$item}"{if $item == $year} selected{/if}>{$item}</option>
                {/foreach}
            </select>
        </div>
        <button type="submit" class="button">Filtrar</button>
    </form>

    {if $documents}
    <ul class="mt-32 flex flex-col gap-24 list-none">
        {foreach $documents as $document}
        {$file = $files[$document->file_id]|default:null}
        <li class="panel">
            <article>
                <p class="text-s-semibold text-neutral-800">{$document->categoryLabel()|escape}</p>
                <h2 class="mt-8 text-l-bold">{if $file}<a href="/ficheiros/{$file->uuid|escape}">{$document->title|escape}</a>{else}{$document->title|escape}{/if}</h2>
                <p class="mt-8 text-s-regular text-neutral-700">
                    Publicado em <time datetime="{Content->isoDate value=$document->published_at}">{Content->date value=$document->published_at}</time>
                    {if $file} · {Content->fileInfo name=$file->original_name bytes=$file->size}{/if}
                </p>
                {if $document->description}<p class="mt-8 text-m-regular text-neutral-800">{$document->description|escape}</p>{/if}
            </article>
        </li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-32 text-m-regular text-neutral-800">{if $category || $year}Não há documentos com estes filtros.{else}Ainda não há documentos publicados.{/if}</p>
    {/if}
</div>
{/block}
