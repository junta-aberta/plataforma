{* The Espaço Cidadão of the junta (/espaco-cidadao): the logo of the network
   (a file of the installation, when set) and what it is; where and when (its own hours or those
   of the junta) with its contacts and the note for who comes; the services of
   the State it offers, by entity, each with its official page, and a search
   (a normal GET form, ?q=); the other services; the counters next to it; and
   where the list of services comes from. From xl, two columns: the title and
   the services on the left, where and when on the right, level with the
   title (on a phone, after the title). *}
{block name='content'}
<div class="content page">
    {include file='shared/_breadcrumb.tpl' current='Espaço Cidadão'}
    <div class="citizen-space-layout">
    <div class="citizen-space-head">
        {if $logo}
        <img src="{$logo.url|escape}" width="{$logo.width}" height="{$logo.height}" alt="" class="citizen-space-logo">
        {/if}
        <div class="max-w-prose">
            <h1 class="text-2xl-bold text-neutral-900">Espaço Cidadão</h1>
            <p class="mt-8 text-m-regular text-neutral-800">Na junta, a equipa do Espaço Cidadão ajuda-o a tratar de serviços do Estado: o Cartão de Cidadão, a Segurança Social, as Finanças, a Saúde e outros. Não precisa de saber usar a internet.</p>
        </div>
    </div>

    <div class="citizen-space-aside">
    <section aria-labelledby="citizen-space-where" class="panel flex flex-col gap-12">
        <h2 id="citizen-space-where" class="text-l-bold">Onde e quando</h2>
        {if $space->place || $space->address}
        <p class="text-m-regular">{if $space->place}{$space->place|escape}{/if}{if $space->place && $space->address}<br>{/if}{if $space->address}{$space->address|escape}{/if}</p>
        {/if}
        {if $hours.set || $hours.note}
        <div class="flex flex-col gap-8 text-m-regular">
            {include file='shared/_opening_hours.tpl' hours=$hours list_class='grid grid-cols-[auto_1fr] gap-x-16 gap-y-8 [&_dt]:font-semibold'}
        </div>
        {if !$own_hours}<p class="text-s-regular text-neutral-800">É o horário da junta.</p>{/if}
        {/if}
        {if $space->phone || $space->email}
        <ul class="flex flex-col gap-8 list-none text-m-regular">
            {if $space->phone}<li><a href="tel:{$space->phoneLink()|escape}">{$space->phone|escape}</a> <span class="text-s-regular text-neutral-800">{Content->phoneNote number=$space->phone}</span></li>{/if}
            {if $space->email}<li><a href="mailto:{$space->email|escape}">{$space->email|escape}</a></li>{/if}
        </ul>
        {else}
        <p class="text-m-regular">Os contactos são os da junta, no fundo da página.</p>
        {/if}
        {if $booking}<p><a href="{$booking.url|escape}" class="button button-secondary">{$booking.label|escape}</a></p>{/if}
    </section>

    {if $space->notes}
    <div class="callout is-info">{Content->paragraphs text=$space->notes}</div>
    {/if}
    </div>

    <div class="citizen-space-main">
    <section aria-labelledby="citizen-space-services">
        <h2 id="citizen-space-services" class="text-xl-bold">Serviços</h2>
        {if $service_count > 0}
        <p class="mt-8 max-w-prose text-m-regular text-neutral-800">{if $service_count == 1}1 serviço{else}{$service_count} serviços{/if}, por entidade. Cada um tem a ligação para a página oficial, se preferir tratar sozinho pela internet.</p>
        <form method="get" action="/espaco-cidadao#citizen-space-services" class="mt-24 flex flex-wrap items-end gap-16" role="search">
            <div class="field-group">
                <label for="citizen-space-q" class="field-label">Procurar um serviço</label>
                <input type="search" id="citizen-space-q" name="q" value="{$search|escape}" class="field" autocomplete="off">
            </div>
            <button type="submit" class="button">Procurar</button>
            {if $search !== ''}<a href="/espaco-cidadao#citizen-space-services" class="link-standalone">Ver todos</a>{/if}
        </form>
        {if $search !== ''}
        <p role="status" class="mt-16 text-s-regular text-neutral-800">{if $groups}Serviços com «{$search|escape}»:{else}Nenhum serviço com «{$search|escape}». Pergunte na junta: a lista pode não ter todos.{/if}</p>
        {/if}
        {if $groups}
        <div class="mt-32 accordion-group" data-accordion-group data-accordion-open-all="Abrir todas as áreas" data-accordion-close-all="Fechar todas as áreas"{if $search !== ''} data-accordion-open{/if}>
        {foreach $groups as $entity_key => $group}
        <section aria-labelledby="entidade-{$entity_key|escape}" class="accordion">
            <h3 id="entidade-{$entity_key|escape}" class="accordion-heading">{$group.label|escape}</h3>
            <div id="entidade-{$entity_key|escape}-servicos" class="accordion-panel">
            <ul class="divided-list citizen-space-services">
                {foreach $group.services as $key => $service}
                <li id="servico-{$key|escape}">
                    <span>{$service.name|escape}</span>
                    {if $service.url}<a href="{$service.url|escape}" class="citizen-space-online" target="_blank" rel="noopener noreferrer">Pela internet<span class="sr-only">: {$service.name|escape}</span>{include file='shared/_icon.tpl' name='external' size=16}<span class="sr-only"> (abre noutro separador)</span></a>{/if}
                </li>
                {/foreach}
            </ul>
            </div>
        </section>
        {/foreach}
        </div>
        {/if}
        {else}
        <p class="mt-8 text-m-regular">Pergunte na junta que serviços pode tratar no Espaço Cidadão.</p>
        {/if}
    </section>

    {if $other_services}
    <section aria-labelledby="outros-servicos" class="mt-48 max-w-prose">
        <h2 id="outros-servicos" class="text-xl-bold">Outros serviços</h2>
        <ul class="mt-8 divided-list">
            {foreach $other_services as $other}
            <li>{$other|escape}</li>
            {/foreach}
        </ul>
    </section>
    {/if}

    {if $counters}
    <section aria-labelledby="citizen-space-counters" class="mt-48">
        <h2 id="citizen-space-counters" class="text-xl-bold">Também na junta</h2>
        <ul class="mt-24 card-grid is-wide">
            {foreach $counters as $counter}
            <li class="panel flex flex-col gap-8">
                <h3 class="text-l-bold">{$counter.label|escape}</h3>
                <p class="text-m-regular">{$counter.description|escape}</p>
                {if $counter.url}<p><a href="{$counter.url|escape}" class="link-standalone" target="_blank" rel="noopener noreferrer">Saber mais<span class="sr-only"> sobre {$counter.label|escape} (abre noutro separador)</span></a></p>{/if}
            </li>
            {/foreach}
        </ul>
    </section>
    {/if}

    {if $source.url}
    <p class="mt-48 max-w-prose text-s-regular text-neutral-800">Os nomes e as ligações dos serviços vêm do <a href="{$source.url|escape}">{$source.label|escape}</a>, verificados a {$source.checked_on|escape}. Cada Espaço Cidadão faz uma parte dos serviços da rede, e a junta marcou os que faz aqui. Em caso de dúvida, pergunte na junta.</p>
    {/if}
    </div>
    </div>
</div>
{/block}
