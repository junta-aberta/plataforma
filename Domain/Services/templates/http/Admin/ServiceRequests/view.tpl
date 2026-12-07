{block name='content'}
<div class="content">
    {include file='Admin/Inbox/_request_head.tpl'}

    <div class="inbox-request">
        <div class="inbox-request-main">
            <section class="admin-box" aria-labelledby="request-person">
                <h2 id="request-person" class="admin-box-title">Quem pede</h2>
                <div class="admin-box-body">
                    <dl class="admin-dl">
                        <dt>Nome</dt>
                        <dd>{$service_request->name|escape}</dd>
                        <dt>Contacto</dt>
                        <dd>
                            <a href="mailto:{$service_request->email|escape}">{$service_request->email|escape}</a>
                            {if $service_request->phone}<br>{$service_request->phone|escape}{/if}
                            <span class="admin-muted"> · {if $service_request->user_id}Conta de freguês{else}Sem conta (email confirmado){/if}</span>
                        </dd>
                        {foreach $answers as $answer}
                        <dt>{$answer.label|escape}</dt>
                        <dd>{Content->paragraphs text=$answer.value}</dd>
                        {/foreach}
                    </dl>
                </div>
            </section>

            {$witnesses = $service_request->witnessList()}
            {if $witnesses}
            <section aria-labelledby="request-witnesses">
                <h2 id="request-witnesses" class="inbox-section-title">Testemunhas</h2>
                <ul class="inbox-cards">
                    {foreach $witnesses as $witness}
                    <li class="admin-box inbox-card">
                        <h3 class="inbox-card-title">Testemunha {$witness@iteration}</h3>
                        <dl class="admin-dl admin-dl-stacked">
                            {foreach $witness as $label => $value}
                            <dt>{$label|escape}</dt>
                            <dd>{$value|escape}</dd>
                            {/foreach}
                        </dl>
                    </li>
                    {/foreach}
                </ul>
            </section>
            {/if}

            <section class="admin-box" aria-labelledby="request-attachments">
                <h2 id="request-attachments" class="admin-box-title">Anexos</h2>
                <div class="admin-box-body">
                    {if $attachments}
                    <ul class="inbox-files">
                        {foreach $attachments as $file}
                        <li>{include file='shared/_icon.tpl' name='document' size=18}<a href="/ficheiros/{$file->uuid|escape}">{$file->original_name|escape}</a> <span class="admin-muted">({Content->fileInfo name=$file->original_name bytes=$file->size})</span></li>
                        {/foreach}
                    </ul>
                    {else}
                    <p class="admin-muted">O freguês não juntou anexos.</p>
                    {/if}
                </div>
            </section>

            {include file='Admin/Inbox/_history.tpl'}
        </div>

        <aside class="inbox-request-side" aria-label="Tratar do pedido">
            <section class="admin-box inbox-next-step" aria-labelledby="request-next-step">
                <div class="inbox-next-step-head">
                    <h2 id="request-next-step">Próximo passo</h2>
                    {if $checks}<p class="inbox-next-step-progress">{$checks_done} de {count($checks)}</p>{/if}
                </div>

                {if $checks}
                <div class="inbox-next-step-section">
                    <h3 class="inbox-next-step-subtitle">Verificações ao balcão</h3>
                    <p class="admin-muted">{if $service && $service->issuesDocument()}Antes de emitir o {$service->documentKind()|escape}, registe o que confirmou ao balcão.{else}O pedido só pode ser concluído depois de registadas.{/if}</p>
                    <ul class="inbox-checks">
                        {foreach $checks as $check}
                        <li class="inbox-check{if $check.done_at} is-done{/if}">
                            <span class="inbox-check-mark" aria-hidden="true">{if $check.done_at}{include file='shared/_icon.tpl' name='check' size=15}{/if}</span>
                            <div class="inbox-check-body">
                                <p class="inbox-check-title">{$check.title|escape}<span class="sr-only">: {if $check.done_at}registada{else}por registar{/if}</span></p>
                                {if $check.done_at}
                                <p class="admin-muted">Confirmado{if $check.done_by} por {$check.done_by|escape}{/if} a {Content->date value=$check.done_at format='short'}.</p>
                                {if $checks_undoable}
                                <form method="post" action="/gestao/servicos/pedidos/{$service_request->id}/{$check.key}/anular">
                                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                    <button type="submit" class="admin-link-button">Anular<span class="sr-only"> o registo: {$check.title|escape}</span></button>
                                </form>
                                {/if}
                                {else}
                                <p class="admin-muted">{$check.help|escape}</p>
                                {if $inbox_item->isOpen()}
                                <form method="post" action="/gestao/servicos/pedidos/{$service_request->id}/{$check.key}">
                                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                    <button type="submit" class="button button-secondary button-small">Registar<span class="sr-only">: {$check.title|escape}</span></button>
                                </form>
                                {/if}
                                {/if}
                            </div>
                        </li>
                        {/foreach}
                    </ul>
                </div>
                {/if}

                <div class="inbox-next-step-action">
                    {if !$inbox_item->isOpen()}
                    <p class="inbox-next-step-done">{include file='shared/_icon.tpl' name='check' size=20}Pedido {$inbox_item->statusLabel()|lower|escape}.</p>
                    {if $document}<p class="inbox-next-step-document">{include file='shared/_icon.tpl' name='document' size=18}{if $document_file}<a href="/ficheiros/{$document_file->uuid|escape}">{$document->title|escape} n.º {$document->reference()|escape} (PDF)</a>{else}{$document->title|escape} n.º {$document->reference()|escape}{/if}</p>{/if}
                    {elseif $service && $service->issuesDocument() && !$document}
                    <form method="post" action="/gestao/servicos/pedidos/{$service_request->id}/emitir">
                        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                        <button type="submit" class="button button-block"{if $issue_blocked} disabled aria-describedby="request-issue-help"{/if}>Emitir {$service->documentKind()|escape}</button>
                    </form>
                    {if $issue_blocked}
                    <div id="request-issue-help" class="inbox-next-step-help">
                        {if $checks_done < count($checks)}<p>Registe as verificações ao balcão para poder emitir o {$service->documentKind()|escape}.</p>{/if}
                        {foreach $document_problems as $problem}<p>{$problem|escape}</p>{/foreach}
                    </div>
                    {else}
                    <p class="admin-muted">Ao emitir, o {$service->documentKind()|escape} fica numerado, com código de verificação. Depois, conclua o pedido para avisar o freguês.</p>
                    {/if}
                    {else}
                    {if $document}<p class="inbox-next-step-document">{include file='shared/_icon.tpl' name='document' size=18}{if $document_file}<a href="/ficheiros/{$document_file->uuid|escape}">{$document->title|escape} n.º {$document->reference()|escape} (PDF)</a>{else}{$document->title|escape} n.º {$document->reference()|escape}{/if}</p>{/if}
                    {$can_conclude = $checks_done == count($checks)}
                    <form method="post" action="/gestao/servicos/pedidos/{$service_request->id}/concluir">
                        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                        <button type="submit" class="button button-block"{if !$can_conclude} disabled aria-describedby="request-conclude-help"{/if}>Concluir pedido</button>
                    </form>
                    {if !$can_conclude}
                    <p id="request-conclude-help" class="inbox-next-step-help">Registe as verificações ao balcão para poder concluir o pedido.</p>
                    {else}
                    <p class="admin-muted">{if $document}O freguês recebe um email a dizer que o {$service->documentKind()|escape} está pronto.{else}O freguês recebe um email com o novo estado.{/if}</p>
                    {/if}
                    {/if}
                </div>
            </section>

            {include file='Admin/Inbox/_follow_up.tpl'}
        </aside>
    </div>
</div>
{/block}
