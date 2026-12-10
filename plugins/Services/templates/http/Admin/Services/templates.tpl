{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/servicos">← Serviços</a></p>
    <h1 class="admin-page-title">Serviços prontos a usar</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Serviços já preparados, com a descrição, o prazo de resposta e as perguntas do formulário online. Ao acrescentar um, fica escondido no catálogo: reveja-o, mude o que quiser e torne-o visível no site.</p>
    {include file='shared/_flash.tpl'}
    {if $templates}
    <ul class="mt-24 flex flex-col gap-16 list-none">
        {foreach $templates as $key => $template}
        <li class="panel">
            <h2 class="text-l-bold">{$template.title|escape}</h2>
            <p class="mt-8 text-m-regular">{$template.summary|escape}</p>
            <p class="mt-8 text-s-regular text-neutral-800">{$template.note|escape} Resposta em {$template.response_days} dias úteis · {$template.fields|@count} perguntas no formulário.</p>
            <form method="post" action="/gestao/servicos/modelos" class="mt-16">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <input type="hidden" name="template" value="{$key|escape}">
                <button type="submit" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Acrescentar ao catálogo</button>
            </form>
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Já acrescentou todos os serviços prontos a usar. Estão na <a href="/gestao/servicos">lista de serviços</a>.</p>
    {/if}
</div>
{/block}
