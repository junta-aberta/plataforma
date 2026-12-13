{* Home of the management area (Admin\Dashboard::index()): the greeting and a
   sentence with what waits; «Precisa da sua atenção», in groups (late, due
   today or tomorrow, to approve or review, can wait), each with its count and
   one row per thing (the icon on the soft colour of the group, what it is,
   the title, the deadline and who has it, at most two actions: the primary
   button only when the decision is the user's); on the side «Na junta» (today
   and the next business day), «No site agora» and «Esta semana». On the
   phone, «Criar» comes after the list, the whole width. The buttons that
   change something are POST forms with the CSRF token and voltar=painel. *}
{block name='content'}
<div class="admin-dashboard">
    <div class="admin-dashboard-main">
        <div>
            <h1 class="admin-page-title">{$greeting|escape}</h1>
            <p class="admin-page-lead"><span class="inline-block first-letter:uppercase">{Content->date value=$today format='weekdayYear'}</span>{foreach $roles as $role} · {$role|escape}{/foreach}</p>
            {include file='shared/_flash.tpl'}
            <p class="admin-dashboard-summary">{$summary|escape}</p>
        </div>

        <section aria-labelledby="attention-title" class="admin-box admin-attention">
            <div class="admin-attention-head">
                <h2 id="attention-title" class="text-l-bold">Precisa da sua atenção</h2>
                {if $inbox}<a href="/gestao/pedidos" class="text-s-regular">Abrir a caixa de pedidos</a>{/if}
            </div>
            {foreach $groups as $group}
            <section aria-labelledby="attention-{$group.key}" class="admin-attention-group is-{$group.key}">
                <h3 id="attention-{$group.key}" class="admin-attention-group-title">{$group.name|escape} <span class="admin-attention-count"><span class="sr-only">(</span>{$group.count}<span class="sr-only">)</span></span></h3>
                <ul class="list-none">
                    {foreach $group.rows as $row}
                    <li class="admin-attention-row">
                        <span class="admin-attention-icon">{include file='shared/_icon.tpl' name=$row.icon size=20}</span>
                        <div class="admin-attention-body">
                            <span class="admin-attention-kind">{$row.kind|escape}</span>
                            <a href="{$row.url|escape}" class="admin-attention-link">{$row.title|escape}</a>
                            {if $row.when || $row.who}
                            <span class="admin-attention-meta">
                                {if $row.when}<span class="admin-attention-when">{include file='shared/_icon.tpl' name='clock' size=15}{$row.when|escape}</span>{/if}
                                {if $row.who}<span class="admin-muted">{$row.who|escape}</span>{/if}
                            </span>
                            {/if}
                        </div>
                        {if $row.actions}
                        <div class="admin-attention-actions">
                            {foreach $row.actions as $action}
                            {if $action.post}
                            <form method="post" action="{$action.url|escape}">
                                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                <input type="hidden" name="voltar" value="painel">
                                <button type="submit" class="button button-small{if !$action.primary} button-secondary{/if}">{$action.label|escape}{if $action.sr}<span class="sr-only">{$action.sr|escape}</span>{/if}</button>
                            </form>
                            {else}
                            <a href="{$action.url|escape}" class="button button-small{if !$action.primary} button-secondary{/if}">{$action.label|escape}{if $action.sr}<span class="sr-only">{$action.sr|escape}</span>{/if}</a>
                            {/if}
                            {/foreach}
                        </div>
                        {/if}
                    </li>
                    {/foreach}
                </ul>
                {foreach $group.more as $more}
                <p class="admin-attention-more"><a href="{$more.url|escape}">{$more.text|escape}</a></p>
                {/foreach}
            </section>
            {foreachelse}
            <div class="admin-attention-empty">
                <span class="admin-attention-done">{include file='shared/_icon.tpl' name='check' size=32}</span>
                <p class="text-l-bold">Está tudo em dia.</p>
                {if $inbox && $inbox.next}
                <p>O próximo prazo é <strong>{Content->date value=$inbox.next->due_on format='weekday'}</strong>: <a href="{$inbox.next->adminPath()|escape}">{$inbox.next->title|escape}</a>.</p>
                {/if}
            </div>
            {/foreach}
            {if $inbox && $inbox.open > $inbox.urgent}
            <p class="admin-attention-foot">{if $inbox.urgent == 0}{if $inbox.open == 1}O pedido aberto está dentro do prazo.{else}Os {$inbox.open} pedidos abertos estão dentro do prazo.{/if}{elseif $inbox.open - $inbox.urgent == 1}O outro pedido está dentro do prazo.{else}Os outros {$inbox.open - $inbox.urgent} pedidos estão dentro do prazo.{/if} <a href="/gestao/pedidos">Abrir a caixa de pedidos</a></p>
            {/if}
        </section>

        {if isset($admin_create)}
        <div class="admin-dashboard-create">{include file='Admin/_create_menu.tpl' block=true}</div>
        {/if}
    </div>

    <aside aria-label="Resumo" class="admin-dashboard-side">
        <section aria-labelledby="day-title" class="admin-box admin-side-box">
            <h2 id="day-title" class="admin-side-title">Na junta</h2>
            {foreach $days as $day}
            <div class="admin-day">
                <p class="admin-day-label">{$day.label|escape}{if $day.hours}<span class="admin-muted">: {$day.hours|escape}</span>{/if}</p>
                {if $day.entries}
                <ul class="list-none">
                    {foreach $day.entries as $entry}
                    <li class="admin-day-entry">
                        <span class="admin-day-time">{if $entry.time}{$entry.time_label|escape}{else}Todo o dia{/if}</span>
                        <span><a href="{$entry.url|escape}">{$entry.title|escape}</a>{if $entry.note}<br><span class="text-s-regular admin-muted">{$entry.note|escape}</span>{/if}</span>
                    </li>
                    {/foreach}
                </ul>
                {else}
                <p class="text-s-regular admin-muted">Nada marcado.</p>
                {/if}
            </div>
            {/foreach}
        </section>

        {if $site_now}
        <section aria-labelledby="site-now-title" class="admin-box admin-side-box">
            <h2 id="site-now-title" class="admin-side-title">No site agora</h2>
            <dl class="admin-side-list">
                {foreach $site_now as $line}
                <div>
                    <dt class="text-s-regular admin-muted">{$line.label|escape}</dt>
                    <dd><a href="{$line.url|escape}">{$line.text|escape}</a>{if $line.detail} · {$line.detail|escape}{/if}{if $line.warning} · <strong class="admin-warning-text">{$line.warning|escape}</strong>{/if}</dd>
                </div>
                {/foreach}
            </dl>
        </section>
        {/if}

        {if $week}
        <section aria-labelledby="week-title" class="admin-box admin-side-box">
            <div>
                <h2 id="week-title" class="admin-side-title">Esta semana</h2>
                <p class="text-s-regular admin-muted">De segunda a hoje, comparado com os mesmos dias da semana anterior</p>
            </div>
            <dl class="admin-week">
                {foreach $week as $figure}
                <div>
                    <dt>{$figure.label|escape}</dt>
                    <dd><strong class="admin-week-value">{$figure.value|escape}</strong><span class="text-s-regular admin-muted">{$figure.change|escape}</span></dd>
                </div>
                {/foreach}
            </dl>
            <a href="/gestao/pedidos?estado=fechados" class="text-s-regular">Ver os pedidos fechados</a>
        </section>
        {/if}
    </aside>
</div>
{/block}
