{* The bar «agora» (App\Core\Home\NowBar, $bar): right after the main menu, on
   every public page. One link per item: the junta (to the opening hours of
   the footer), then the items of the modules. Computed when the page loads;
   nothing rotates, moves or updates by itself.

   Computer: one line; when it is too short, the texts marked `shrink` give
   way in turn (`first`, then `last`: the pharmacy's name), each never below
   a width that still reads; only then (is-crowded, set by public/js/junta-aberta.js) the
   items go on two lines. Phone (below md): the junta and the `inline` items on
   the first line, with «Mais» (only when there are `more` items), which opens
   a panel over the content (public/js/junta-aberta.js: the button, Escape and
   a tap outside close it, and the focus goes back to the button; without
   JavaScript the panel is a normal block under the bar); an alert has a
   second line, always visible. The item of the page being shown (`current`:
   the temperature on /tempo) has aria-current and a continuous underline,
   without the arrow. *}
<section aria-labelledby="now-bar-title" class="now-bar{if $bar.has_more} has-more{/if}" data-now-bar>
    <h2 id="now-bar-title" class="sr-only">Agora na freguesia</h2>
    <div class="content now-bar-row">
        <ul class="now-bar-list">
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
            <li class="now-bar-item is-{$item.mobile|escape}{if $item.shrink} shrinks-{$item.shrink|escape}{/if}">
                <a class="now-bar-link{if $item.current} is-current{/if}" href="{$item.url|escape}"{if $item.current} aria-current="page"{/if}>
                    {include file='shared/_icon.tpl' name=$item.icon size=20}
                    {if $item.sr}<span class="sr-only">{$item.sr|escape}</span>{/if}
                    {if $item.lead}<strong>{$item.lead|escape}</strong>{/if}
                    {if $item.sr_text}<span class="sr-only">{$item.sr_text|escape}. </span>{/if}
                    {if $item.text}<span class="now-bar-text{if $item.mobile === 'inline'} now-bar-wide-only{/if}">{$item.text|escape}</span>{/if}
                    {if $item.tail}<span class="now-bar-wide-only">· {$item.tail|escape}</span>{/if}
                    {if $item.note}<span class="now-bar-note now-bar-wide-only">({$item.note|escape})</span>{/if}
                    {if $item.alert}<span class="now-bar-alert is-{$item.alert.level|escape} now-bar-alert-inline">{include file='shared/_icon.tpl' name='warning' size=16}<span class="now-bar-text">{$item.alert.label|escape}</span></span>{/if}
                    {if !$item.current}<span class="now-bar-chevron now-bar-wide-only" aria-hidden="true">›</span>{/if}
                </a>
            </li>
            {/foreach}
        </ul>
        {if $bar.has_more}
        <button type="button" class="now-bar-more" aria-expanded="false" aria-controls="now-bar-panel" data-now-bar-toggle>Mais{include file='shared/_icon.tpl' name='chevron' size=14}</button>
        {/if}
    </div>
    {if $bar.alert}
    <a class="now-bar-alert-line" href="{$bar.alert.url|escape}">
        <span class="now-bar-alert is-{$bar.alert.level|escape}">{include file='shared/_icon.tpl' name='warning' size=16}<span class="now-bar-text">{$bar.alert.label|escape}</span></span>
        {if $bar.alert.until}<span>{$bar.alert.until|escape}</span>{/if}
        <span class="now-bar-chevron" aria-hidden="true">›</span>
    </a>
    {/if}
    {if $bar.has_more}
    <div id="now-bar-panel" class="now-bar-panel" data-now-bar-panel>
        <ul>
            {foreach $bar.items as $item}
            {if $item.mobile === 'more'}
            <li>
                <a class="now-bar-panel-link" href="{$item.url|escape}">
                    {include file='shared/_icon.tpl' name=$item.icon size=20}
                    <span class="now-bar-panel-text">
                        <span class="now-bar-panel-label">{$item.label|escape}</span>
                        <span class="now-bar-panel-value">{if $item.lead}<strong>{$item.lead|escape}</strong> {/if}{if $item.text}<strong>{$item.text|escape}</strong>{/if}{if $item.tail} · {$item.tail|escape}{/if}{if $item.note} <span class="now-bar-note">({$item.note|escape})</span>{/if}</span>
                    </span>
                    <span class="now-bar-chevron" aria-hidden="true">›</span>
                </a>
            </li>
            {/if}
            {/foreach}
        </ul>
    </div>
    {/if}
</section>
