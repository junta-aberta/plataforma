{* Public layout of a tenant.

   The tenant identity is always visible: coat of arms and name in the header,
   the menu on a band of the tenant colour (--tenant-* variables, computed with
   AA contrast); the name, the coat of arms, the opening hours and the contacts
   appear only here (header and footer), never repeated by the pages. All
   assets are served by the installation: no third-party domains.

   The account is always one tap away, on every screen: "Entrar", or "Balcão
   digital" with a session, beside the "Menu" button on small screens.

   "Sair": the form Auth/Logout is drawn once, empty, at the end of the body
   (id form-auth__logout); every "Sair" button (the menu's, the one of the
   Balcão digital) points to it with form="form-auth__logout". A second
   {Form->open} of the same form would come out without its hidden field and
   be refused (400).

   Main menu ($menu, App\Core\Navigation\PublicMenu): "Início" and the groups
   by subject with entries of enabled features. A group with one entry is a
   link; a group with several is, without JavaScript, a link to the page of
   its section (which lists every entry) with the submenu under it, shown only
   on small screens; public/js/junta-aberta.js turns the link into a
   disclosure button (aria-expanded, aria-controls) that opens the submenu on
   click (never on hover): one open at a time, closed by Escape (the focus
   back on the button), by the focus leaving it or by a click outside. The
   submenu is a list of plain links (no role=menu). Below md the menu is
   behind the "Menu" button (only with JavaScript: without it the menu is
   always open).

   The bar «agora» ($now_bar, App\Core\Home\NowBar, shared/_now_bar.tpl):
   whether the junta is open now and what the modules add (weather, pharmacy
   on duty). From xl it is on the left of the general bar of the header; below,
   its own row right after the menu. The full opening hours are only
   in the footer (#horario), where the bar's junta item points.

   Style of the site ($site_theme, App\Core\Theme\SiteThemes): the class
   site-theme-<key> on the <body> changes only the header and the menu (and the
   top of the home page); the pages and the sections of the modules are the same
   in every style. A junta admin can preview a style with ?estilo=<key>. *}
<!DOCTYPE html>
<html lang="pt-PT" data-base-url="{Url->base}">
    <head>
        <meta charset="utf-8">
        {* No maximum-scale nor user-scalable=no: zoom is never blocked. *}
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{$title|escape}</title>
        {if isset($description) && $description}
        <meta name="description" content="{$description|escape}">
        {/if}
        {if $features.news|default:false}
        <link rel="alternate" type="application/rss+xml" title="Notícias da {$tenant->name|escape}" href="/noticias.rss">
        {/if}
        {* What the networks show when the page is shared (App\Core\Content\OpenGraph). *}
        {foreach $open_graph|default:[] as $tag}
        <meta {$tag[0]}="{$tag[1]|escape}" content="{$tag[2]|escape}">
        {/foreach}
        {if $tenant->demo}
        <meta name="robots" content="noindex, nofollow">
        {elseif isset($error_title)}
        <meta name="robots" content="noindex">
        {/if}
        <script>document.documentElement.classList.add('js');</script>
        <link rel="preload" href="/fonts/noto-sans/noto-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="stylesheet" href="/css/app.css?v={$css_version}">
        <style>{$tenant_css nofilter}</style>
        {* The icon of the freguesia (its coat of arms); the symbol of the
           platform only when the freguesia has none. *}
        {if $tenant->coat_of_arms_path}
        <link rel="icon" href="{Images->url path=$tenant->coat_of_arms_path}">
        <link rel="apple-touch-icon" href="{Images->url path=$tenant->coat_of_arms_path}">
        {else}
        {include file='shared/_platform_icons.tpl'}
        {/if}
        {* The site as an installable app (App\Controller\WebApp): the manifest,
           and the colour of the browser's bar (the band of the header). *}
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="theme-color" content="{$theme_color|escape}">
        <script src="/js/htmx.min.js" defer></script>
        {* The junta and its opening hours as structured data, for search
           engines (App::juntaJsonLd()). *}
        {if $junta_json_ld|default:null}
        <script type="application/ld+json">{$junta_json_ld nofilter}</script>
        {/if}
    </head>
    <body id="topo" class="site site-theme-{$site_theme|escape} min-h-screen flex flex-col bg-white text-neutral-900 antialiased">
        <a href="#content" class="skip-link">Saltar para o conteúdo</a>
        {if $tenant->demo}
        {* Demonstration freguesia (tenants.demo): said on every page, before the identity. *}
        <p class="demo-banner"><strong>Site de demonstração.</strong> <span>Os conteúdos são de exemplo e os pedidos feitos aqui não são tratados.</span></p>
        {/if}

        {if $theme_preview}
        <p class="theme-preview-banner" role="status"><strong>Pré-visualização do estilo «{$theme_preview|escape}».</strong> <span>Só o administrador da junta vê esta versão; o site continua com o estilo escolhido até guardar outro em <a href="/gestao/freguesia">Dados da freguesia</a>.</span></p>
        {/if}

        {* The header of the Ágora: the general bar (the «Menu» button of the
           small screens, the search and the account) and the main bar (the
           coat of arms and the name, then the menu, inside the header). The
           style (site-theme-<key>) chooses only their colours. *}
        <header class="site-header">
            <div class="site-general-bar">
                <div class="content site-general-row">
                    {if $menu}
                    <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="main-menu">
                        <span class="menu-toggle-open">{include file='shared/_icon.tpl' name='menu' size=20}Menu</span>
                        <span class="menu-toggle-close">{include file='shared/_icon.tpl' name='close' size=20}Fechar</span>
                    </button>
                    {/if}
                    {* The bar «agora» on the computer (from xl); below, it is its
                       own row after the menu (shared/_now_bar.tpl). *}
                    {if $now_bar|default:null}
                    <section aria-labelledby="now-bar-top-title" class="now-bar-in-header" data-now-bar>
                        <h2 id="now-bar-top-title" class="sr-only">Agora na freguesia</h2>
                        <ul class="now-bar-list">
                            {include file='shared/_now_bar_items.tpl' bar=$now_bar}
                        </ul>
                    </section>
                    {/if}
                    <div class="site-general-actions">
                        {if $search_enabled}
                        <a href="/pesquisa" class="site-general-link"{if $current_path === '/pesquisa'} aria-current="page"{/if}>{include file='shared/_icon.tpl' name='search' size=20}<span class="site-general-label">Pesquisar</span></a>
                        {/if}
                        {if $auth_user && $auth_is_management}
                        <a href="/gestao" class="site-general-link header-account">{include file='shared/_icon.tpl' name='person' size=20}<span>Gestão</span></a>
                        {elseif $auth_user}
                        <a href="/balcao" class="site-general-link header-account"{if $current_path === '/balcao'} aria-current="page"{/if}>{include file='shared/_icon.tpl' name='person' size=20}<span>Balcão digital</span></a>
                        {else}
                        <a href="/entrar" class="site-general-link header-account">{include file='shared/_icon.tpl' name='person' size=20}<span>Entrar</span></a>
                        {/if}
                    </div>
                </div>
            </div>
            <div class="site-main-bar">
                <div class="content site-header-row">
                    <a href="/" class="site-brand"{if $is_home} aria-current="page"{/if}>
                        {if $tenant->coat_of_arms_path}
                        <img src="{Images->url path=$tenant->coat_of_arms_path}" alt="" width="48" height="56" class="site-brand-arms">
                        {/if}
                        <span class="site-brand-text">
                            <span class="site-brand-name">{$tenant->name|escape}</span>
                            {if $tenant->brandConcelho()}
                            <span class="site-brand-concelho"><span class="sr-only">Concelho de </span>{$tenant->brandConcelho()|escape}</span>
                            {/if}
                        </span>
                    </a>
                </div>
                {if $menu}
                <nav aria-label="Principal" id="main-menu" class="site-nav">
                    <div class="content">
                        <ul class="site-menu">
                            <li><a href="/" class="site-menu-link"{if $is_home} aria-current="page"{/if}>Início</a></li>
                            {foreach $menu as $group}
                            <li>
                                {if $group.url}
                                <a href="{$group.url|escape}" class="site-menu-link"{if $group.current} aria-current="page"{/if}>{$group.label|escape}</a>
                                {else}
                                <div class="site-menu-group" data-menu-group>
                                    <a href="{$group.section_url|escape}" class="site-menu-link site-menu-section{if $group.current} is-current{/if}" data-submenu="submenu-{$group.key|escape}">{$group.label|escape}</a>
                                    <ul class="site-submenu" id="submenu-{$group.key|escape}">
                                        {foreach $group.entries as $entry}
                                        <li{if $entry.overview} class="is-overview"{/if}><a href="{$entry.url|escape}"{if $entry.current} aria-current="page"{/if}>{$entry.label|escape}</a></li>
                                        {/foreach}
                                    </ul>
                                </div>
                                {/if}
                            </li>
                            {/foreach}
                        </ul>
                        {if $auth_user}
                        <div class="site-menu-actions">
                            <button type="submit" form="form-auth__logout">Sair</button>
                        </div>
                        {/if}
                    </div>
                </nav>
                {/if}
            </div>
        </header>
        {if $now_bar|default:null}{include file='shared/_now_bar.tpl' bar=$now_bar}{/if}

        <main id="content" tabindex="-1" class="flex-1">
            {block name='content'}{/block}
        </main>

        {* The footer of the Ágora (complete variant), on the darkest tone of the
           freguesia's colour (--color-primary-900): the freguesia and its
           networks, then the opening hours, the contacts and the sections of
           the site, then the legal pages, then the credit. *}
        <footer class="site-footer">
            <div class="site-footer-head-row">
                <div class="content site-footer-head">
                    <a href="/" class="site-footer-brand">
                        {if $tenant->coat_of_arms_path}
                        <span class="site-footer-arms"><img src="{Images->url path=$tenant->coat_of_arms_path}" alt="" width="40" height="46"></span>
                        {/if}
                        <span class="site-footer-brand-text">
                            <span class="site-footer-brand-name">{$tenant->name|escape}</span>
                            {if $tenant->brandConcelho()}<span class="site-footer-brand-concelho"><span class="sr-only">Concelho de </span>{$tenant->brandConcelho()|escape}</span>{/if}
                        </span>
                    </a>
                    {if $social_links}
                    <section aria-labelledby="footer-social" class="site-footer-social">
                        <h2 id="footer-social" class="site-footer-subtitle">Siga-nos</h2>
                        {include file='shared/_social_links.tpl' links=$social_links class='social-links-footer'}
                    </section>
                    {/if}
                </div>
            </div>
            <div class="content site-footer-columns">
                {if $opening_hours.set || $opening_hours.note}
                <section id="horario" aria-labelledby="footer-opening-hours" class="site-footer-hours-section">
                    <h2 id="footer-opening-hours" class="site-footer-title">Atendimento na junta</h2>
                    {include file='shared/_opening_hours.tpl' hours=$opening_hours list_class='site-footer-hours' subject='Junta'}
                </section>
                {/if}
                <section aria-labelledby="footer-contacts">
                    <h2 id="footer-contacts" class="site-footer-title">Fale com a junta</h2>
                    {* Each contact is a card, the whole of it the link (44px and more). *}
                    <ul class="site-footer-contacts">
                        {if $tenant->phone}
                        <li><a class="site-footer-contact" href="tel:{$tenant->phone|replace:' ':''|escape}">
                            {include file='shared/_icon.tpl' name='phone'}
                            <span><span class="site-footer-contact-main">{$tenant->phone|escape}</span>{if $footer_phone_note}<span class="site-footer-contact-note">{$footer_phone_note|escape}</span>{/if}</span>
                        </a></li>
                        {/if}
                        {if $tenant->email}
                        <li><a class="site-footer-contact" href="mailto:{$tenant->email|escape}">
                            {include file='shared/_icon.tpl' name='mail'}
                            <span><span class="site-footer-contact-main is-long">{$tenant->email|escape}</span><span class="site-footer-contact-note">Para pedidos, dúvidas e sugestões</span></span>
                        </a></li>
                        {/if}
                        {if $footer_address}
                        <li><a class="site-footer-contact" href="{$footer_map_url|escape}" rel="noopener noreferrer">
                            {include file='shared/_icon.tpl' name='place'}
                            <span><span class="site-footer-contact-main is-long">{$footer_address.street|escape}</span><span class="site-footer-contact-note">{if $footer_address.place}{$footer_address.place|escape} · {/if}ver no mapa</span></span>
                        </a></li>
                        {/if}
                    </ul>
                </section>
                {* The secondary navigation of the Ágora: the page of each section
                   of the menu, and the useful contacts. *}
                {if $menu || $features.directory}
                <nav aria-labelledby="footer-navigation" class="site-footer-navigation">
                    <h2 id="footer-navigation" class="site-footer-title">No site</h2>
                    <ul class="site-footer-links">
                        {foreach $menu as $group}
                        <li><a href="{($group.url|default:$group.section_url)|escape}">{$group.label|escape}</a></li>
                        {/foreach}
                        {if $features.directory}<li><a href="/diretorio"{if $current_path === '/diretorio'} aria-current="page"{/if}>Contactos úteis</a></li>{/if}
                    </ul>
                </nav>
                {/if}
            </div>
            <div class="site-footer-legal">
                <nav aria-labelledby="footer-information" class="content">
                    <h2 id="footer-information" class="sr-only">Informação legal</h2>
                    <ul class="site-footer-legal-links">
                        <li><a href="/acessibilidade"{if $current_path === '/acessibilidade'} aria-current="page"{/if}>Declaração de acessibilidade</a></li>
                        <li><a href="/termos"{if $current_path === '/termos'} aria-current="page"{/if}>Termos e condições</a></li>
                        <li><a href="/privacidade"{if $current_path === '/privacidade'} aria-current="page"{/if}>Política de privacidade</a></li>
                        {if $tenant->complaints_book_url}<li><a href="{$tenant->complaints_book_url|escape}" rel="noopener noreferrer">Livro de reclamações</a></li>{/if}
                    </ul>
                </nav>
            </div>
            <div class="site-footer-bottom">
                {* The attribution to Junta Aberta is always shown (MARCA.md); the
                   installation may add who maintains the site (Installation.maintainer). *}
                <div class="content site-footer-credit">
                    <div class="site-footer-credit-text">
                        <p><img src="/platform/simbolo-negativo.svg" alt="" width="14" height="16"><span>Site feito com <a href="https://junta-aberta.pt">Junta Aberta</a>, software livre (EUPL-1.2).</span></p>
                        {if $maintainer}
                        <p>Mantido por {if $maintainer.url}<a href="{$maintainer.url|escape}">{$maintainer.name|escape}</a>{else}{$maintainer.name|escape}{/if}.</p>
                        {/if}
                    </div>
                    {* «Voltar ao topo» (the back to top of the Ágora): with JavaScript,
                       on a screen with room beside the content (never over it, also
                       at 200% zoom), a round button in the bottom right corner from
                       the second screen on; otherwise this link. It goes to the top
                       and moves the focus there (junta-aberta.js). *}
                    <a href="#topo" class="back-to-top" data-back-to-top>{include file='shared/_icon.tpl' name='chevron-up'}<span class="back-to-top-label">Voltar ao topo</span></a>
                </div>
            </div>
        </footer>
        {if $auth_user}{Form->open form='Auth/Logout'}{Form->close}{/if}
        {include file='shared/_scripts.tpl'}
    </body>
</html>
