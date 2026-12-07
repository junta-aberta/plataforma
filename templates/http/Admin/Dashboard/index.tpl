{block name='content'}
<div class="flex flex-col gap-24">
    <div class="admin-page-head">
        <div>
            <h1 class="admin-page-title">{$greeting|escape}</h1>
            <p class="admin-page-lead"><span class="inline-block first-letter:uppercase">{Content->date value=$today format='weekdayYear'}</span>{foreach $roles as $role} · {$role|escape}{/foreach}</p>
        </div>
        {if $shortcuts}
        <nav aria-label="Atalhos" class="flex flex-wrap gap-8">
            {foreach $shortcuts as $shortcut}
            <a href="{$shortcut.url|escape}" class="button{if !$shortcut@first} button-secondary{/if}">{if $shortcut@first}{include file='shared/_icon.tpl' name='plus' size=18}{/if}{$shortcut.label|escape}</a>
            {/foreach}
        </nav>
        {/if}
    </div>

    <div class="flex flex-wrap items-start gap-24">
        <section aria-labelledby="attention-title" class="admin-box min-w-0 flex-[999_1_32rem]">
            <h2 id="attention-title" class="px-24 pt-24 text-l-bold">Precisa da sua atenção</h2>
            <ul class="list-none">
                {if $inbox}
                <li class="admin-attention-item">
                    <div class="flex flex-wrap items-baseline justify-between gap-8">
                        <h3 class="admin-attention-title">{include file='shared/_icon.tpl' name='inbox' size=22}{if $inbox.open == 1}1 pedido por resolver{else}{$inbox.open} pedidos por resolver{/if}</h3>
                        <a href="/gestao/pedidos" class="text-m-semibold">Abrir a caixa de pedidos</a>
                    </div>
                    {if $inbox.due}
                    <ul class="admin-due-list">
                        {foreach $inbox.due as $item}
                        {$deadline = $item->deadline()}
                        <li class="admin-due-item is-{$deadline.state}">
                            <span class="admin-tag admin-tag-{$deadline.state}">{if $deadline.state === 'late'}{include file='shared/_icon.tpl' name='alert' size=15}{else}{include file='shared/_icon.tpl' name='clock' size=15}{/if}{$deadline.label|escape}</span>
                            <a href="{$item->adminPath()|escape}" class="min-w-[12rem] flex-1 font-semibold">{$item->title|escape}</a>
                            <span class="text-s-regular admin-muted">{$item->typeLabel()|escape} · {$item->name|escape}</span>
                        </li>
                        {/foreach}
                    </ul>
                    {/if}
                    {if $inbox.open == 0}
                    <p class="admin-attention-text">Não há pedidos por resolver.</p>
                    {elseif $inbox.due_count > count($inbox.due)}
                    <p class="admin-attention-text">Há mais {$inbox.due_count - count($inbox.due)} atrasados ou a vencer até amanhã, na caixa de pedidos.</p>
                    {elseif $inbox.open > $inbox.due_count}
                    <p class="admin-attention-text">{if $inbox.due_count == 0}Estão todos dentro do prazo.{elseif $inbox.open - $inbox.due_count == 1}O outro pedido está dentro do prazo.{else}Os outros {$inbox.open - $inbox.due_count} pedidos estão dentro do prazo.{/if}</p>
                    {/if}
                </li>
                {/if}
                {foreach $attention as $entry}
                <li class="admin-attention-item">
                    <div class="flex flex-wrap items-center justify-between gap-16">
                        <div class="flex flex-col">
                            <h3 class="admin-attention-title">{include file='shared/_icon.tpl' name=$entry.icon size=22}{$entry.title|escape}</h3>
                            {if $entry.text}<p class="admin-attention-text">{$entry.text|escape}</p>{/if}
                        </div>
                        {if $entry.url}<a href="{$entry.url|escape}" class="text-m-semibold">{$entry.link|escape}</a>{/if}
                    </div>
                    {if $entry.items}
                    <ul class="list-none">
                        {foreach $entry.items as $item}
                        <li class="py-8{if !$item@first} border-t border-neutral-100{/if}"><a href="{$item.url|escape}" class="font-semibold">{$item.title|escape}</a>{if $item.meta} <span class="text-s-regular admin-muted">· {$item.meta|escape}</span>{/if}</li>
                        {/foreach}
                    </ul>
                    {/if}
                </li>
                {foreachelse}
                {if !$inbox}
                <li class="admin-attention-item"><p class="admin-muted">Nada pendente.</p></li>
                {/if}
                {/foreach}
            </ul>
        </section>

        {if $inbox}
        <section aria-labelledby="week-title" class="admin-box flex flex-[1_1_18rem] flex-col gap-16 px-24 pt-24 pb-24">
            <div>
                <h2 id="week-title" class="text-l-bold">Esta semana</h2>
                <p class="text-s-regular admin-muted">Últimos 7 dias</p>
            </div>
            <dl class="admin-stats">
                <div><dt>Pedidos recebidos</dt><dd>{$inbox.received}</dd></div>
                <div><dt>Pedidos fechados</dt><dd>{$inbox.closed}</dd></div>
                <div><dt>Por resolver agora</dt><dd>{$inbox.open}</dd></div>
            </dl>
            <a href="/gestao/pedidos?estado=fechados" class="text-s-regular">Ver os pedidos fechados</a>
        </section>
        {/if}
    </div>
</div>
{/block}
