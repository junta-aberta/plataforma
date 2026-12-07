{* Heading of the page of a request of the inbox (FollowsInboxItem): the link
   back to the inbox, the request's title, "Pedido n.º 1 · Ana · recebido a
   5 dez., 10h20" and, on the right (below on a phone), the status and the
   deadline, as the inbox shows them. Then the flash message. *}
<div class="inbox-request-head">
    <div>
        <p class="admin-breadcrumb"><a href="{$inbox_back_url|escape}">← Pedidos</a></p>
        <h1 class="admin-page-title">{$inbox_item->title|escape}</h1>
        <p class="inbox-request-meta">{$inbox_item->reference|escape} · {$inbox_item->name|escape} · recebido a <time datetime="{Content->isoDate value=$inbox_item->created}">{Content->date value=$inbox_item->created format='short'}</time></p>
    </div>
    <ul class="inbox-request-tags" aria-label="Estado e prazo">
        <li><span class="status-badge status-{$inbox_item->status|escape}">{$inbox_item->statusLabel()|escape}</span></li>
        {if $inbox_item->isOpen()}<li>{include file='Admin/Inbox/_deadline_tag.tpl' item=$inbox_item}</li>{/if}
    </ul>
</div>
{include file='shared/_flash.tpl'}
