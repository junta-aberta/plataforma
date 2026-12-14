{* The card of an association (the public list): the logo whole, on a
   neutral area, never cut nor covered; the kind, the name (a link only when
   it has its own page), what it does, the contacts and the seat, with
   «Direções» when it has a point.

   Parameters:
     association  Associations\Model\Entity\Association
     eager        whether the logo loads at once (the first cards) *}
<li class="content-card is-framed" id="{$association->anchor()|escape}">
    {if $association->cover()}
    <div class="association-card-logo">{Images->img of=$association sizes='160px' class='association-card-logo-image' decorative=true eager=$eager|default:false}</div>
    {/if}
    <div class="content-card-body">
        <p class="kicker">{$association->kindLabel()|escape}</p>
        <h2 class="content-card-title">{if $association->hasPage()}<a href="{$association->url()|escape}">{$association->name|escape}</a>{else}{$association->name|escape}{/if}</h2>
        {if $association->summary}<p class="content-card-text">{$association->summary|escape}</p>{/if}
        {if $association->phone || $association->email || $association->website}
        <ul class="association-card-contacts">
            {if $association->phone}<li>{include file='shared/_icon.tpl' name='phone' size=18}<span><a href="tel:{$association->phoneLink()|escape}">{$association->phone|escape}</a> {Content->phoneNote number=$association->phone}</span></li>{/if}
            {if $association->email}<li>{include file='shared/_icon.tpl' name='mail' size=18}<a href="mailto:{$association->email|escape}">{$association->email|escape}</a></li>{/if}
            {if $association->website}<li>{include file='shared/_icon.tpl' name='external' size=18}<a href="{$association->website|escape}" target="_blank" rel="noopener noreferrer">{$association->websiteLabel()|escape}<span class="sr-only"> (abre noutro separador)</span></a></li>{/if}
        </ul>
        {/if}
        {if $association->address || $association->hasPoint()}
        <div class="association-card-seat">
            {if $association->address}<p><span class="font-bold">Sede:</span> {$association->address|escape}</p>{/if}
            {if $association->hasPoint()}
            <p class="association-card-directions">
                <a href="{$association->directionsUrl()|escape}" class="button button-secondary button-small" target="_blank" rel="noopener noreferrer">Direções<span class="sr-only"> para a sede de {$association->name|escape}, no Google Maps (abre noutro separador)</span></a>
                <a href="{$association->openStreetMapUrl()|escape}" target="_blank" rel="noopener noreferrer">Ver no OpenStreetMap<span class="sr-only"> (abre noutro separador)</span></a>
            </p>
            {/if}
        </div>
        {/if}
        {if $association->hasPage()}<p><a class="link-standalone" href="{$association->url()|escape}">Mais sobre {$association->name|escape}</a></p>{/if}
    </div>
</li>
