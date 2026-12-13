{* An issue as the subscribers get it and, for a message not sent yet, the
   test, the sending (or the review, for a staff account), the edit and the
   delete. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Alertas e newsletter</a></p>
    <h1 class="admin-page-title">{$issue->subject|escape}</h1>
    {include file='shared/_flash.tpl'}
    <p class="mt-8 text-s-regular text-neutral-700">{$issue->kindLabel()|escape} · para quem recebe {if $issue->list === 'alerts'}os alertas{else}a newsletter{/if} · <span class="admin-tag {if $issue->status === 'sent'}admin-tag-published{elseif $issue->status === 'pending'}admin-tag-soon{elseif $issue->status === 'queued'}admin-tag-scheduled{else}admin-tag-draft{/if}">{$issue->statusLabel()|escape}</span>{if $issue->sent_at} · enviada a {Content->date value=$issue->sent_at format='datetime'}{if $issue->recipients !== null} para {$issue->recipients} {if $issue->recipients == 1}inscrito{else}inscritos{/if}{/if}{/if}</p>
    <div class="mt-24 admin-box max-w-prose">
        <h2 class="admin-box-title">O email</h2>
        <div class="admin-box-body newsletter-preview">
            <p class="text-s-regular text-neutral-700">Assunto: <strong>{$issue->subject|escape}</strong></p>
            {foreach $paragraphs as $paragraph}
            <p class="mt-16 text-m-regular">{$paragraph|escape|nl2br}</p>
            {/foreach}
            {if $issue->url}<p class="mt-16"><a href="{$issue->url|escape}" class="button button-small">Ver no site</a></p>{/if}
            <p class="mt-24 text-s-regular text-neutral-700">No fim, cada email leva o link para mudar o que recebe ou deixar de receber.</p>
        </div>
    </div>
    {if $issue->isEditable()}
    <div class="mt-24 flex flex-wrap gap-16 items-start">
        <form method="post" action="{$content_url}/{$issue->id}/enviar">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            {if $can_send}
            <button type="submit" class="button">Enviar a {$recipients} {if $recipients == 1}inscrito{else}inscritos{/if}</button>
            {elseif $issue->status === 'pending'}
            <p class="text-m-regular">À espera de revisão: o executivo ou o administrador da junta enviam-na.</p>
            {else}
            <button type="submit" class="button">Enviar para revisão</button>
            {/if}
        </form>
        <form method="post" action="{$content_url}/{$issue->id}/teste">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <button type="submit" class="button button-secondary">Enviar um teste para mim</button>
        </form>
        <a href="{$content_url}/{$issue->id}/editar" class="button button-secondary">Editar</a>
        <a href="{$content_url}/{$issue->id}/apagar" class="button button-secondary">Apagar</a>
    </div>
    {/if}
</div>
{/block}
