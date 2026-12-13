{* Alerts and newsletter in the management: how many receive each list, and
   what was sent or is waiting (the alerts and the weekly newsletter go by
   themselves; the messages are written here). *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Alertas e newsletter</h1>
        <a href="{$content_url}/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova mensagem</a>
    </div>
    {include file='shared/_flash.tpl'}
    <div class="mt-16 admin-box max-w-prose">
        <h2 class="admin-box-title">Inscritos</h2>
        <div class="admin-box-body">
            <dl class="admin-stats">
                <div><dt>Recebem os alertas</dt><dd>{$counts.alerts}</dd></div>
                <div><dt>Recebem a newsletter</dt><dd>{$counts.newsletter}</dd></div>
                <div><dt>Por confirmar</dt><dd>{$counts.unconfirmed}</dd></div>
            </dl>
            <p class="mt-16 text-s-regular text-neutral-700">Os alertas (avisos urgentes, cortes, encerramentos da junta e avisos meteorológicos laranja e vermelho) e a newsletter de sexta-feira saem sozinhos. As mensagens da junta escrevem-se aqui. As pessoas inscrevem-se em <a href="/subscrever">/subscrever</a>.</p>
        </div>
    </div>
    {if $issues}
    <div class="mt-24 admin-box admin-list">
        <table>
            <caption class="sr-only">Envios</caption>
            <thead>
                <tr>
                    <th scope="col">Assunto</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Para</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $issues as $row}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}" class="admin-list-title">{$row->subject|escape}</a>
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}">Ver<span class="sr-only"> «{$row->subject|escape}»</span></a>
                            {if $row->isEditable()}<span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->subject|escape}»</span></a>
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->subject|escape}»</span></a>{/if}
                        </span>
                    </td>
                    <td data-label="Tipo">{$row->kindLabel()|escape}</td>
                    <td data-label="Para">{$row->listLabel()|escape}</td>
                    <td data-label="Estado"><span class="admin-tag {if $row->status === 'sent'}admin-tag-published{elseif $row->status === 'pending'}admin-tag-soon{elseif $row->status === 'queued'}admin-tag-scheduled{else}admin-tag-draft{/if}">{$row->statusLabel()|escape}</span>{if $row->sent_at} <span class="text-s-regular">{Content->date value=$row->sent_at format='datetime'}{if $row->recipients !== null}, {$row->recipients} {if $row->recipients == 1}inscrito{else}inscritos{/if}{/if}</span>{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 max-w-prose text-m-regular text-neutral-800">Ainda não foi enviado nada. Os alertas saem logo que há um aviso urgente, um corte, um encerramento da junta ou um aviso meteorológico laranja ou vermelho; a newsletter sai à sexta-feira com o que vem aí e as novidades da semana. Uma mensagem da junta aos inscritos escreve-se em «Nova mensagem».</p>
    {/if}
</div>
{/block}
