{* A stroke icon, always decorative (the text beside it says what it is): $name
   (App\Core\Home\HomeTasks::ICONS, plus search, menu, close, warning), $size in
   px (default 24). It takes the colour of the text (currentColor). *}
{$iconSize = $size|default:24}
<svg viewBox="0 0 24 24" width="{$iconSize}" height="{$iconSize}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="icon">
{if $name === 'document'}<path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4"/><path d="M9 13h6M9 17h6"/>
{elseif $name === 'pin'}<path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"/><path d="M12 6v4"/><path d="M12 13h.01"/>
{elseif $name === 'grid'}<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
{elseif $name === 'phone'}<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>
{elseif $name === 'calendar'}<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>
{elseif $name === 'person'}<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>
{elseif $name === 'search'}<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>
{elseif $name === 'menu'}<path d="M4 7h16M4 12h16M4 17h16"/>
{elseif $name === 'close'}<path d="M6 6l12 12M18 6L6 18"/>
{elseif $name === 'warning'}<path d="M12 3L2 20h20z"/><path d="M12 10v4"/><path d="M12 17h.01"/>
{elseif $name === 'chevron'}<path d="M6 9l6 6 6-6"/>
{else}<path d="M5 12h14M13 6l6 6-6 6"/>
{/if}
</svg>
