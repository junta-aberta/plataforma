{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold">Gestão</h1>
    <p class="mt-8 text-m-regular text-neutral-800">{$user->name|escape}{foreach $roles as $role} · {$role|escape}{/foreach}</p>

    {if count($admin_menu) > 1}
    <ul class="mt-32 grid gap-16 sm:grid-cols-2 lg:grid-cols-3 list-none">
        {foreach $admin_menu as $item}
        {if $item.url != '/gestao'}
        <li><a href="{$item.url|escape}" class="admin-card">{$item.name|escape}</a></li>
        {/if}
        {/foreach}
    </ul>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Não há módulos ativos com gestão nesta freguesia.</p>
    {/if}
</div>
{/block}
