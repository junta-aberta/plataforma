{* A month of the agenda as a calendar ($month, $weeks, $month_name, …): a
   table Monday to Sunday; below md, a list of the days with events (CSS). An
   event of several days is on each one; the time shows on its first day. *}
{$weekdays = [1 => 'segunda-feira', 2 => 'terça-feira', 3 => 'quarta-feira', 4 => 'quinta-feira', 5 => 'sexta-feira', 6 => 'sábado', 7 => 'domingo']}
{$short = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom']}
<section aria-labelledby="calendar-title" class="mt-32">
    <div class="calendar-nav">
        {if $has_previous}<a href="/agenda?vista=mes&amp;mes={$month.previous}" rel="nofollow" class="calendar-nav-link"><span class="calendar-nav-back">{include file='shared/_icon.tpl' name='arrow' size=18}</span><span class="sr-only">Mês anterior: </span>{$previous_name|escape}</a>{else}<span></span>{/if}
        <h2 id="calendar-title" class="text-xl-bold calendar-title">{$month_name|escape}</h2>
        {if $has_next}<a href="/agenda?vista=mes&amp;mes={$month.next}" rel="nofollow" class="calendar-nav-link"><span class="sr-only">Mês seguinte: </span>{$next_name|escape}{include file='shared/_icon.tpl' name='arrow' size=18}</a>{else}<span></span>{/if}
    </div>
    {if $month.current !== $current_month}<p class="mt-8"><a class="link-standalone" href="/agenda?vista=mes">Voltar a este mês</a></p>{/if}
    {if !$event_count}
    <p class="mt-16 text-m-regular text-neutral-800">Não há eventos em {$month_name|escape}.</p>
    {/if}
    <table class="month-calendar{if !$event_count} is-empty{/if}" aria-labelledby="calendar-title">
        <thead>
            <tr>
                {foreach $short as $number => $label}
                <th scope="col"><abbr title="{$weekdays[$number]}">{$label}</abbr></th>
                {/foreach}
            </tr>
        </thead>
        <tbody>
            {foreach $weeks as $week}
            <tr>
                {foreach $week as $day}
                <td class="{if !$day.in_month}is-outside{/if}{if $day.today} is-today{/if}{if $day.events} has-events{/if}">
                    {if $day.in_month}
                    <p class="calendar-day"{if $day.today} aria-current="date"{/if}><span class="calendar-day-weekday">{$weekdays[$day.weekday]}, </span><span class="calendar-day-number">{$day.day}</span>{if $day.today} <span class="calendar-today">Hoje</span>{/if}</p>
                    {if $day.events}
                    <ul class="calendar-events">
                        {foreach $day.events as $entry}
                        {$event = $entry.event}
                        <li><a href="/agenda/{$event->id}">{if $entry.starts_here}<time datetime="{Content->isoDate value=$event->starts_at}">{Content->date value=$event->starts_at format='time'}</time> {/if}{$event->title|escape}</a></li>
                        {/foreach}
                    </ul>
                    {/if}
                    {else}
                    <span class="calendar-day calendar-day-outside" aria-hidden="true">{$day.day}</span>
                    {/if}
                </td>
                {/foreach}
            </tr>
            {/foreach}
        </tbody>
    </table>
</section>
