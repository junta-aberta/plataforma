{* The processes of the acao social: open or closed, with a search. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Ação social</h1>
        <div class="flex flex-wrap gap-16">
            <a href="/gestao/acao-social/numeros" class="button button-secondary">Números do ano</a>
            {if $can_edit}<a href="/gestao/acao-social/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Novo processo</a>{/if}
        </div>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os agregados familiares que a junta acompanha, com os apoios dados e os contactos. Dados sensíveis: só os vê quem tem a permissão, e cada abertura de um processo fica registada na auditoria.</p>
    {include file='shared/_flash.tpl'}
    <nav aria-label="Estado" class="mt-24 flex flex-wrap gap-16 text-m-regular">
        {if $closed}<a href="/gestao/acao-social">Em acompanhamento</a><span aria-current="page" class="font-semibold">Encerrados</span>{else}<span aria-current="page" class="font-semibold">Em acompanhamento</span><a href="/gestao/acao-social?estado=encerrados">Encerrados</a>{/if}
    </nav>
    <form method="get" action="/gestao/acao-social" class="mt-16 flex flex-wrap items-end gap-16" role="search">
        {if $closed}<input type="hidden" name="estado" value="encerrados">{/if}
        <div class="field-group">
            <label for="acao-social-q" class="field-label">Procurar</label>
            <p class="field-description" id="acao-social-q-hint">Nome, morada, NIF ou número do processo.</p>
            <input type="search" id="acao-social-q" name="q" value="{$words|escape}" class="field" maxlength="100" aria-describedby="acao-social-q-hint">
        </div>
        <button type="submit" class="button button-secondary">Procurar</button>
    </form>
    {if $households}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <caption class="sr-only">Processos</caption>
            <thead><tr><th scope="col">N.º</th><th scope="col">Nome</th><th scope="col">Agregado</th><th scope="col">Aberto a</th><th scope="col">Revisão</th></tr></thead>
            <tbody>
                {foreach $households as $household}
                <tr>
                    <td><a href="/gestao/acao-social/{$household->id}" class="font-semibold">{$household->number}</a></td>
                    <td>{$household->holder_name|escape}</td>
                    <td>{$household->size()} {if $household->size() === 1}pessoa{else}pessoas{/if}</td>
                    <td>{Content->date value=$household->opened_on format='date'}</td>
                    <td>{if $household->review_on}{if $household->isReviewDue($today)}<strong class="text-danger-700">{Content->date value=$household->review_on format='date'}</strong>{else}{Content->date value=$household->review_on format='date'}{/if}{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 text-m-regular">Nenhum processo{if $words} encontrado{/if}.</p>
    {/if}
</div>
{/block}
