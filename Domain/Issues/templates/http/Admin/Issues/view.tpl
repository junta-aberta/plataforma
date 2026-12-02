{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/pedidos?tipo=ocorrencias">← Pedidos</a></p>
    <h1 class="mt-16 text-2xl-bold">{$issue->reference()|escape}</h1>
    {include file='shared/_flash.tpl'}

    <div class="mt-32 grid gap-48 lg:grid-cols-2">
        <section aria-labelledby="issue-details">
            <h2 id="issue-details" class="text-l-bold">Dados</h2>
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                <dt class="font-semibold">Tipo</dt>
                <dd>{$issue->categoryLabel()|escape}</dd>
                <dt class="font-semibold">Local</dt>
                <dd>
                    {$issue->address|escape}
                    {if $issue->landmark}<br>{$issue->landmark|escape}{/if}
                    {if $issue->hasLocation()}
                    <br><a href="{$issue->mapUrl()|escape}" rel="noopener noreferrer" target="_blank">Ver a localização no OpenStreetMap<span class="sr-only"> (abre noutra janela)</span></a>
                    {if $issue->location_accuracy}<span class="text-s-regular text-neutral-800"> (precisão de cerca de {$issue->location_accuracy} m)</span>{/if}
                    {/if}
                </dd>
                <dt class="font-semibold">Reportada por</dt>
                <dd>{$issue->reporter_name|escape}<br><a href="mailto:{$issue->reporter_email|escape}">{$issue->reporter_email|escape}</a></dd>
                <dt class="font-semibold">Recebida</dt>
                <dd>{Content->date value=$issue->confirmed_at format='datetime'}</dd>
            </dl>

            <h2 class="mt-32 text-l-bold">Descrição</h2>
            <div class="mt-8 text-m-regular">{Content->paragraphs text=$issue->description}</div>

            <h2 class="mt-32 text-l-bold">Fotografias</h2>
            {if $photos}
            <ul class="mt-16 grid grid-cols-2 gap-16 list-none">
                {foreach $photos as $photo}
                <li>
                    <a href="/ficheiros/{$photo->uuid|escape}" target="_blank" rel="noopener">
                        <img src="/ficheiros/{$photo->uuid|escape}" alt="Fotografia {$photo@iteration} da ocorrência" class="w-full h-auto rounded border border-neutral-200" loading="lazy">
                    </a>
                </li>
                {/foreach}
            </ul>
            {else}
            <p class="mt-8 text-m-regular text-neutral-800">Sem fotografias.</p>
            {/if}
        </section>

        {include file='Admin/Inbox/_follow_up.tpl'}
    </div>
</div>
{/block}
