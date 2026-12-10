{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Avisos das reuniões por email</h1>
        {include file='shared/_flash.tpl'}
        {if $subscription->confirmed_at}
        <p class="mt-16 text-m-regular">Este email recebe os avisos das reuniões {$subscription->orgaosSentence()|escape}: quando são marcadas, na véspera, se forem canceladas e quando a ata é publicada.</p>
        <div class="mt-24">
            {Form->open form='Meetings.MeetingSubscription/Main'}
                <div class="flex flex-col gap-24">
                    {Form->field name='orgaos'}
                    <div><button type="submit" class="button">Guardar</button></div>
                </div>
            {Form->close}
        </div>
        {else}
        <p class="mt-16 text-m-regular">Confirme que quer receber por email os avisos das reuniões {$subscription->orgaosSentence()|escape}.</p>
        <form method="post" action="" class="mt-24">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="confirm" value="1">
            <button type="submit" class="button">Confirmar</button>
        </form>
        {/if}
        <form method="post" action="" class="mt-32">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="cancel" value="1">
            <button type="submit" class="button button-secondary">{if $subscription->confirmed_at}Deixar de receber{else}Não quero receber{/if}</button>
        </form>
    </div>
</div>
{/block}
