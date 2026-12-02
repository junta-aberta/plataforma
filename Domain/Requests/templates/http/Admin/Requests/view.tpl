{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/pedidos">← Pedidos e mensagens</a></p>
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
                <dd>{if $contact_request->confirmed_at}{Content->date value=$contact_request->confirmed_at format='datetime'}{else}—{/if}</dd>
                <dt class="font-semibold">Estado</dt>
                <dd><span class="status-badge status-{$contact_request->status|escape}">{$contact_request->statusLabel()|escape}</span>{if $contact_request->answered_at} em {Content->date value=$contact_request->answered_at format='datetime'}{/if}</dd>
            </dl>
            <div class="mt-24 text-m-regular">{Content->paragraphs text=$contact_request->message}</div>
        </section>

        <section aria-labelledby="request-answer">
            <h2 id="request-answer" class="text-l-bold">Resposta</h2>
            <div class="mt-16">
                {Form->open form='Requests.ContactRequest/Update'}
                    <div class="flex flex-col gap-24">
                        {Form->render field='form_error'}
                        {Form->render field='response'}
                        {Form->render field='status'}
                        {Form->render field='internal_notes'}
                        <div>
                            <button type="submit" class="button">Guardar e enviar</button>
                        </div>
                    </div>
                {Form->close}
            </div>
        </section>
    </div>
</div>
{/block}
