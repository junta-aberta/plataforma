{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Consultar um pedido</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Veja em que ponto está um pedido que fez à junta. Escreva o código que vem nos emails da junta sobre o pedido e o email que usou.</p>

        <div class="mt-24 max-w-[480px]">
            {Form->open form='Inbox/Lookup'}
                <div class="flex flex-col gap-24">
                    {Form->field name='code'}
                    {Form->field name='email'}
                    <div>
                        <button type="submit" class="button">Consultar</button>
                    </div>
                </div>
            {Form->close}
        </div>

        {if $limited}
        <p role="alert" class="mt-32 callout is-danger">Fez muitas consultas seguidas a partir desta ligação. Tente de novo daqui a uma hora ou contacte a junta.</p>
        {elseif $not_found}
        <p role="alert" class="mt-32 callout is-danger">Não encontrámos nenhum pedido com este código e este email. Confirme os dois: o código tem 10 letras e números e o email tem de ser o do pedido.</p>
        {elseif $inbox_item}
        <section class="mt-32 panel" aria-labelledby="request-title">
            <h2 id="request-title" class="text-l-bold">{$inbox_item->reference|escape}</h2>
            <p class="mt-8 text-m-regular text-neutral-800">{$inbox_item->title|escape}</p>
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular">
                <dt class="font-semibold">Estado</dt>
                <dd><span class="status-badge is-{$inbox_item->statusTone()}">{$inbox_item->publicStatusLabel()|escape}</span>{if $inbox_item->status == 'forwarded' && $inbox_item->external_reference}<br>{$inbox_item->external_reference|escape}{/if}</dd>
                <dt class="font-semibold">Recebido a</dt>
                <dd>{Content->date value=$inbox_item->created format='datetime'}</dd>
                <dt class="font-semibold">Código</dt>
                <dd>{$follow_code|escape}</dd>
            </dl>
            {if $inbox_item->response}
            <h3 class="mt-24 text-m-semibold">Última mensagem da junta</h3>
            <div class="mt-8 text-m-regular">{Content->paragraphs text=$inbox_item->response}</div>
            {/if}
            <h3 class="mt-24 text-m-semibold">O que aconteceu</h3>
            <ol class="mt-8 flex flex-col gap-16 text-m-regular">
                {foreach $history as $entry}
                <li>
                    <time datetime="{Content->isoDate value=$entry.at}" class="text-s-regular text-neutral-800">{Content->date value=$entry.at format='datetime'}</time>
                    <p>{$entry.text|escape}</p>
                    {if $entry.body}<div class="mt-8 text-neutral-800">{Content->paragraphs text=$entry.body}</div>{/if}
                </li>
                {/foreach}
            </ol>
            {if $inbox_item->follow_path}
            <p class="mt-24 text-m-regular">Tem conta no site? <a href="{$inbox_item->follow_path|escape}">Veja o pedido completo</a> depois de entrar.</p>
            {/if}
        </section>
        {/if}

        {if $features.requests}<p class="mt-32 text-s-regular text-neutral-800">Fez o pedido ao balcão ou por telefone, ou não tem o código? <a href="/contacto">Contacte a junta</a>.</p>{/if}
    </div>
</div>
{/block}
