{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/pedidos?tipo=servicos">← Pedidos</a></p>
    <h1 class="mt-16 text-2xl-bold">{$service_request->reference()|escape}</h1>
    {if $service}<p class="mt-8 text-l-regular text-neutral-800"><a href="/gestao/servicos/{$service->id}">{$service->title|escape}</a></p>{/if}
    {include file='shared/_flash.tpl'}

    <div class="mt-32 grid gap-48 lg:grid-cols-2">
        <div class="flex flex-col gap-48">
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
                <h3 class="mt-32 text-m-bold">Testemunha {$witness@iteration}</h3>
                <dl class="mt-8 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular">
                    {foreach $witness as $label => $value}
                    <dt class="font-semibold">{$label|escape}</dt>
                    <dd>{$value|escape}</dd>
                    {/foreach}
                </dl>
                {/foreach}

                <h3 class="mt-32 text-m-bold">Documentos</h3>
                {if $attachments}
                <ul class="mt-8 list-disc pl-24 text-m-regular">
                    {foreach $attachments as $file}
                    <li><a href="/ficheiros/{$file->uuid|escape}">{$file->original_name|escape}</a> <span class="text-s-regular text-neutral-800">({Content->fileInfo name=$file->original_name bytes=$file->size})</span></li>
                    {/foreach}
                </ul>
                {else}
                <p class="mt-8 text-m-regular text-neutral-800">Sem documentos.</p>
                {/if}
            </section>

            {if $service && $service->issuesDocument()}
            <section aria-labelledby="request-document">
                <h2 id="request-document" class="text-l-bold">Documento</h2>
                {if $document}
                <p class="mt-16 text-m-regular">{$document->title|escape} n.º {$document->reference()|escape}, emitido em {Content->date value=$document->issued_at format='date'}. Código de verificação: <strong>{$document->formattedCode()|escape}</strong>.</p>
                {if $document_file}<p class="mt-8"><a href="/ficheiros/{$document_file->uuid|escape}">Descarregar o PDF<span class="sr-only"> do {$document->title|escape} n.º {$document->reference()|escape}</span></a></p>{/if}
                {else}
                {if $document_problems}
                <ul class="mt-16 flex flex-col gap-8 list-disc pl-24 text-m-regular">
                    {foreach $document_problems as $problem}<li>{$problem|escape}</li>{/foreach}
                </ul>
                {else}
                <p class="mt-16 text-m-regular text-neutral-800">Confira os dados do pedido. Ao emitir, o documento fica numerado, o pedido fica concluído e o freguês recebe um email.</p>
                <form method="post" action="/gestao/servicos/pedidos/{$service_request->id}/emitir" class="mt-16">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <button type="submit" class="button">Emitir o documento</button>
                </form>
                {/if}
                {/if}
            </section>
            {/if}

            {if $service && ($service->checksIdentityInPerson() || $service->witnesses > 0)}
            <section aria-labelledby="request-checks">
                <h2 id="request-checks" class="text-l-bold">Verificações ao balcão</h2>
                <p class="mt-8 text-s-regular text-neutral-800">O pedido só pode ser concluído depois de registadas.</p>
                <ul class="mt-16 flex flex-col gap-16 list-none">
                    {if $service->checksIdentityInPerson()}
                    <li class="panel">
                        <p class="text-m-semibold">Identidade do freguês</p>
                        {if $service_request->identity_checked_at}
                        <p class="mt-8 text-m-regular">Confirmada em {Content->date value=$service_request->identity_checked_at format='datetime'}{if isset($checked_by[$service_request->identity_checked_by])} por {$checked_by[$service_request->identity_checked_by]|escape}{/if}.</p>
                        {else}
                        <p class="mt-8 text-m-regular text-neutral-800">Veja o documento de identificação do freguês ao balcão.</p>
                        <form method="post" action="/gestao/servicos/pedidos/{$service_request->id}/identidade" class="mt-16">
                            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                            <button type="submit" class="button button-secondary">Registar que confirmei a identidade</button>
                        </form>
                        {/if}
                    </li>
                    {/if}
                    {if $service->witnesses > 0}
                    <li class="panel">
                        <p class="text-m-semibold">Testemunhas</p>
                        {if $service_request->witnesses_checked_at}
                        <p class="mt-8 text-m-regular">Confirmadas em {Content->date value=$service_request->witnesses_checked_at format='datetime'}{if isset($checked_by[$service_request->witnesses_checked_by])} por {$checked_by[$service_request->witnesses_checked_by]|escape}{/if}.</p>
                        {else}
                        <p class="mt-8 text-m-regular text-neutral-800">Confirme presencialmente a identidade das testemunhas{if $service->witnesses_registered} e que estão recenseadas na freguesia{/if}.</p>
                        <form method="post" action="/gestao/servicos/pedidos/{$service_request->id}/testemunhas" class="mt-16">
                            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                            <button type="submit" class="button button-secondary">Registar que confirmei as testemunhas</button>
                        </form>
                        {/if}
                    </li>
                    {/if}
                </ul>
            </section>
            {/if}
        </div>

        {include file='Admin/Inbox/_follow_up.tpl'}
    </div>
</div>
{/block}
