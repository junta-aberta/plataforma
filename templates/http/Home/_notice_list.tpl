{* The notices of the next days (App\Core\Home\NoticeStrip), on the home page
   (Home/_notice_strip.tpl, the first three) and on /proximos-avisos (all):
   each one with, in this order, the label of its kind (red for the urgent
   notices and the outages, amber for the junta's hours; the words say it, the
   colour only helps), when, and the title, the only link. $notices, and
   $heading: the level of the titles (h3 on the home page, h2 on its page).
   One line per notice in three columns on the computer, three lines on the
   phone; nothing is cut. *}
<ul class="divided-list is-compact notice-strip-list">
    {foreach $notices as $notice}
    <li class="notice-strip-item">
        <p class="notice-strip-kind is-{$notice.tone|escape}">{$notice.kind|escape}</p>
        <p class="notice-strip-when">{if $notice.datetime}<time datetime="{$notice.datetime|escape}">{$notice.when|escape}</time>{else}{$notice.when|escape}{/if}</p>
        <{$heading} class="notice-strip-name"><a href="{$notice.url|escape}">{$notice.title|escape}</a></{$heading}>
    </li>
    {/foreach}
</ul>
