{* The bar «agora» (App\Core\Home\NowBar, $bar), on every public page. One
   link per item: the junta (to the opening hours of the footer), then the
   items of the modules (shared/_now_bar_items.tpl). Computed when the page
   loads; nothing rotates, moves or updates by itself.

   Two places, one shown at a time (the other is display:none, so out of the
   tab order and of the screen readers): from xl, on the left of the general
   bar of the header (layout.tpl, `.now-bar-in-header`), in its colours; below
   xl, this row right after the main menu.

   Computer: one line; when it is too short, the texts marked `shrink` give
   way in turn (`first`, then `last`: the pharmacy's name), each never below
   a width that still reads; only then (is-crowded, set by public/js/junta-aberta.js) the
   items go on two lines. Below xl: the junta and the `inline` items on
   the first line, with «Mais» (only when there are `more` items), which opens
   a panel over the content (public/js/junta-aberta.js: the button, Escape and
   a tap outside close it, and the focus goes back to the button; without
   JavaScript the panel is a normal block under the bar); an alert has a
   second line, always visible, with only its label (the icon and the colour
   of the level; until when, for screen readers). The item of the page being shown (`current`:
   the temperature on /tempo) has aria-current and a continuous underline,
   without the arrow. *}
<section aria-labelledby="now-bar-title" class="now-bar now-bar-in-row{if $bar.has_more} has-more{/if}" data-now-bar>
    <h2 id="now-bar-title" class="sr-only">Agora na freguesia</h2>
    <div class="content now-bar-row">
        <ul class="now-bar-list">
            {include file='shared/_now_bar_items.tpl' bar=$bar}
        </ul>
        {if $bar.has_more}
        <button type="button" class="now-bar-more" aria-expanded="false" aria-controls="now-bar-panel" data-now-bar-toggle>Mais{include file='shared/_icon.tpl' name='chevron' size=14}</button>
        {/if}
    </div>
    {if $bar.alert}
    <div class="now-bar-alert-line">
        <a class="now-bar-alert is-{$bar.alert.level|escape}" href="{$bar.alert.url|escape}">{include file='shared/_icon.tpl' name='warning' size=16}<span class="now-bar-text">{$bar.alert.label|escape}</span>{if $bar.alert.until}<span class="sr-only">, {$bar.alert.until|escape}</span>{/if}</a>
    </div>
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
