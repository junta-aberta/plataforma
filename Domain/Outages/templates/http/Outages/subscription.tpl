{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Avisos de cortes por email</h1>
        <p class="mt-16 text-m-regular">{if $subscription->confirmed_at}Este email recebe os avisos de cortes da freguesia.{else}Confirme que quer receber por email os avisos de cortes da freguesia.{/if}</p>
        <div class="mt-24 flex flex-wrap gap-16">
            {if !$subscription->confirmed_at}
            <form method="post" action="">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <input type="hidden" name="confirm" value="1">
                <button type="submit" class="button">Confirmar</button>
            </form>
            {/if}
            <form method="post" action="">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <input type="hidden" name="cancel" value="1">
                <button type="submit" class="button button-secondary">{if $subscription->confirmed_at}Deixar de receber{else}Não quero receber{/if}</button>
            </form>
        </div>
    </div>
</div>
{/block}
