{* The page of an appointment (the link of the emails): confirm, see,
   cancel. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">A sua marcação</h1>
        {include file='shared/_flash.tpl'}
        <dl class="mt-24 panel flex flex-col gap-12 text-m-regular">
            <div><dt class="text-s-regular text-neutral-800">Dia e hora</dt><dd class="font-semibold">{$when|escape}</dd></div>
            <div><dt class="text-s-regular text-neutral-800">Assunto</dt><dd>{$appointment->subject|escape}</dd></div>
            <div><dt class="text-s-regular text-neutral-800">Nome</dt><dd>{$appointment->name|escape}</dd></div>
            <div><dt class="text-s-regular text-neutral-800">Estado</dt><dd>{$appointment->statusLabel()|escape}{if $appointment->status === 'cancelled' && $appointment->cancelled_by === 'junta'} pela junta{/if}</dd></div>
        </dl>
        {if $info && $appointment->status === 'booked'}<div class="mt-16 text-m-regular">{Content->paragraphs text=$info}</div>{/if}
        {if $appointment->status === 'pending' && $appointment->isAhead()}
        <form method="post" action="" class="mt-24">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="confirm" value="1">
            <button type="submit" class="button">Confirmar a marcação</button>
        </form>
        {/if}
        {if $appointment->canCancel()}
        <form method="post" action="" class="mt-24">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="cancel" value="1">
            <button type="submit" class="button button-secondary">{if $appointment->status === 'pending'}Não quero esta marcação{else}Cancelar a marcação{/if}</button>
        </form>
        {/if}
        <p class="mt-32 text-m-regular"><a class="link-standalone" href="/marcar">Fazer outra marcação</a></p>
    </div>
</div>
{/block}
