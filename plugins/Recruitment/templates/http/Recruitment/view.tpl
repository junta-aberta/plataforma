{block name='content'}
{$status = $procedure->status()}
<article class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/recrutamento">← Recrutamento</a></p>
    <p class="mt-16"><span class="status-badge is-{$status.tone}">{$status.label|escape}</span></p>
    <h1 class="mt-8 text-2xl-bold md:text-3xl-bold text-neutral-900">{$procedure->title|escape}</h1>
    {if $procedure->stage_note}
    <p class="mt-16 max-w-prose text-m-regular text-neutral-900">{$procedure->stage_note|escape}</p>
    {/if}

    <dl class="recruitment-facts mt-24">
        <div>
            <dt>Postos de trabalho</dt>
            <dd>{$procedure->positions|escape}</dd>
        </div>
        <div>
            <dt>Vínculo</dt>
            <dd>{$procedure->employmentLabel()|escape}</dd>
        </div>
        <div>
            <dt>Candidaturas</dt>
            <dd>De {Content->date value=$procedure->applications_from} a {Content->date value=$procedure->applications_until}</dd>
        </div>
        {if $procedure->reference}
        <div>
            <dt>Aviso</dt>
            <dd>{$procedure->reference|escape}</dd>
        </div>
        {/if}
        {if $procedure->bep_code}
        <div>
            <dt>Bolsa de Emprego Público</dt>
            <dd>Oferta {$procedure->bep_code|escape}</dd>
        </div>
        {/if}
    </dl>

    {if $procedure->summary}
    <section aria-labelledby="recruitment-summary" class="mt-40">
        <h2 id="recruitment-summary" class="text-xl-bold text-neutral-900">Resumo</h2>
        <div class="mt-16 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">{Content->paragraphs text=$procedure->summary}</div>
        <p class="mt-16 max-w-prose text-s-regular text-neutral-800">O aviso de abertura tem a informação completa e é o que vale.</p>
    </section>
    {/if}

    <section aria-labelledby="recruitment-documents" class="mt-40">
        <h2 id="recruitment-documents" class="text-xl-bold text-neutral-900">Documentos</h2>
        {if $documents}
        <ul class="recruitment-documents mt-16">
            {foreach $documents as $document}
            <li>
                {include file='shared/_icon.tpl' name='document' size=20}
                <span><a href="/ficheiros/{$document.file->uuid|escape}">{$document.title|escape}</a>
                <span class="text-s-regular text-neutral-700">({Content->fileInfo name=$document.file->name bytes=$document.file->size}, publicado a {Content->date value=$document.row->published_on})</span></span>
            </li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Ainda não há documentos deste procedimento.</p>
        {/if}
    </section>
</article>
{/block}
