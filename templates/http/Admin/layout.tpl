{* Layout of the management area (/gestao) of a tenant, also of the management
   pages of the modules (prefix 'admin').

   The management is a tool of the platform: the side menu has the logo of
   Junta Aberta (white on the petroleum of the platform) and the favicon is the
   platform's; the top bar says which freguesia is being managed, with the link
   to its site, «Criar» (Admin/_create_menu.tpl), the user and "Sair".

   The side menu (Admin\App::menu()) has the home and the inbox (with the
   number of open requests) and then the groups of sections, each a <details>
   (opens and closes without JavaScript; the group of the current section
   starts open), with aria-current on the current section. With JavaScript
   (public/js/junta-aberta.js): below md the menu hides behind the "Menu"
   button of the phone header, which also holds the user, "Ver o site" and
   "Sair"; from md, "Recolher menu" leaves only the icons (remembered in the
   browser). Without JavaScript the menu stays visible above the content.
   Same accessibility rules as the public layout: lang, skip link, landmarks,
   visible focus. *}
<!DOCTYPE html>
<html lang="pt-PT" data-base-url="{Url->base}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{$title|escape}</title>
        <link rel="preload" href="/fonts/noto-sans/noto-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="stylesheet" href="/css/app.css?v={$css_version}">
        <style>{$tenant_css nofilter}</style>
        <script>
            document.documentElement.classList.add('js');
            try { if (localStorage.getItem('junta-aberta.admin-rail') === '1') { document.documentElement.classList.add('admin-rail'); } } catch (error) {}
        </script>
        {include file='shared/_platform_icons.tpl'}
        <script src="/js/htmx.min.js" defer></script>
    </head>
    <body class="admin min-h-screen antialiased">
        <a href="#content" class="skip-link">Saltar para o conteúdo</a>

        <div class="admin-shell">
            {if isset($admin_menu)}
            <header class="admin-phone-header">
                <button type="button" class="admin-menu-button" aria-expanded="false" aria-controls="admin-nav" data-admin-menu-button hidden>
                    <span data-admin-menu-closed>{include file='shared/_icon.tpl' name='menu' size=20}Menu</span>
                    <span data-admin-menu-open hidden>{include file='shared/_icon.tpl' name='close' size=20}Fechar</span>
                </button>
                <a href="/gestao" class="admin-phone-brand">
                    <img src="/platform/simbolo-negativo.svg" alt="" width="24" height="28">
                    <span class="flex flex-col">
                        <span class="admin-phone-brand-title">Gestão</span>
                        <span class="admin-phone-brand-context">{$tenant->name|escape}</span>
                    </span>
                </a>
            </header>

            <div id="admin-nav" class="admin-sidebar" data-admin-nav>
                <a href="/gestao" class="admin-brand">
                    <img src="/platform/logotipo-horizontal-negativo.svg" alt="Junta Aberta, ir para o painel" width="154" height="28" class="admin-brand-logo">
                    <img src="/platform/simbolo-negativo.svg" alt="Junta Aberta, ir para o painel" width="26" height="30" class="admin-brand-symbol">
                </a>

                <div class="admin-sidebar-account">
                    <span class="admin-user">
                        <span class="admin-avatar" aria-hidden="true">{$admin_initials|escape}</span>
                        <span class="text-s-semibold">{$admin_user->name|escape}</span>
                    </span>
                    {Form->open form='Auth/Logout'}{$logout_form_id = "form-`$form->id()`"}
                        <button type="submit" class="admin-link-button">Sair</button>
                    {Form->close}
                </div>
                <a href="/" target="_blank" class="admin-sidebar-site">Ver o site {include file='shared/_icon.tpl' name='external' size=16}<span class="sr-only"> (abre noutro separador)</span></a>

                <nav aria-label="Menu da gestão" class="admin-nav">
                    <ul class="admin-nav-list">
                        {foreach $admin_menu.top as $item}
                        <li>
                            <a href="{$item.url|escape}" class="admin-nav-link"{if $item.current} aria-current="page"{/if}>
                                {if $item.key === 'inbox'}{include file='shared/_icon.tpl' name='inbox' size=20}{else}{include file='shared/_icon.tpl' name='home' size=20}{/if}
                                <span class="admin-nav-label">{$item.name|escape}{if $item.key === 'inbox' && $admin_open_requests}<span class="sr-only">, {$admin_open_requests} por resolver</span>{/if}</span>
                                {if $item.key === 'inbox' && $admin_open_requests}<span class="admin-nav-badge" aria-hidden="true">{$admin_open_requests}</span>{/if}
                            </a>
                        </li>
                        {/foreach}
                    </ul>
                    {if $admin_menu.groups}
                    {$any_current = false}
                    {foreach $admin_menu.groups as $group}{if $group.current}{$any_current = true}{/if}{/foreach}
                    <ul class="admin-nav-list admin-nav-groups">
                        {foreach $admin_menu.groups as $group}
                        {$group_icon = ['content' => 'document', 'freguesia' => 'pin', 'services' => 'grid', 'settings' => 'sliders']}
                        <li>
                            <details class="admin-nav-group{if $group.current} is-current{/if}"{if $group.current || (!$any_current && $group@first)} open{/if}>
                                <summary class="admin-nav-link">
                                    {include file='shared/_icon.tpl' name=$group_icon[$group.key] size=20}
                                    <span class="admin-nav-label">{$group.name|escape}</span>
                                    <span class="admin-nav-chevron">{include file='shared/_icon.tpl' name='chevron' size=16}</span>
                                </summary>
                                <ul class="admin-nav-sublist">
                                    {foreach $group.items as $item}
                                    <li><a href="{$item.url|escape}" class="admin-nav-sublink"{if $item.current} aria-current="page"{/if}>{$item.name|escape}</a></li>
                                    {/foreach}
                                </ul>
                            </details>
                        </li>
                        {/foreach}
                    </ul>
                    {/if}
                </nav>

                <button type="button" class="admin-rail-button" aria-pressed="false" data-admin-rail-button hidden>
                    {include file='shared/_icon.tpl' name='collapse' size=20}
                    <span class="admin-nav-label">Recolher menu</span>
                </button>
            </div>
            {/if}

            <div class="admin-main">
                {if isset($admin_user)}
                <header class="admin-topbar">
                    <div class="flex flex-wrap items-center gap-16">
                        <span class="text-s-bold">{$tenant->name|escape}</span>
                        <a href="/" target="_blank" class="admin-topbar-link">Ver o site {include file='shared/_icon.tpl' name='external' size=16}<span class="sr-only"> (abre noutro separador)</span></a>
                    </div>
                    <div class="flex flex-wrap items-center gap-16">
                        {if isset($admin_create)}{include file='Admin/_create_menu.tpl' block=false}{/if}
                        <span class="admin-user">
                            <span class="admin-avatar" aria-hidden="true">{$admin_initials|escape}</span>
                            <span class="text-s-semibold">{$admin_user->name|escape}</span>
                        </span>
                        <button type="submit" form="{$logout_form_id|escape}" class="admin-link-button">{include file='shared/_icon.tpl' name='logout' size=18}Sair</button>
                    </div>
                </header>
                {/if}

                <main id="content" tabindex="-1" class="admin-content">
                    {block name='content'}{/block}
                </main>

                <footer class="admin-footer">
                    <p>Junta Aberta, software livre (EUPL-1.2).</p>
                </footer>
            </div>
        </div>
        {include file='shared/_scripts.tpl'}
    </body>
</html>
