{* The page of the link of the emails: confirm (a subscription not confirmed
   yet), leave one list (?sair=, the link at the end of each email), the
   switches, and cancel everything. Every change is a POST. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Receber por email</h1>
        {include file='shared/_flash.tpl'}
        {if !$subscriber->confirmed_at}
        <p class="mt-16 text-m-regular">Confirme que quer receber {$subscriber->listsSentence()|escape} da freguesia neste email.</p>
        <form method="post" action="" class="mt-24">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="confirm" value="1">
            <button type="submit" class="button">Confirmar</button>
        </form>
        {else}
        {if $leave}
        <div class="mt-16 newsletter-leave">
            <p class="text-m-regular">Quer deixar de receber {if $leave === 'alerts'}os alertas{else}a newsletter{/if}?</p>
            <form method="post" action="" class="mt-16">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <input type="hidden" name="leave" value="{$lists[$leave].slug|escape}">
                <button type="submit" class="button">Deixar de receber {if $leave === 'alerts'}os alertas{else}a newsletter{/if}</button>
            </form>
        </div>
        {/if}
        <p class="mt-24 text-m-regular">Este email recebe {$subscriber->listsSentence()|escape}. Escolha o que quer receber:</p>
        <div class="mt-16">
            {Form->open form='Newsletter.Subscriber/Main'}
                <div class="flex flex-col gap-24">
                    <fieldset class="newsletter-switches">
                        <legend class="sr-only">O que quer receber</legend>
                        {Form->field name='alerts'}
                        {Form->field name='newsletter'}
                    </fieldset>
                    <div><button type="submit" class="button">Guardar</button></div>
                </div>
            {Form->close}
        </div>
        {/if}
        <form method="post" action="" class="mt-32">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="cancel" value="1">
            <button type="submit" class="button button-secondary">{if $subscriber->confirmed_at}Deixar de receber tudo{else}Não quero receber{/if}</button>
        </form>
    </div>
</div>
{/block}
