{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/pedidos?tipo=contacto">← Pedidos</a></p>
    <h1 class="mt-16 text-2xl-bold">Pedido n.º {$contact_request->number}: {$contact_request->subject|escape}</h1>
    {include file='shared/_flash.tpl'}

    <div class="mt-32 grid gap-48 lg:grid-cols-2">
        <section aria-labelledby="request-message">
            <h2 id="request-message" class="text-l-bold">Mensagem</h2>
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                <dt class="font-semibold">Assunto</dt>
                <dd>{$contact_request->typeLabel()|escape}</dd>
                <dt class="font-semibold">De</dt>
                <dd>{$contact_request->name|escape}<br><a href="mailto:{$contact_request->email|escape}">{$contact_request->email|escape}</a>{if $contact_request->phone}<br>{$contact_request->phone|escape}{/if}</dd>
                <dt class="font-semibold">Recebido</dt>
                <dd>{Content->date value=$contact_request->confirmed_at format='datetime'}</dd>
            </dl>
            <div class="mt-24 text-m-regular">{Content->paragraphs text=$contact_request->message}</div>
        </section>

        {include file='Admin/Inbox/_follow_up.tpl'}
    </div>
</div>
{/block}
