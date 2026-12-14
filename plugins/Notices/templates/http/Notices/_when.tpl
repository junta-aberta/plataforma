{* When what a notice announces happens ($notice->occurs_from, occurs_until),
   in evidence; nothing when the notice has no date. *}
{if $notice->occurs_from}
<p class="notice-when">
    {include file='shared/_icon.tpl' name='calendar' size=20}
    <span><span class="font-bold">Quando:</span> <time datetime="{Content->isoDate value=$notice->occurs_from}">{Content->period start=$notice->occurs_from end=$notice->occurs_until}</time></span>
</p>
{/if}
