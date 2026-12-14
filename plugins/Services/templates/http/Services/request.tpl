{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        {if $service_request->user_id}<p class="text-s-regular"><a class="link-standalone" href="/servicos/pedidos">← Os meus pedidos</a></p>{/if}
        <h1 class="mt-16 text-2xl-bold">{$service_request->reference()|escape}</h1>
        {if $service}<p class="mt-8 text-l-regular text-neutral-800">{$service->title|escape}</p>{/if}
        {include file='shared/_flash.tpl'}

        {if !$service_request->confirmed_at}
        <div class="mt-24 panel">
            <p class="text-m-semibold">Este pedido ainda não chegou à junta.</p>
            <p class="mt-8 text-m-regular text-neutral-800">Confirme que foi você que o fez.</p>
            <form method="post" action="" class="mt-16">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <input type="hidden" name="confirm" value="1">
                <button type="submit" class="button">Confirmar o pedido</button>
            </form>
        </div>
        {/if}

        <dl class="mt-32 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
            {if $inbox_item}
            <dt class="font-semibold">Estado</dt>
            <dd><span class="status-badge is-{$inbox_item->statusTone()}">{$inbox_item->publicStatusLabel()|escape}</span>{if $inbox_item->status == 'forwarded' && $inbox_item->external_reference}<br>{$inbox_item->external_reference|escape}{/if}</dd>
            <dt class="font-semibold">Código para acompanhar</dt>
            <dd><strong>{$follow_code|escape}</strong><br><span class="text-s-regular text-neutral-800">Com este código e o seu email, pode ver o estado do pedido em <a href="{$lookup_path|escape}">Consultar um pedido</a>.</span></dd>
            {/if}
            <dt class="font-semibold">Pedido em</dt>
            <dd>{Content->date value=$service_request->created format='datetime'}</dd>
            <dt class="font-semibold">Nome</dt>
            <dd>{$service_request->name|escape}</dd>
            {foreach $service_request->answerList() as $answer}
            <dt class="font-semibold">{$answer.label|escape}</dt>
            <dd>{Content->paragraphs text=$answer.value}</dd>
            {/foreach}
        </dl>

        {if $document}
        <div class="mt-32 panel">
            <p class="text-m-semibold">{$document->title|escape} n.º {$document->reference()|escape}</p>
            <p class="mt-8 text-m-regular">Emitido em {Content->date value=$document->issued_at format='date'}. Código de verificação: <strong>{$document->formattedCode()|escape}</strong>.</p>
            {if $document_file}<p class="mt-16"><a href="/ficheiros/{$document_file->uuid|escape}" class="button">Descarregar o documento (PDF)</a></p>{/if}
        </div>
        {/if}

        {if $inbox_item && $inbox_item->response}
        <h2 class="mt-32 text-l-bold">Resposta da junta</h2>
        <div class="mt-8 text-m-regular">{Content->paragraphs text=$inbox_item->response}</div>
        {/if}

        {foreach $service_request->witnessList() as $witness}
        <h2 class="mt-32 text-l-bold">Testemunha {$witness@iteration}</h2>
        <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular">
            {foreach $witness as $label => $value}
            <dt class="font-semibold">{$label|escape}</dt>
            <dd>{$value|escape}</dd>
            {/foreach}
        </dl>
        {/foreach}

        {if $attachments}
        <h2 class="mt-32 text-l-bold">Documentos enviados</h2>
        <ul class="mt-16 list-disc pl-24 text-m-regular">
            {foreach $attachments as $file}<li>{$file->name|escape}</li>{/foreach}
        </ul>
        {/if}
    </div>
</div>
{/block}
