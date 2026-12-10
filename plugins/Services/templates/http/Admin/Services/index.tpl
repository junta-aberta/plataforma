{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Serviços</h1>
        <div class="flex flex-wrap gap-16">
            <a href="/gestao/pedidos?tipo=servicos" class="button button-secondary">Pedidos</a>
            <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo serviço</a>
        </div>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O catálogo do site. Cada serviço diz como se pede, que documentos são precisos e, se se pedir online, o que o formulário pergunta.</p>
    {include file='shared/_flash.tpl'}
    {if $available_templates}
    <div class="mt-16 panel max-w-prose">
        <p class="text-m-semibold">Serviços prontos a usar</p>
        <p class="mt-8 text-m-regular">{foreach $available_templates as $template}{$template.title|escape}{if !$template@last}, {/if}{/foreach}: já com a descrição e o formulário online, para acrescentar ao catálogo e rever.</p>
        <p class="mt-16"><a href="/gestao/servicos/modelos" class="button button-secondary">Ver os serviços prontos a usar</a></p>
    </div>
    {/if}
    {if $is_admin}
    <p class="mt-16 text-m-regular"><a href="/gestao/servicos/assinatura">Assinatura dos documentos</a>{if !$has_signatory} <span class="text-neutral-800">(ainda não definida: os serviços que emitem documento não o podem emitir)</span>{/if}</p>
    {elseif !$has_signatory}
    <p class="mt-16 text-m-regular text-neutral-800">Ainda não está definido quem assina os documentos: peça-o ao administrador da junta.</p>
    {/if}
    {if $rows}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Serviço</th>
                    <th scope="col">Como se pede</th>
                    <th scope="col">Site</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="{$content_url}/{$row->id}" class="text-m-semibold">{$row->title|escape}</a></td>
                    <td>{$row->requestModeLabel()|escape}</td>
                    <td>{if $row->published}Visível{else}Escondido{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há serviços.</p>
    {/if}
</div>
{/block}
