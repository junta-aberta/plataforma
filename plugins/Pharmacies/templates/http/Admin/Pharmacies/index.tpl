{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Farmácias de serviço</h1>
        <div class="flex flex-wrap gap-16">
            <a href="{$content_url}/turnos/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo turno</a>
            <a href="{$content_url}/nova" class="button button-secondary">Nova farmácia</a>
        </div>
    </div>
    {include file='shared/_flash.tpl'}

    <section aria-labelledby="admin-shifts" class="mt-32">
        <h2 id="admin-shifts" class="text-xl-bold">Turnos a partir de hoje</h2>
        {if $shifts}
        <div class="mt-16 admin-box admin-list">
            <table>
                <caption class="sr-only">Turnos a partir de hoje</caption>
                <thead>
                    <tr>
                        <th scope="col">Dias</th>
                        <th scope="col">Farmácia</th>
                        <th scope="col">Nota</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $shifts as $shift}
                    <tr>
                        <td>
                            <a href="{$content_url}/turnos/{$shift->id}/editar" class="admin-list-title">{if $shift->starts_on == $shift->ends_on}{Content->date value=$shift->starts_on format='weekday'}{else}{Content->date value=$shift->starts_on format='weekday'} a {Content->date value=$shift->ends_on format='weekday'}{/if}</a>
                            <span class="admin-row-actions">
                                <a href="{$content_url}/turnos/{$shift->id}/editar">Editar<span class="sr-only"> o turno</span></a>
                                <span aria-hidden="true">·</span><a href="{$content_url}/turnos/{$shift->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> o turno</span></a>
                            </span>
                        </td>
                        <td data-label="Farmácia">{$names[$shift->pharmacy_id]|default:'—'|escape}</td>
                        <td data-label="Nota">{$shift->notes|escape|default:'—'}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Não há turnos a partir de hoje. Acrescente-os a partir da escala publicada; sem turno, o site indica a escala publicada e o SNS 24 (a Linha 1400 está sempre na página).</p>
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
                                <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->name|escape}»</span></a>
                            </span>
                        </td>
                        <td data-label="Telefone">{$row->phone|escape|default:'—'}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {include file='shared/_pagination.tpl'}
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Ainda não há farmácias.</p>
        {/if}
    </section>

    <section aria-labelledby="admin-source" class="mt-48 max-w-prose">
        <h2 id="admin-source" class="text-xl-bold">Origem da escala</h2>
        <p class="mt-8 text-m-regular">{if $source.name}{$source.name|escape}{else}Por indicar.{/if}{if $source.url} · <a href="{$source.url|escape}">{$source.url|escape}</a>{/if}</p>
        <p class="mt-8 text-m-regular"><a href="{$content_url}/origem">Alterar a origem da escala</a></p>
    </section>
</div>
{/block}
