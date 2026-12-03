{* Layout of the management area (/gestao) of a tenant, also of the management
   pages of the modules (prefix 'admin').

   The management is a tool of the platform: the header has the logo of Junta
   Aberta (its symbol in white on the petroleum of the platform) and says which
   freguesia is being managed; the favicon is the platform's. The menu lists
   the home of the area and the enabled modules (Admin\App::menu()), with
   aria-current on the current section. Same accessibility rules as the public
   layout: lang, skip link, landmarks, visible focus. *}
<!DOCTYPE html>
<html lang="pt-PT">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{$title|escape}</title>
        <link rel="preload" href="/fonts/noto-sans/noto-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="stylesheet" href="/css/app.css?v={$css_version}">
        <style>{$tenant_css nofilter}</style>
        <link rel="icon" type="image/svg+xml" href="/platform/junta-aberta-favicon.svg">
        <script src="/js/htmx.min.js" defer></script>
    </head>
    <body class="min-h-screen flex flex-col bg-neutral-50 text-neutral-900 antialiased">
        <a href="#content" class="skip-link">Saltar para o conteúdo</a>

        <header class="platform-header">
            <div class="content flex flex-wrap items-center justify-between gap-16 py-16">
                <a href="/gestao" class="platform-brand">
                    <img src="/platform/junta-aberta-simbolo-negativo.svg" alt="" width="34" height="40">
                    <span class="flex flex-col">
                        <span class="text-m-bold">Junta Aberta</span>
                        <span class="text-s-regular">Gestão da {$tenant->name|escape}</span>
                    </span>
                </a>
                {if isset($admin_user)}
                <div class="flex flex-wrap items-center gap-16">
                    <a href="/" class="text-s-semibold">Ver o site</a>
                    <span class="text-s-regular">{$admin_user->name|escape}</span>
                    {Form->open form='Auth/Logout'}
                        <button type="submit" class="button button-on-primary">Sair</button>
                    {Form->close}
                </div>
                {/if}
            </div>
        </header>

        {if isset($admin_menu)}
        <nav aria-label="Gestão" class="border-b-4 border-secondary-ui bg-white">
            <ul class="content flex flex-wrap gap-x-24 gap-y-8 py-16 list-none">
                {foreach $admin_menu as $item}
                <li><a href="{$item.url|escape}" class="text-m-semibold"{if $item.current} aria-current="page"{/if}>{$item.name|escape}</a></li>
                {/foreach}
            </ul>
        </nav>
        {/if}

        <main id="content" tabindex="-1" class="flex-1">
            {block name='content'}{/block}
        </main>

        <footer class="border-t-2 border-neutral-200 bg-white">
            <p class="content py-16 text-s-regular text-neutral-800">Junta Aberta, software livre (EUPL-1.2).</p>
        </footer>
        {include file='shared/_scripts.tpl'}
    </body>
</html>
