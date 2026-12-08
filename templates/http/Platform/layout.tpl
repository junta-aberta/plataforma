{* Layout of the platform administration (the root of plataforma.junta-aberta.pt): the identity of Junta
   Aberta (its symbol in white on the petroleum of the platform, its favicon,
   its colours as the --tenant-* variables), never the identity of a tenant.
   Same structure as the management of a freguesia (Admin/layout.tpl): header,
   menu with aria-current on the current section, content, footer. *}
<!DOCTYPE html>
<html lang="pt-PT" data-base-url="{Url->base}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{$title|escape}</title>
        <meta name="robots" content="noindex">
        <link rel="preload" href="/fonts/noto-sans/noto-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="stylesheet" href="/css/app.css?v={$css_version}">
        <style>{$platform_css nofilter}</style>
        {include file='shared/_platform_icons.tpl'}
    </head>
    <body class="min-h-screen flex flex-col bg-neutral-50 text-neutral-900 antialiased">
        <a href="#content" class="skip-link">Saltar para o conteúdo</a>

        <header class="platform-header">
            <div class="content flex flex-wrap items-center justify-between gap-16 py-16">
                <a href="/" class="platform-brand">
                    <img src="/platform/logotipo-horizontal-negativo.svg" alt="Junta Aberta" width="176" height="32">
                    <span class="platform-brand-context">Administração da plataforma</span>
                </a>
                {if $platform_admin}
                <div class="flex flex-wrap items-center gap-16">
                    <span class="text-s-regular">{$platform_admin->name|escape}</span>
                    {Form->open form='Auth/Logout'}
                        <button type="submit" class="button button-on-primary">Sair</button>
                    {Form->close}
                </div>
                {/if}
            </div>
        </header>

        {if $platform_menu}
        <nav aria-label="Administração da plataforma" class="border-b-4 border-secondary-ui bg-white">
            <ul class="content flex flex-wrap gap-x-24 gap-y-8 py-16 list-none">
                {foreach $platform_menu as $item}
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
