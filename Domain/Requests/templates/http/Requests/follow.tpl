{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Pedido n.º {$contact_request->number}</h1>
        {include file='shared/_flash.tpl'}

        {if !$contact_request->confirmed_at}
        <div class="mt-24 panel">
            <p class="text-m-semibold">Esta mensagem ainda não chegou à junta.</p>
            <p class="mt-8 text-m-regular text-neutral-800">Confirme que foi você que a enviou.</p>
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
            <dd><span class="status-badge status-{$inbox_item->status|escape}">{$inbox_item->publicStatusLabel()|escape}</span>{if $inbox_item->status == 'forwarded' && $inbox_item->external_reference}<br>{$inbox_item->external_reference|escape}{/if}</dd>
            {/if}
            <dt class="font-semibold">Assunto</dt>
            <dd>{$contact_request->typeLabel()|escape}</dd>
            <dt class="font-semibold">Enviado em</dt>
            <dd>{Content->date value=$contact_request->created format='datetime'}</dd>
        </dl>

        <h2 class="mt-32 text-l-bold">{$contact_request->subject|escape}</h2>
        <div class="mt-8 text-m-regular">{Content->paragraphs text=$contact_request->message}</div>

        {if $inbox_item && $inbox_item->response}
        <h2 class="mt-32 text-l-bold">Resposta da junta</h2>
        <div class="mt-8 text-m-regular">{Content->paragraphs text=$inbox_item->response}</div>
        {/if}
    </div>
</div>
{/block}
