{* The register of the dog licences: the filters (to record in SIAC,
   expiring, expired, all), the search and the licences. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Licenças de canídeos</h1>
        <a href="/gestao/licencas-caes/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova licença</a>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">As licenças dos cães emitidas pela junta (Decreto-Lei n.º 82/2019, artigo 27.º). Um pedido do serviço «Licença de canídeo» concluído cria a licença com as respostas do pedido; depois, a junta averba-a no SIAC e marca aqui o dia. O titular recebe um lembrete por email {$expiring_days} dias antes de a licença caducar.</p>
    {include file='shared/_flash.tpl'}

    <nav aria-label="Vista" class="mt-24 flex flex-wrap gap-16 text-m-regular">
        {foreach $filters as $key => $label}
            {if $filter == $key}<span aria-current="page" class="font-semibold">{$label|escape} ({$counts[$key]})</span>{else}<a href="/gestao/licencas-caes{if $key != 'todas'}?estado={$key}{/if}">{$label|escape} ({$counts[$key]})</a>{/if}
        {/foreach}
    </nav>

    <form method="get" action="/gestao/licencas-caes" class="mt-16 flex flex-wrap items-end gap-16" role="search">
        {if $filter != 'todas'}<input type="hidden" name="estado" value="{$filter|escape}">{/if}
        <div class="field-group">
            <label for="dog-licences-q" class="field-label">Procurar</label>
            <input type="search" id="dog-licences-q" name="q" value="{$words|escape}" class="field" maxlength="100" aria-describedby="dog-licences-q-hint">
            <p id="dog-licences-q-hint" class="text-s-regular text-neutral-800">Titular, cão, transponder ou número (12/2026).</p>
        </div>
        <button type="submit" class="button button-secondary">Procurar</button>
    </form>

    {if $licences}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <caption class="sr-only">Licenças de canídeos: {$filters[$filter]|escape}</caption>
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Cão</th>
                    <th scope="col">Titular</th>
                    <th scope="col">Válida até</th>
                    <th scope="col">SIAC</th>
                </tr>
            </thead>
            <tbody>
                {foreach $licences as $licence}
                <tr>
                    <td><a href="/gestao/licencas-caes/{$licence->id}" class="font-semibold">{$licence->code()|escape}</a><br><span class="text-s-regular">{$licence->kindLabel()|escape}</span></td>
                    <td>{$licence->dog_name|escape}<br><span class="text-s-regular">{$licence->category|escape} · {$licence->transponder|escape}</span></td>
                    <td>{$licence->name|escape}</td>
                    <td>{if $licence->isExpired($today)}<strong class="text-danger-700">Caducou a {Content->date value=$licence->valid_until format='date'}</strong>{else}{Content->date value=$licence->valid_until format='date'}{/if}</td>
                    <td>
                        {if $licence->siac_recorded_on}Averbada a {Content->date value=$licence->siac_recorded_on format='date'}{else}
                        <form method="post" action="/gestao/licencas-caes/{$licence->id}/averbar">
                            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                            <button type="submit" class="button button-secondary">Averbada hoje<span class="sr-only"> (licença {$licence->code()|escape})</span></button>
                        </form>
                        {/if}
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular">{if $words}Nenhuma licença encontrada.{elseif $filter == 'por-averbar'}Nenhuma licença por averbar no SIAC.{elseif $filter == 'a-caducar'}Nenhuma licença caduca nos próximos {$expiring_days} dias.{elseif $filter == 'caducadas'}Nenhuma licença caducada por renovar.{else}Nenhuma licença registada.{/if}</p>
    {/if}
</div>
{/block}
