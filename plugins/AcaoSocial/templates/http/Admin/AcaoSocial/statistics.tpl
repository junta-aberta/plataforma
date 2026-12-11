{* The figures of a year of the acao social: counts and sums only. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/acao-social">← Ação social</a></p>
    <h1 class="admin-page-title">Ação social em {$year}</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Para o relatório de atividades: só contagens e valores, sem nomes.</p>
    <nav aria-label="Ano" class="mt-16 flex flex-wrap gap-16 text-m-regular">
        {foreach $years as $option}
        {if $option === $year}<span aria-current="page" class="font-semibold">{$option}</span>{else}<a href="/gestao/acao-social/numeros?ano={$option}">{$option}</a>{/if}
        {/foreach}
    </nav>
    <dl class="mt-24 grid gap-16 xl:grid-cols-3 text-m-regular">
        <div class="panel"><dt class="text-s-regular text-neutral-800">Processos abertos no ano</dt><dd class="text-xl-bold">{$figures.opened}</dd></div>
        <div class="panel"><dt class="text-s-regular text-neutral-800">Processos encerrados no ano</dt><dd class="text-xl-bold">{$figures.closed}</dd></div>
        <div class="panel"><dt class="text-s-regular text-neutral-800">Em acompanhamento no fim do ano</dt><dd class="text-xl-bold">{$figures.open}</dd></div>
    </dl>
    <div class="mt-24 overflow-x-auto">
        <table class="admin-table">
            <caption class="text-l-bold text-left">Apoios dados em {$year}</caption>
            <thead><tr><th scope="col">Apoio</th><th scope="col">Apoios</th><th scope="col">Agregados</th><th scope="col">Valor</th></tr></thead>
            <tbody>
                {foreach $figures.kinds as $row}
                <tr><th scope="row">{$row.label|escape}</th><td>{$row.count}</td><td>{$row.households}</td><td>{$row.amount|number_format:2:',':' '} €</td></tr>
                {/foreach}
            </tbody>
            <tfoot>
                <tr><th scope="row">Total</th><td>{$figures.total.count}</td><td>{$figures.total.households}</td><td>{$figures.total.amount|number_format:2:',':' '} €</td></tr>
            </tfoot>
        </table>
    </div>
</div>
{/block}
