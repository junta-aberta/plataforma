{* Public layout of a tenant.

   The tenant identity is always visible: coat of arms and name in the header,
   in the tenant colours (--tenant-* variables, computed with AA contrast). All
   assets are served by the installation: no third-party domains. *}
<!DOCTYPE html>
<html lang="pt-PT">
    <head>
        <meta charset="utf-8">
        {* No maximum-scale nor user-scalable=no: zoom is never blocked. *}
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{$title|escape}</title>
        {if isset($description) && $description}
        <meta name="description" content="{$description|escape}">
        {/if}
        {if isset($error_title)}
        <meta name="robots" content="noindex">
        {/if}
        <link rel="preload" href="/fonts/noto-sans/noto-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="stylesheet" href="/css/app.css?v={$css_version}">
        <style>{$tenant_css nofilter}</style>
        {if $tenant->coat_of_arms_path}
        <link rel="icon" href="/{$tenant->coat_of_arms_path|escape}">
        {/if}
        <script src="/js/htmx.min.js" defer></script>
    </head>
    <body class="min-h-screen flex flex-col bg-white text-neutral-900 antialiased">
        <a href="#content" class="skip-link">Saltar para o conteúdo</a>

        <header class="bg-primary text-primary-contrast">
            <div class="content flex items-center gap-16 py-16">
                <a href="/" class="flex items-center gap-16 no-underline text-primary-contrast hover:text-primary-contrast">
                    {if $tenant->coat_of_arms_path}
                    <img src="/{$tenant->coat_of_arms_path|escape}" alt="" width="56" height="64" class="h-64 w-auto shrink-0">
                    {/if}
                    <span class="flex flex-col">
                        <span class="text-l-bold md:text-xl-bold">{$tenant->name|escape}</span>
                        {if $tenant->concelho}
                        <span class="text-s-regular">Concelho de {$tenant->concelho|escape}</span>
                        {/if}
                    </span>
                </a>
                <div class="ml-auto flex flex-wrap items-center gap-16">
                    {if $auth_user}
                    <span class="text-s-regular">{$auth_user->name|escape}</span>
                    {Form->open form='Auth/Logout'}
                        <button type="submit" class="button button-on-primary">Sair</button>
                    {Form->close}
                    {else}
                    <a href="/entrar" class="text-s-semibold text-primary-contrast hover:text-primary-contrast">Entrar</a>
                    {/if}
                </div>
            </div>
        </header>

        {if $menu}
        <nav aria-label="Principal" class="border-b-4 border-secondary-ui bg-white">
            <ul class="content flex flex-wrap gap-x-24 gap-y-8 py-16 list-none">
                <li><a href="/" class="text-m-semibold">Início</a></li>
                {foreach $menu as $item}
                <li><a href="{$item.url|escape}" class="text-m-semibold">{$item.name|escape}</a></li>
                {/foreach}
                {if $search_enabled}<li class="ml-auto"><a href="/pesquisa" class="text-m-semibold">Pesquisar</a></li>{/if}
            </ul>
        </nav>
        {/if}

        <main id="content" tabindex="-1" class="flex-1">
            {block name='content'}{/block}
        </main>

        <footer class="bg-neutral-900 text-white">
            <div class="content grid gap-32 py-48 md:grid-cols-2">
                <section aria-labelledby="footer-contacts">
                    <h2 id="footer-contacts" class="text-l-bold">{$tenant->name|escape}</h2>
                    <address class="mt-16 not-italic text-m-regular flex flex-col gap-8">
                        {if $tenant->address}<span>{$tenant->address|escape}</span>{/if}
                        {if $tenant->phone}<span>Telefone: <a href="tel:{$tenant->phone|replace:' ':''|escape}" class="text-white hover:text-white">{$tenant->phone|escape}</a></span>{/if}
                        {if $tenant->email}<span>Email: <a href="mailto:{$tenant->email|escape}" class="text-white hover:text-white">{$tenant->email|escape}</a></span>{/if}
                    </address>
                </section>
                {if $opening_hours}
                <section aria-labelledby="footer-opening-hours">
                    <h2 id="footer-opening-hours" class="text-l-bold">Horário de atendimento</h2>
                    <dl class="mt-16 text-m-regular grid grid-cols-[auto_1fr] gap-x-16 gap-y-8">
                        {foreach $opening_hours as $line}
                        <dt class="font-semibold">{$line.days|escape}</dt>
                        <dd>{$line.hours|escape}</dd>
                        {/foreach}
                    </dl>
                </section>
                {/if}
            </div>
            <div class="border-t border-neutral-800">
                <p class="content flex flex-wrap justify-between gap-16 py-16 text-s-regular">
                    <span>Site feito com Junta Aberta, software livre (EUPL-1.2).</span>
                    <a href="/entrar" class="text-white hover:text-white">Área reservada</a>
                </p>
            </div>
        </footer>
        {include file='shared/_scripts.tpl'}
    </body>
</html>
