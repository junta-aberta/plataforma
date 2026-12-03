{* When what a notice announces happens ($notice->occurs_from, occurs_until),
   in evidence; nothing when the notice has no date. *}
{if $notice->occurs_from}
<p class="notice-when">
    <svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 20 20"><rect x="2" y="4" width="16" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M2 8h16M6 2v4M14 2v4" stroke="currentColor" stroke-width="2"/></svg>
    <span><span class="font-bold">Quando:</span> <time datetime="{Content->isoDate value=$notice->occurs_from}">{Content->period start=$notice->occurs_from end=$notice->occurs_until}</time></span>
</p>
{/if}
