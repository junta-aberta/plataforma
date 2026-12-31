{* The items of the bar «agora» ($bar), shared by its two places: the general
   bar of the header on the computer (layout.tpl) and its own row on the
   smaller screens (shared/_now_bar.tpl). *}
{if $bar.junta}
<li class="now-bar-junta">
    <a class="now-bar-link" href="#horario">
        <span class="now-bar-dot is-{$bar.junta.state|escape}" aria-hidden="true"></span>
        <span class="now-bar-wide"><span class="now-bar-text">Junta <strong>{$bar.junta.word|escape}</strong></span>{if $bar.junta.detail} · {$bar.junta.detail|escape}{/if}</span>
        <span class="now-bar-narrow"><span class="sr-only">Junta </span><strong>{$bar.junta.word_start|escape}</strong>{if $bar.junta.detail} · {$bar.junta.detail|escape}{/if}</span>
        <span class="now-bar-chevron" aria-hidden="true">›</span>
    </a>
</li>
{/if}
{foreach $bar.items as $item}
<li class="now-bar-item is-{$item.mobile|escape}{if $item.shrink} shrinks-{$item.shrink|escape}{/if}{if $item.alert} has-alert{/if}">
    <a class="now-bar-link{if $item.current} is-current{/if}" href="{$item.url|escape}"{if $item.current} aria-current="page"{/if}>
        {include file='shared/_icon.tpl' name=$item.icon size=20}
        {if $item.sr}<span class="sr-only">{$item.sr|escape}</span>{/if}
        {if $item.lead}<strong>{$item.lead|escape}</strong>{/if}
        {if $item.sr_text}<span class="sr-only">{$item.sr_text|escape}. </span>{/if}
        {if $item.text}<span class="now-bar-text{if $item.mobile === 'inline'} now-bar-wide-only{/if}">{$item.text|escape}</span>{/if}
        {if $item.tail}<span class="now-bar-wide-only">· {$item.tail|escape}</span>{/if}
        {if $item.note}<span class="now-bar-note now-bar-wide-only">({$item.note|escape})</span>{/if}
        {if $item.alert}<span class="now-bar-alert is-{$item.alert.level|escape} now-bar-alert-inline">{include file='shared/_icon.tpl' name='warning' size=16}<span class="now-bar-text">{$item.alert.label|escape}</span>{if $item.alert.until}<span class="sr-only">, {$item.alert.until|escape}</span>{/if}</span>{/if}
        {if !$item.current}<span class="now-bar-chevron now-bar-wide-only" aria-hidden="true">›</span>{/if}
    </a>
</li>
{/foreach}
