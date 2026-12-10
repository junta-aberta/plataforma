{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Farmácia de serviço</h1>
        <p class="mt-8 text-m-regular text-neutral-800">A farmácia de serviço hoje e nos próximos dias. A escala pode mudar: confirme sempre por telefone antes de se deslocar.</p>
    </div>

    <section aria-labelledby="pharmacies-today" class="mt-32 max-w-prose">
        <h2 id="pharmacies-today" class="text-xl-bold">Hoje</h2>
        {if $today}
        <ul class="mt-16 flex flex-col gap-16 list-none">
            {foreach $today as $item}
            <li class="panel text-m-regular">
                <p class="text-l-bold">{$item.pharmacy->name|escape}</p>
                {if $item.pharmacy->address}<p class="mt-8">{$item.pharmacy->address|escape}</p>{/if}
                {if $item.pharmacy->phone}<p class="mt-8"><a href="tel:{$item.pharmacy->phoneLink()|escape}">{$item.pharmacy->phone|escape}</a> {Content->phoneNote number=$item.pharmacy->phone}</p>{/if}
                {if $item.shift->notes}<p class="mt-8 text-neutral-800">{$item.shift->notes|escape}</p>{/if}
            </li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">A junta ainda não tem a farmácia de serviço de hoje.{if $source.url} Consulte a <a href="{$source.url|escape}">escala publicada</a>.{/if} Em caso de dúvida sobre a sua saúde, ligue para o SNS 24: <a href="tel:808242424">808 24 24 24</a>.</p>
        {/if}
        {if $help_line.number}
        <p class="mt-16 text-m-regular text-neutral-800">A Linha {$help_line.number|escape} indica, 24 horas por dia, a farmácia de serviço mais próxima: <a href="tel:{$help_line.number|escape}">{$help_line.number|escape}</a> ({$help_line.cost|escape}).</p>
        {/if}
    </section>

    {if $upcoming}
    <section aria-labelledby="pharmacies-upcoming" class="mt-48 max-w-prose">
        <h2 id="pharmacies-upcoming" class="text-xl-bold">Próximos dias</h2>
        <ul class="mt-16 flex flex-col gap-8 list-none text-m-regular">
            {foreach $upcoming as $item}
            <li><span class="font-semibold">{if $item.shift->starts_on == $item.shift->ends_on}{Content->date value=$item.shift->starts_on format='weekday'}{else}{Content->date value=$item.shift->starts_on format='weekday'} a {Content->date value=$item.shift->ends_on format='weekday'}{/if}</span>: {$item.pharmacy->name|escape}</li>
            {/foreach}
        </ul>
    </section>
    {/if}

    {if $pharmacies}
    <section aria-labelledby="pharmacies-all" class="mt-48 max-w-prose">
        <h2 id="pharmacies-all" class="text-xl-bold">Farmácias</h2>
        <ul class="mt-16 flex flex-col gap-16 list-none text-m-regular">
            {foreach $pharmacies as $pharmacy}
            <li>
                <p class="font-semibold">{$pharmacy->name|escape}</p>
                {if $pharmacy->address}<p>{$pharmacy->address|escape}</p>{/if}
                {if $pharmacy->phone}<p><a href="tel:{$pharmacy->phoneLink()|escape}">{$pharmacy->phone|escape}</a> {Content->phoneNote number=$pharmacy->phone}</p>{/if}
                {if $pharmacy->opening_hours}<p class="text-neutral-800">{$pharmacy->opening_hours|escape}</p>{/if}
            </li>
            {/foreach}
        </ul>
    </section>
    {/if}

    {if $source.name || $source.url}
    <p class="mt-48 max-w-prose text-s-regular text-neutral-800">Origem: {if $source.name}{$source.name|escape}{else}escala publicada{/if}{if $source.url} (<a href="{$source.url|escape}">consultar</a>){/if}.</p>
    {/if}
</div>
{/block}
