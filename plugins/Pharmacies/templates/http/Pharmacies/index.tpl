{* Farmácia de serviço (/farmacias, Pharmacies\Service\DutyPharmacies): the
   pharmacy on duty now (the shift whose window contains this moment, so at
   3h00 on Monday it is still Sunday's), with a box when it is in another
   freguesia (the schedule is the concelho's); calling first at night and the
   Linha 1400; the next shifts with the holidays they include; the
   pharmacies of the freguesia with their state; when the schedule was
   updated. *}
{block name='content'}
<div class="content page pharmacy-page">
    {include file='shared/_breadcrumb.tpl' current='Farmácia de serviço'}
    <h1 class="text-2xl-bold text-neutral-900">Farmácia de serviço</h1>

    {if $on_duty}
    {if $outside}
    <p class="callout pharmacy-outside">{include file='shared/_icon.tpl' name='pharmacy' size=22}<span>Agora nenhuma farmácia de {$freguesia_name|escape} está de serviço. A escala é do concelho: a farmácia de serviço mais perto fica em {$on_duty.pharmacy->freguesia|escape}.</span></p>
    {/if}

    <section aria-labelledby="pharmacy-on-duty" class="pharmacy-duty{if $on_duty.map} has-map{/if}">
        <div class="pharmacy-duty-text">
            {if $on_duty.state}
            <p class="state-pill is-{$on_duty.state.state|escape}"><span class="state-pill-dot" aria-hidden="true"></span><span><strong>{$on_duty.state.word|escape}</strong> · {$on_duty.state.detail|escape}</span></p>
            {/if}
            <h2 id="pharmacy-on-duty" class="pharmacy-duty-name">{$on_duty.pharmacy->name|escape}</h2>
            <p class="pharmacy-duty-address">{if $on_duty.pharmacy->address}{$on_duty.pharmacy->address|escape}{if !$on_duty.pharmacy->inFreguesia()}, {$on_duty.pharmacy->freguesia|escape}{/if}<br>{/if}<span class="pharmacy-duty-where">{$on_duty.where|escape}</span></p>
            <p>{$on_duty.sentence|escape}</p>
            <div class="pharmacy-duty-actions">
                {if $on_duty.pharmacy->phone}<a href="tel:{$on_duty.pharmacy->phoneLink()|escape}" class="button">{include file='shared/_icon.tpl' name='phone' size=20}Ligar {$on_duty.pharmacy->phone|escape}</a>{/if}
                {if $on_duty.pharmacy->directionsUrl()}<a href="{$on_duty.pharmacy->directionsUrl()|escape}" class="button button-secondary" target="_blank" rel="noopener noreferrer">{include file='shared/_icon.tpl' name='place' size=20}Como chegar<span class="sr-only"> (abre noutro separador)</span></a>{/if}
            </div>
            {if $on_duty.pharmacy->phone}<p class="text-s-regular text-neutral-800">{Content->phoneNote number=$on_duty.pharmacy->phone}</p>{/if}
        </div>
        {if $on_duty.map}
        <figure class="pharmacy-duty-map" aria-label="Mapa com a localização: {$on_duty.pharmacy->address|default:$on_duty.pharmacy->name|escape}">
            {include file='shared/_street_map.tpl' readonly=true}
            <a href="{$on_duty.pharmacy->mapUrl()|escape}" class="pharmacy-duty-map-link" target="_blank" rel="noopener noreferrer">Abrir no mapa<span class="sr-only"> (abre noutro separador)</span></a>
        </figure>
        {/if}
    </section>
    {else}
    <p class="callout is-warning">A junta ainda não tem a farmácia de serviço agora.{if $source.url} Consulte a <a href="{$source.url|escape}">escala publicada</a>.{/if} Em caso de dúvida sobre a sua saúde, ligue para o SNS 24: <a href="tel:808242424">808 24 24 24</a>.</p>
    {/if}

    <div class="pharmacy-advice">
        {if $night_advice}<p class="text-m-bold">{$night_advice|escape}</p>{/if}
        {if $help_line.number}<p>A Linha {$help_line.number|escape} indica, 24 horas por dia, a farmácia de serviço mais próxima: <a href="tel:{$help_line.number|escape}">ligar {$help_line.number|escape}</a>. <span class="text-neutral-800">{$help_line.cost|escape}</span></p>{/if}
    </div>

    {if $ahead}
    <section aria-labelledby="pharmacy-weeks" class="pharmacy-section">
        <h2 id="pharmacy-weeks" class="text-xl-bold">{if $weekly}Próximas semanas{else}Próximos turnos{/if}</h2>
        <table class="data-table pharmacy-weeks">
            <caption class="sr-only">{if $weekly}Farmácia de serviço em cada semana{else}Farmácia de serviço em cada turno{/if}, a começar pelo turno de agora</caption>
            <thead>
                <tr>
                    <th scope="col">{if $weekly}Semana{else}Turno{/if}</th>
                    <th scope="col">Farmácia de serviço</th>
                    <th scope="col">Atenção</th>
                </tr>
            </thead>
            <tbody>
                {foreach $ahead as $row}
                <tr{if $row.current} class="is-current"{/if}>
                    <th scope="row">{if $row.current}<strong>{if $weekly}Esta semana{else}Agora{/if}</strong><br><span class="text-neutral-800">{$row.days|escape}</span>{else}<strong>{$row.days|escape}</strong>{/if}</th>
                    <td><span class="font-semibold">{$row.pharmacy->name|escape}</span>{if $row.pharmacy->phone} · <a href="tel:{$row.pharmacy->phoneLink()|escape}">{$row.pharmacy->phone|escape}</a>{/if}<br><span class="text-neutral-800">{$row.where|escape}</span></td>
                    <td class="pharmacy-weeks-note">{if $row.note}{$row.note|escape}{else}<span class="sr-only">Nada a assinalar</span>{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </section>
    {/if}

    {if $pharmacies}
    <section aria-labelledby="pharmacy-list" class="pharmacy-section">
        <h2 id="pharmacy-list" class="text-xl-bold">Farmácias de {$freguesia_name|escape}</h2>
        <ul class="card-grid is-wide pharmacy-cards">
            {foreach $pharmacies as $item}
            <li class="content-card is-framed">
                <div class="content-card-body">
                    <h3 class="content-card-title">{$item.pharmacy->name|escape}</h3>
                    {if $item.state}<p class="state-pill is-{$item.state.state|escape}"><span class="state-pill-dot" aria-hidden="true"></span><span><strong>{$item.state.word|escape}</strong>{if $item.state.detail} · {$item.state.detail|escape}{/if}</span></p>{/if}
                    {if $item.pharmacy->address}<p>{$item.pharmacy->address|escape}{if $item.pharmacy->directionsUrl()} · <a href="{$item.pharmacy->directionsUrl()|escape}" target="_blank" rel="noopener noreferrer">como chegar<span class="sr-only"> a {$item.pharmacy->name|escape} (abre noutro separador)</span></a>{/if}</p>{/if}
                    {if $item.pharmacy->phone}<p><a href="tel:{$item.pharmacy->phoneLink()|escape}" class="text-m-bold">{$item.pharmacy->phone|escape}</a> {Content->phoneNote number=$item.pharmacy->phone}</p>{/if}
                    {if $item.hours}
                    <dl class="pharmacy-hours">
                        {foreach $item.hours as $line}
                        <dt>{$line.days|escape}</dt><dd>{$line.hours|escape}</dd>
                        {/foreach}
                    </dl>
                    {/if}
                    {if $item.pharmacy->opening_hours_note}<p class="text-s-regular text-neutral-800">{$item.pharmacy->opening_hours_note|escape}</p>{/if}
                </div>
            </li>
            {/foreach}
        </ul>
    </section>
    {/if}

    <p class="pharmacy-foot text-s-regular text-neutral-800">{if $source.name}{$source.name|escape}{else}Escala de turnos das farmácias do concelho{/if}{if $updated_on}, atualizada a {$updated_on|escape}{/if}.{if $source.url} <a href="{$source.url|escape}">Consultar a escala publicada</a>.{/if}{if $features.requests} Se encontrar um erro, <a href="/contacto">avise a junta</a>.{/if}</p>
</div>
{/block}
