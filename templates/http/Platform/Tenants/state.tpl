{* Confirmation of the activation or deactivation of a freguesia: what happens,
   then a plain POST with the CSRF token. *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/plataforma/freguesias/{$tenant->id}">← {$tenant->name|escape}</a></p>
    {if $tenant->active}
    <h1 class="mt-16 text-2xl-bold">Desativar a {$tenant->name|escape}?</h1>
    <div class="mt-24 max-w-prose notice-box">
        <ul class="flex flex-col gap-8 list-disc pl-24 text-m-regular">
            <li>O site em {$tenant->domain|escape} deixa de responder, para toda a gente.</li>
            <li>Ninguém da junta consegue entrar na gestão, e as sessões abertas terminam.</li>
            <li>Os conteúdos, as contas e os pedidos ficam guardados: tudo volta se a ativar de novo.</li>
        </ul>
    </div>
    {else}
    <h1 class="mt-16 text-2xl-bold">Ativar a {$tenant->name|escape}?</h1>
    <p class="mt-24 max-w-prose text-m-regular">O site volta a responder em {$tenant->domain|escape}, com os conteúdos e as contas que tinha, e a junta volta a poder entrar na gestão.</p>
    {/if}
    <form method="post" action="/plataforma/freguesias/{$tenant->id}/estado" class="mt-32 flex flex-wrap gap-16">
        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
        {if $tenant->active}
        <button type="submit" class="button button-danger">Desativar a freguesia</button>
        {else}
        <button type="submit" class="button">Ativar a freguesia</button>
        {/if}
        <a href="/plataforma/freguesias/{$tenant->id}" class="button button-secondary">Cancelar</a>
    </form>
</div>
{/block}
