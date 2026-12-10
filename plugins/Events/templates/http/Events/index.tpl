{block name='content'}
<div class="content py-48">
    <div class="agenda-head">
        <h1 class="text-2xl-bold text-neutral-900">Agenda</h1>
        <nav aria-label="Forma de ver a agenda" class="agenda-views">
            <a href="/agenda"{if $view_mode === 'list'} aria-current="page"{/if}>Lista</a>
            <a href="/agenda?vista=mes"{if $view_mode === 'month'} aria-current="page"{/if}>Mês</a>
        </nav>
    </div>
    {if $view_mode === 'month'}
    {include file="file:`$smarty.current_dir`/_month.tpl"}
    {elseif $events}
    <ul class="mt-32 flex flex-col gap-24 list-none">
        {foreach $events as $event}
        <li>{include file="file:`$smarty.current_dir`/_item.tpl" event=$event heading='h2'}</li>
        {/foreach}
    </ul>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-16 text-m-regular text-neutral-800">Não há eventos agendados.</p>
    {/if}
</div>
{/block}
