{* "Balcão digital": the pages of the account ($account_links, registered by the
   modules), the management for the management roles, and "Sair". *}
{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Balcão digital</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Olá, {$auth_user->name|escape}. Aqui encontra os seus pedidos à junta.</p>
    {if $account_links || $is_management}
    <ul class="mt-32 grid gap-16 md:grid-cols-2 list-none">
        {foreach $account_links as $link}
        <li>
            <a href="{$link.url|escape}" class="task-card">
                <span class="task-card-text"><span class="task-card-title">{$link.label|escape}</span>
                <span class="task-card-description">{$link.description|escape}</span></span>
            </a>
        </li>
        {/foreach}
        {if $is_management}
        <li>
            <a href="/gestao" class="task-card">
                <span class="task-card-text"><span class="task-card-title">Gestão do site</span>
                <span class="task-card-description">Notícias, avisos, pedidos e o resto do trabalho da junta.</span></span>
            </a>
        </li>
        {/if}
    </ul>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">De momento não há pedidos que possa fazer pela internet.</p>
    {/if}
    <div class="mt-48">
        {Form->open form='Auth/Logout'}
            <button type="submit" class="button button-secondary">Sair</button>
        {Form->close}
    </div>
</div>
{/block}
