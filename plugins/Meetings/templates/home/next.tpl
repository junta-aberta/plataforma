{* The next public meeting or session, beside «O que vem aí» on the home page
   ($section.meeting; $section.agenda, the first items of its agenda, and
   $section.more, how many others): when and where, what is discussed and that
   anyone can attend. *}
{$meeting = $section.meeting}
<article aria-labelledby="home-meeting" class="home-meeting">
    <p class="home-kicker">Próxima reunião pública</p>
    <h3 id="home-meeting" class="home-meeting-title"><a href="/reunioes/{$meeting->id}">{$meeting->title()|escape}</a></h3>
    <p class="home-meeting-when"><time datetime="{Content->isoDate value=$meeting->starts_at}">{Content->date value=$meeting->starts_at format='weekday'}, às {Content->date value=$meeting->starts_at format='hour'}</time></p>
    {if $meeting->place}<p class="home-item-meta">{$meeting->place|escape}</p>{/if}
    {if $section.agenda}
    <p>Na ordem do dia: {foreach $section.agenda as $item}{$item|escape}{if !$item@last}; {/if}{/foreach}{if $section.more}; e {if $section.more === 1}mais um ponto{else}mais {$section.more} pontos{/if}{/if}.</p>
    {/if}
    <p class="home-meeting-note">Aberta ao público: pode assistir.</p>
    <a href="/reunioes">Todas as reuniões e sessões</a>
</article>
