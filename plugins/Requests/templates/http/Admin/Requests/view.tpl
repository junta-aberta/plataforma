{block name='content'}
<div class="content">
    {include file='Admin/Inbox/_request_head.tpl'}

    <div class="inbox-request">
        <div class="inbox-request-main">
            <section class="admin-box" aria-labelledby="request-message">
                <h2 id="request-message" class="admin-box-title">Mensagem</h2>
                <div class="admin-box-body">
                    <dl class="admin-dl">
                        <dt>Assunto</dt>
                        <dd>{$contact_request->typeLabel()|escape}</dd>
                        <dt>De</dt>
                        <dd>{$contact_request->name|escape}<br><a href="mailto:{$contact_request->email|escape}">{$contact_request->email|escape}</a>{if $contact_request->phone}<br>{$contact_request->phone|escape}{/if}</dd>
                    </dl>
                    <div class="text-m-regular">{Content->paragraphs text=$contact_request->message}</div>
                </div>
            </section>

            {include file='Admin/Inbox/_history.tpl'}
        </div>

        <aside class="inbox-request-side" aria-label="Tratar do pedido">
            {include file='Admin/Inbox/_next_step_conclude.tpl'}
            {include file='Admin/Inbox/_follow_up.tpl'}
        </aside>
    </div>
</div>
{/block}
