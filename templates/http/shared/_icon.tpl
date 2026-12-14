{* A stroke icon, always decorative (the text beside it says what it is): $name
   (App\Core\Home\HomeTasks::ICONS, plus search, menu, close, warning and the
   icons of the management area: home, inbox, sliders, external, logout, plus,
   alert, clock, image, message, collapse, check; of the footer: mail, place,
   arrow-up; of the dashboard: power, news, notice; of the pagination: chevron-left, chevron-right; of the bar «agora»: weather, rain, pharmacy, bus, train; the sky
   of a day, one per Weather\Service\LocalWeather::SKIES value: sky-clear,
   sky-partly_cloudy, sky-cloudy, sky-showers, sky-rain, sky-fog, sky-snow,
   sky-thunder), $size in px (default 24). It takes the colour of the text (currentColor). *}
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
{elseif $name === 'chevron-left'}<path d="M15 6l-6 6 6 6"/>
{elseif $name === 'chevron-right'}<path d="M9 6l6 6-6 6"/>
{elseif $name === 'home'}<path d="M4 11l8-7 8 7v9H4z"/><path d="M10 20v-6h4v6"/>
{elseif $name === 'inbox'}<path d="M4 13l2-8h12l2 8v6H4z"/><path d="M4 13h5l1 2h4l1-2h5"/>
{elseif $name === 'sliders'}<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>
{elseif $name === 'external'}<path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>
{elseif $name === 'logout'}<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>
{elseif $name === 'plus'}<path d="M12 5v14M5 12h14"/>
{elseif $name === 'alert'}<circle cx="12" cy="12" r="9"/><path d="M12 7v6"/><path d="M12 16.5h.01"/>
{elseif $name === 'clock'}<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
{elseif $name === 'image'}<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/>
{elseif $name === 'message'}<path d="M4 5h16v11H9l-5 4z"/>
{elseif $name === 'collapse'}<path d="M15 6l-6 6 6 6"/>
{elseif $name === 'check'}<path d="M5 12l5 5 9-10"/>
{elseif $name === 'weather'}<circle cx="9" cy="9" r="3.5"/><path d="M9 2.5V4M2.5 9H4M4.4 4.4l1 1M13.6 4.4l-1 1"/><path d="M8.5 20h8.5a3.5 3.5 0 0 0 0-7 5 5 0 0 0-9.5 1.3A2.9 2.9 0 0 0 8.5 20z"/>
{elseif $name === 'rain'}<path d="M7.5 14h10a3.5 3.5 0 0 0 0-7 5 5 0 0 0-9.6 1.3A2.9 2.9 0 0 0 7.5 14z"/><path d="M8 17l-1 3M12 17l-1 3M16 17l-1 3"/>
{elseif $name === 'sky-clear'}<circle cx="12" cy="12" r="4.5"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/>
{elseif $name === 'sky-partly_cloudy'}<circle cx="9" cy="9" r="3.5"/><path d="M9 2.5V4M2.5 9H4M4.4 4.4l1 1M13.6 4.4l-1 1"/><path d="M8.5 20h8.5a3.5 3.5 0 0 0 0-7 5 5 0 0 0-9.5 1.3A2.9 2.9 0 0 0 8.5 20z"/>
{elseif $name === 'sky-cloudy'}<path d="M7 18h10a4 4 0 0 0 0-8 5.5 5.5 0 0 0-10.5 1.5A3.3 3.3 0 0 0 7 18z"/>
{elseif $name === 'sky-showers'}<circle cx="8" cy="7" r="3"/><path d="M8 2v1M3 7h1M4.5 3.5l.7.7"/><path d="M8 15h9a3.5 3.5 0 0 0 0-7 5 5 0 0 0-9.4 1.2A2.9 2.9 0 0 0 8 15z"/><path d="M10 18l-1 2.5M15 18l-1 2.5"/>
{elseif $name === 'sky-rain'}<path d="M7.5 14h10a3.5 3.5 0 0 0 0-7 5 5 0 0 0-9.6 1.3A2.9 2.9 0 0 0 7.5 14z"/><path d="M8 17l-1 3M12 17l-1 3M16 17l-1 3"/>
{elseif $name === 'sky-fog'}<path d="M7.5 11h10a3.5 3.5 0 0 0 0-7 5 5 0 0 0-9.6 1.3A2.9 2.9 0 0 0 7.5 11z"/><path d="M4 15h16M6 19h12"/>
{elseif $name === 'sky-snow'}<path d="M7.5 13h10a3.5 3.5 0 0 0 0-7 5 5 0 0 0-9.6 1.3A2.9 2.9 0 0 0 7.5 13z"/><path d="M8 17h.01M12 17h.01M16 17h.01M10 20.5h.01M14 20.5h.01"/>
{elseif $name === 'sky-thunder'}<path d="M7.5 13h10a3.5 3.5 0 0 0 0-7 5 5 0 0 0-9.6 1.3A2.9 2.9 0 0 0 7.5 13z"/><path d="M12.5 14l-2 4h3l-2 4"/>
{elseif $name === 'pharmacy'}<path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/>
{elseif $name === 'bus'}<rect x="4" y="3" width="16" height="14" rx="3"/><path d="M4 10h16M8 17v3M16 17v3M7.5 13.5h.01M16.5 13.5h.01"/>
{elseif $name === 'train'}<rect x="6" y="3" width="12" height="14" rx="3"/><path d="M6 10h12M9 17l-2 4M15 17l2 4M9.5 13.5h.01M14.5 13.5h.01"/>
{elseif $name === 'mail'}<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>
{elseif $name === 'place'}<path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"/><circle cx="12" cy="9" r="2.4"/>
{elseif $name === 'arrow-up'}<path d="M12 19V5M6 11l6-6 6 6"/>
{elseif $name === 'power'}<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>
{elseif $name === 'news'}<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/>
{elseif $name === 'notice'}<path d="M4 10v4h3l6 4V6L7 10z"/><path d="M17 9a4 4 0 0 1 0 6"/>
{else}<path d="M5 12h14M13 6l6 6-6 6"/>
{/if}
</svg>
