{* A table of departures of one stop ($departures, $mode, $caption). Buses:
   Linha | Destino | Parte, with «dentro de N min» when near; trains: Hora |
   Comboio | Destino. Each row carries its moment (data-departure), for
   junta-aberta.js to update the times and hide what already left. *}
<table class="data-table transit-table">
    <caption class="sr-only">{$caption|escape}</caption>
    <thead>
        {if $mode === 'rail'}
        <tr><th scope="col">Hora</th><th scope="col">Comboio</th><th scope="col">Destino</th></tr>
        {else}
        <tr><th scope="col">Linha</th><th scope="col">Destino</th><th scope="col">Parte <span class="text-s-regular">(previsto)</span></th></tr>
        {/if}
    </thead>
    <tbody>
        {foreach $departures as $departure}
        <tr data-departure="{$departure.iso|escape}">
            {if $mode === 'rail'}
            <td><time datetime="{$departure.iso|escape}" class="font-semibold">{$departure.time|escape}</time></td>
            <td>{$departure.train|escape}</td>
            <td>{$departure.headsign|default:'—'|escape}</td>
            {else}
            <td class="font-semibold">{$departure.route|escape}</td>
            <td>{if $departure.circular}{if $departure.headsign}{$departure.headsign|escape}{else}circular{/if}{else}{$departure.headsign|default:'—'|escape}{/if}</td>
            <td><time datetime="{$departure.iso|escape}" data-relative="{$departure.relative_minutes}" data-time="{$departure.time|escape}" class="font-semibold">{if $departure.relative}{$departure.relative|escape}{else}{$departure.time|escape}{/if}</time></td>
            {/if}
        </tr>
        {/foreach}
    </tbody>
</table>
