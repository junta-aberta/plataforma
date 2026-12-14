{* Following a report: the reference and the key, then the state, the
   measures, the result and the messages. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Acompanhar uma denúncia</h1>
        {if !$report}
        <p class="mt-16 text-m-regular">Escreva a referência e a chave que recebeu ao fazer a denúncia.</p>
        <div class="mt-24">
            {Form->open form='Whistleblowing.Report/Access'}
                <div class="form-fields">
                    {Form->field name='reference'}
                    {Form->field name='key'}
                    <div><button type="submit" class="button">Abrir a denúncia</button></div>
                </div>
            {Form->close}
        </div>
        <p class="mt-32 text-m-regular"><a class="link-standalone" href="/denuncias">Fazer uma denúncia</a></p>
        {else}
        {include file='shared/_flash.tpl'}
        <dl class="mt-24 panel flex flex-col gap-12 text-m-regular">
            <div><dt class="text-s-regular text-neutral-800">Referência</dt><dd class="font-semibold">{$report->reference|escape}</dd></div>
            <div><dt class="text-s-regular text-neutral-800">Recebida a</dt><dd>{Content->date value=$report->received_at format='date'}</dd></div>
            <div><dt class="text-s-regular text-neutral-800">Assunto</dt><dd>{$report->categoryLabel()|escape}</dd></div>
            <div><dt class="text-s-regular text-neutral-800">Estado</dt><dd>{$report->statusLabel()|escape}</dd></div>
        </dl>
        <h2 class="mt-32 text-xl-bold">Medidas</h2>
        {if $report->measures}
        <div class="mt-16 text-m-regular">{Content->paragraphs text=$report->measures}</div>
        {else}
        <p class="mt-16 text-m-regular">A junta comunica as medidas previstas ou adotadas até {Content->date value=$due format='date'}.</p>
        {/if}
        {if $report->isClosed()}
        <h2 class="mt-32 text-xl-bold">{if $report->status === 'dismissed'}Fundamento do arquivamento{else}Resultado da análise{/if}</h2>
        <div class="mt-16 text-m-regular">{Content->paragraphs text=$report->result}</div>
        {/if}
        <h2 class="mt-32 text-xl-bold">Mensagens</h2>
        {if $messages}
        <ol class="mt-16 flex flex-col gap-16">
            {foreach $messages as $message}
            <li class="panel">
                <p class="text-s-regular text-neutral-800">{if $message->author === 'junta'}Junta{else}Você{/if} · {Content->date value=$message->created format='datetime'}</p>
                <div class="mt-8 text-m-regular">{Content->paragraphs text=$message->body}</div>
            </li>
            {/foreach}
        </ol>
        {else}
        <p class="mt-16 text-m-regular">Ainda não há mensagens.</p>
        {/if}
        <div class="mt-24">
            {Form->open form='Whistleblowing.Report/Message'}
                <div class="form-fields">
                    {Form->field name='body'}
                    <div><button type="submit" class="button">Enviar mensagem</button></div>
                </div>
            {Form->close}
        </div>
        <form method="post" action="/denuncias/acompanhar" class="mt-32">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="leave" value="1">
            <button type="submit" class="button button-secondary">Fechar a denúncia neste dispositivo</button>
        </form>
        {/if}
    </div>
</div>
{/block}
