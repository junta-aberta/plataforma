{*
 * Opening hours on the public pages (App\Core\Hours\OpeningHours::display()):
 * whether it is open now (the headline and, lighter, the next change), the
 * week (consecutive equal days together, today's line marked «Hoje»), the
 * note and the days ahead with other hours (special days, holidays; today's
 * first), in a box with the calendar icon.
 *
 * Parameters:
 *   hours       OpeningHours::display()
 *   list_class  classes of the <dl> of the week
 *   text_class  classes of the paragraphs (optional)
 *   subject     «Junta» (optional): the status in the words of the bar
 *               «agora» (OpeningHours::now(), the same text in both places:
 *               «Junta fechada · abre segunda-feira às 9h00»)
 *}
{if $hours.set}
{if isset($subject) && $hours.now}
<p class="opening-status{if $hours.open} is-open{/if} is-state-{$hours.now.state|escape}{if isset($text_class)} {$text_class}{/if}"><span><span class="opening-status-headline">{$subject|escape} {$hours.now.word|escape}</span>{if $hours.now.detail} <span class="opening-status-detail"><span class="opening-status-separator">· </span>{$hours.now.detail|escape}</span>{/if}</span></p>
{else}
<p class="opening-status{if $hours.open} is-open{/if}{if isset($text_class)} {$text_class}{/if}"><span><span class="opening-status-headline">{$hours.headline|escape}</span>{if $hours.detail} <span class="opening-status-detail">{$hours.detail|escape}</span>{/if}</span></p>
{/if}
<dl class="opening-week {$list_class}">
    {foreach $hours.summary as $line}
    <dt>{$line.days|escape}{if $line.today} <span class="opening-today">Hoje</span>{/if}</dt>
    <dd{if $line.closed} class="is-closed"{/if}>{Content->hours text=$line.hours}</dd>
    {/foreach}
</dl>
{/if}
{if $hours.note}<p class="opening-note{if isset($text_class)} {$text_class}{/if}">{$hours.note|escape}</p>{/if}
{if $hours.exceptions}
<div class="opening-exceptions{if isset($text_class)} {$text_class}{/if}">
    {include file='shared/_icon.tpl' name='calendar' size=22}
    <div>
        <p class="opening-exceptions-title">Alterações de horário</p>
        <ul>
            {foreach $hours.exceptions as $day}
            <li{if $day.today} class="is-today"{/if}><strong>{if $day.today}Hoje, {/if}<time datetime="{$day.date}">{$day.when|escape}</time>:</strong> <span class="opening-exception-reason">{$day.label|escape}</span> ({if $day.hours == 'Encerrado'}encerrado{else}{Content->hours text=$day.hours}{/if})</li>
            {/foreach}
        </ul>
    </div>
</div>
{/if}
