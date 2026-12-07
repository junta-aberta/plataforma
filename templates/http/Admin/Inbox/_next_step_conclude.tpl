{* "Próximo passo" of a request whose type has no action of its own: conclude
   it (POST /gestao/pedidos/:id/concluir; the type's guard may refuse it).
   Closed: what happened to it. Needs `inbox_item`. *}
<section class="admin-box inbox-next-step" aria-labelledby="inbox-next-step-title">
    <div class="inbox-next-step-head">
        <h2 id="inbox-next-step-title">Próximo passo</h2>
    </div>
    <div class="inbox-next-step-action">
        {if $inbox_item->isOpen()}
        <form method="post" action="/gestao/pedidos/{$inbox_item->id}/concluir">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <button type="submit" class="button button-block">Concluir pedido</button>
        </form>
        <p class="admin-muted">O freguês recebe um email com o novo estado. Para lhe escrever antes, use «Responder ao freguês».</p>
        {else}
        <p class="inbox-next-step-done">{include file='shared/_icon.tpl' name='check' size=20}Pedido {$inbox_item->statusLabel()|lower|escape}.</p>
        {/if}
    </div>
</section>
