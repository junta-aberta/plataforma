{*
 * Opening hours on the public pages (App\Core\Hours\OpeningHours::display()):
 * whether it is open now, the week (consecutive equal days together), the
 * note and the days ahead with other hours (special days, holidays; today's
 * first, marked «Hoje»).
 *
 * Parameters:
 *   hours       OpeningHours::display()
 *   list_class  classes of the <dl> of the week
 *   text_class  classes of the paragraphs (optional)
 *}
{if $hours.set}
<p class="opening-status{if $hours.open} is-open{/if}{if isset($text_class)} {$text_class}{/if}">{$hours.status|escape}</p>
<dl class="{$list_class}">
    {foreach $hours.summary as $line}
    <dt>{$line.days|escape}</dt>
    <dd>{Content->hours text=$line.hours}</dd>
    {/foreach}
</dl>
{/if}
{if $hours.note}<p class="opening-note{if isset($text_class)} {$text_class}{/if}">{$hours.note|escape}</p>{/if}
{if $hours.exceptions}
<div class="opening-exceptions{if isset($text_class)} {$text_class}{/if}">
    <p class="font-semibold">Horário alterado e encerramentos</p>
    <ul>
        {foreach $hours.exceptions as $day}
        <li{if $day.today} class="is-today"{/if}>{if $day.today}<strong>Hoje</strong>, {/if}<time datetime="{$day.date}">{$day.when|escape}</time>: {$day.label|escape} ({if $day.hours == 'Encerrado'}encerrado{else}{Content->hours text=$day.hours}{/if})</li>
        {/foreach}
    </ul>
</div>
{/if}
