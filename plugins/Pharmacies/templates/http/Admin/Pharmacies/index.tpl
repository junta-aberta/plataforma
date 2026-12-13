{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Farmácias de serviço</h1>
        <div class="flex flex-wrap gap-16">
            <a href="{$content_url}/turnos/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo turno</a>
            <a href="{$content_url}/importar" class="button button-secondary">Importar a escala</a>
            <a href="{$content_url}/nova" class="button button-secondary">Nova farmácia</a>
        </div>
    </div>
    {include file='shared/_flash.tpl'}
    {if $ends_soon}<p class="mt-24 callout is-warning max-w-prose">{if $shifts}A escala termina dentro de poucos dias.{else}A escala terminou.{/if} <a href="{$content_url}/importar">Importe a escala seguinte</a> para o site continuar a mostrar a farmácia de serviço.</p>{/if}

    <section aria-labelledby="admin-shifts" class="mt-32">
        <h2 id="admin-shifts" class="text-xl-bold">Turnos de agora em diante</h2>
        {if $shifts}
        <div class="mt-16 admin-box admin-list">
            <table>
                <caption class="sr-only">Turnos de agora em diante</caption>
                <thead>
                    <tr>
                        <th scope="col">Turno</th>
                        <th scope="col">Farmácia</th>
                        <th scope="col">Nota</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $shifts as $row}
                    <tr>
                        <td>
                            <a href="{$content_url}/turnos/{$row.shift->id}/editar" class="admin-list-title">{$row.period|escape}</a>{if $row.current} <span class="status-badge is-success">De serviço agora</span>{/if}
                            <span class="admin-row-actions">
                                <a href="{$content_url}/turnos/{$row.shift->id}/editar">Editar<span class="sr-only"> o turno</span></a>
                                <span aria-hidden="true">·</span><a href="{$content_url}/turnos/{$row.shift->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> o turno</span></a>
                            </span>
                        </td>
                        <td data-label="Farmácia">{$names[$row.shift->pharmacy_id]|default:'—'|escape}</td>
                        <td data-label="Nota">{$row.shift->notes|escape|default:'—'}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Não há turnos de agora em diante. Importe a escala publicada ou acrescente os turnos um a um; sem turno, o site indica a escala publicada e o SNS 24 (a Linha 1400 está sempre na página).</p>
        {/if}
    </section>

    <section aria-labelledby="admin-pharmacies" class="mt-48">
        <h2 id="admin-pharmacies" class="text-xl-bold">Farmácias</h2>
        {if $rows}
        <div class="mt-16 admin-box admin-list">
            <table>
                <caption class="sr-only">Farmácias</caption>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Freguesia</th>
                        <th scope="col">Telefone</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $rows as $row}
                    <tr>
                        <td>
                            <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->name|escape}</a>
                            <span class="admin-row-actions">
                                <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->name|escape}»</span></a>
                                <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/horario">Horário<span class="sr-only"> de «{$row->name|escape}»</span></a>
                                <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->name|escape}»</span></a>
                            </span>
                        </td>
                        <td data-label="Freguesia">{if $row->freguesia}{$row->freguesia|escape}{else}Esta freguesia{/if}</td>
                        <td data-label="Telefone">{$row->phone|escape|default:'—'}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {include file='shared/_pagination.tpl'}
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Ainda não há farmácias. Acrescente as farmácias da escala do concelho, também as de outras freguesias.</p>
        {/if}
    </section>

    <section aria-labelledby="admin-source" class="mt-48 max-w-prose">
        <h2 id="admin-source" class="text-xl-bold">Configuração da página</h2>
        <p class="mt-8 text-m-regular">Origem da escala: {if $source.name}{$source.name|escape}{else}por indicar{/if}{if $source.url} · <a href="{$source.url|escape}">{$source.url|escape}</a>{/if}</p>
        <p class="mt-8 text-m-regular"><a href="{$content_url}/configuracao">Alterar a origem da escala, o ponto da junta e o aviso</a></p>
    </section>
</div>
{/block}
