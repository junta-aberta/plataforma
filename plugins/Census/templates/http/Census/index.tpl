{* The freguesia in numbers: the population of the last census and its
   change, then tables by sex and by age (the bars repeat the shares, which
   are written; aria-hidden), the households and the dwellings, and the
   source with the licence. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">A freguesia em números</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Quantos somos, que idades temos e onde vivemos, segundo os Censos do INE.</p>
    </div>
    {if $headline}
    <div class="census-headline mt-32">
        <p class="census-headline-label">População residente em {$headline.year}</p>
        <p class="census-headline-number">{$headline.population}</p>
        {if $headline.change}
        <p class="census-headline-change">{if $headline.change.direction === 'up'}Mais {$headline.change.people} pessoas ({$headline.change.percent}%) do que em {$headline.change.year}.{elseif $headline.change.direction === 'down'}Menos {$headline.change.people} pessoas ({$headline.change.percent}%) do que em {$headline.change.year}.{else}O mesmo número de pessoas de {$headline.change.year}.{/if}</p>
        {/if}
    </div>

    {foreach ['sex' => 'Por sexo', 'age' => 'Por idade'] as $key => $title}
    {if $tables[$key]}
    <section aria-labelledby="censos-{$key}" class="mt-40 census-section">
        <h2 id="censos-{$key}" class="text-xl-bold text-neutral-900">{$title}</h2>
        <div class="mt-16 overflow-x-auto">
            <table class="data-table census-table">
                <caption class="sr-only">População residente {$title|lower}{foreach $tables[$key].years as $year}{if $year@first}, em {else} e em {/if}{$year}{/foreach}</caption>
                <thead>
                    <tr>
                        <th scope="col">{if $key === 'sex'}Sexo{else}Idade{/if}</th>
                        {foreach $tables[$key].years as $year}<th scope="col" class="numeric">{$year}</th><th scope="col"><span class="sr-only">Parte da população em {$year}</span><span aria-hidden="true">% em {$year}</span></th>{/foreach}
                    </tr>
                </thead>
                <tbody>
                    {foreach $tables[$key].rows as $row}
                    <tr>
                        <th scope="row">{$row.label|escape}</th>
                        {foreach $row.cells as $cell}
                        <td class="numeric">{$cell.number}</td>
                        <td class="census-bar-cell"><span class="census-bar{if $cell@first} census-bar-latest{/if}" style="width: {$cell.width}%" aria-hidden="true"></span><span class="census-share">{$cell.share}%</span></td>
                        {/foreach}
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </section>
    {/if}
    {/foreach}

    {if $homes}
    <section aria-labelledby="censos-casas" class="mt-40 census-section">
        <h2 id="censos-casas" class="text-xl-bold text-neutral-900">Famílias e alojamentos</h2>
        <div class="mt-16 overflow-x-auto">
            <table class="data-table census-table">
                <caption class="sr-only">Famílias, pessoas por família e alojamentos familiares</caption>
                <thead>
                    <tr>
                        <th scope="col">Censos</th>
                        <th scope="col" class="numeric">Famílias</th>
                        <th scope="col" class="numeric">Pessoas por família</th>
                        <th scope="col" class="numeric">Alojamentos familiares</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $homes as $row}
                    <tr>
                        <th scope="row">{$row.year}</th>
                        <td class="numeric">{$row.households|default:'—'}</td>
                        <td class="numeric">{$row.size|default:'—'}</td>
                        <td class="numeric">{$row.dwellings|default:'—'}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </section>
    {/if}

    <p class="mt-40 max-w-prose text-s-regular text-neutral-700">Fonte: Instituto Nacional de Estatística, Recenseamento da População e Habitação (Censos {foreach $years as $year}{if !$year@first} e {/if}{$year}{/foreach}), com os dados da freguesia. Reutilizados nos termos da licença <a href="https://creativecommons.org/licenses/by/4.0/deed.pt">CC BY 4.0</a>; as percentagens e as pessoas por família foram calculadas pela junta. Mais dados em <a href="https://www.ine.pt">ine.pt</a>.</p>
    {else}
    <p class="mt-32 max-w-prose text-m-regular text-neutral-800">Os números dos Censos ainda não foram publicados aqui.</p>
    {/if}
</div>
{/block}
