{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/servicos/pedidos">← Pedidos de serviços</a></p>
    <h1 class="mt-16 text-2xl-bold">{$service_request->reference()|escape}</h1>
    {if $service}<p class="mt-8 text-l-regular text-neutral-800"><a href="/gestao/servicos/{$service->id}">{$service->title|escape}</a></p>{/if}
    {include file='shared/_flash.tpl'}

    <div class="mt-32 grid gap-48 lg:grid-cols-2">
        <section aria-labelledby="request-details">
            <h2 id="request-details" class="text-l-bold">Pedido</h2>
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                <dt class="font-semibold">Nome</dt>
                <dd>{$service_request->name|escape}</dd>
                <dt class="font-semibold">Contacto</dt>
                <dd>
                    <a href="mailto:{$service_request->email|escape}">{$service_request->email|escape}</a>
                    {if $service_request->phone}<br>{$service_request->phone|escape}{/if}
                    <br><span class="text-s-regular text-neutral-800">{if $service_request->user_id}Conta de freguês{else}Sem conta (email confirmado){/if}</span>
                </dd>
                <dt class="font-semibold">Recebido</dt>
                <dd>{Content->date value=$service_request->confirmed_at format='datetime'}</dd>
                {foreach $service_request->answerList() as $answer}
                <dt class="font-semibold">{$answer.label|escape}</dt>
                <dd>{Content->paragraphs text=$answer.value}</dd>
                {/foreach}
            </dl>

            {foreach $service_request->witnessList() as $witness}
            <h2 class="mt-32 text-l-bold">Testemunha {$witness@iteration}</h2>
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular">
                {foreach $witness as $label => $value}
                <dt class="font-semibold">{$label|escape}</dt>
                <dd>{$value|escape}</dd>
                {/foreach}
            </dl>
            {/foreach}

            <h2 class="mt-32 text-l-bold">Documentos</h2>
            {if $attachments}
            <ul class="mt-16 list-disc pl-24 text-m-regular">
                {foreach $attachments as $file}
                <li><a href="/ficheiros/{$file->uuid|escape}">{$file->original_name|escape}</a> <span class="text-s-regular text-neutral-800">({Content->fileInfo name=$file->original_name bytes=$file->size})</span></li>
                {/foreach}
            </ul>
            {else}
            <p class="mt-8 text-m-regular text-neutral-800">Sem documentos.</p>
            {/if}
        </section>

    </div>
</div>
{/block}
