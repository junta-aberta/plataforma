{* Layout público de uma freguesia.

   Identidade da freguesia sempre visível: brasão e nome no cabeçalho, nas cores
   da freguesia (variáveis --tenant-*, calculadas com contraste AA). Todos os
   recursos são servidos pela instalação: nada de domínios de terceiros. *}
<!DOCTYPE html>
<html lang="pt-PT">
    <head>
        <meta charset="utf-8">
        {* Sem maximum-scale nem user-scalable=no: o zoom nunca é bloqueado. *}
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{$title|escape}</title>
        {if isset($description) && $description}
        <meta name="description" content="{$description|escape}">
        {/if}
        {if isset($titulo_erro)}
        <meta name="robots" content="noindex">
        {/if}
        <link rel="preload" href="/fonts/noto-sans/noto-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="stylesheet" href="/css/app.css?v={$css_versao}">
        <style>{$tenant_css nofilter}</style>
        {if $tenant->brasao_path}
        <link rel="icon" href="/{$tenant->brasao_path|escape}">
        {/if}
        <script src="/js/htmx.min.js" defer></script>
    </head>
    <body class="min-h-screen flex flex-col bg-white text-neutral-900 antialiased">
        <a href="#conteudo" class="saltar-conteudo">Saltar para o conteúdo</a>

        <header class="bg-primary text-primary-contrast">
            <div class="conteudo flex items-center gap-16 py-16">
                <a href="/" class="flex items-center gap-16 no-underline text-primary-contrast hover:text-primary-contrast">
                    {if $tenant->brasao_path}
                    <img src="/{$tenant->brasao_path|escape}" alt="" width="56" height="64" class="h-64 w-auto shrink-0">
                    {/if}
                    <span class="flex flex-col">
                        <span class="text-l-bold md:text-xl-bold">{$tenant->nome|escape}</span>
                        {if $tenant->concelho}
                        <span class="text-s-regular">Concelho de {$tenant->concelho|escape}</span>
                        {/if}
                    </span>
                </a>
            </div>
        </header>

        {if $menu}
        <nav aria-label="Principal" class="border-b-4 border-secondary-ui bg-white">
            <ul class="conteudo flex flex-wrap gap-x-24 gap-y-8 py-16 list-none">
                <li><a href="/" class="text-m-semibold">Início</a></li>
                {foreach $menu as $item}
                <li><a href="{$item.url|escape}" class="text-m-semibold">{$item.nome|escape}</a></li>
                {/foreach}
            </ul>
        </nav>
        {/if}

        <main id="conteudo" tabindex="-1" class="flex-1">
            {block name='content'}{/block}
        </main>

        <footer class="bg-neutral-900 text-white">
            <div class="conteudo grid gap-32 py-48 md:grid-cols-2">
                <section aria-labelledby="rodape-contactos">
                    <h2 id="rodape-contactos" class="text-l-bold">{$tenant->nome|escape}</h2>
                    <address class="mt-16 not-italic text-m-regular flex flex-col gap-8">
                        {if $tenant->morada}<span>{$tenant->morada|escape}</span>{/if}
                        {if $tenant->telefone}<span>Telefone: <a href="tel:{$tenant->telefone|replace:' ':''|escape}" class="text-white hover:text-white">{$tenant->telefone|escape}</a></span>{/if}
                        {if $tenant->email}<span>Email: <a href="mailto:{$tenant->email|escape}" class="text-white hover:text-white">{$tenant->email|escape}</a></span>{/if}
                    </address>
                </section>
                {if $horario}
                <section aria-labelledby="rodape-horario">
                    <h2 id="rodape-horario" class="text-l-bold">Horário de atendimento</h2>
                    <dl class="mt-16 text-m-regular grid grid-cols-[auto_1fr] gap-x-16 gap-y-8">
                        {foreach $horario as $linha}
                        <dt class="font-semibold">{$linha.dias|escape}</dt>
                        <dd>{$linha.horas|escape}</dd>
                        {/foreach}
                    </dl>
                </section>
                {/if}
            </div>
            <div class="border-t border-neutral-800">
                <p class="conteudo flex flex-wrap justify-between gap-16 py-16 text-s-regular">
                    <span>Site feito com Junta Aberta, software livre (EUPL-1.2).</span>
                    <a href="/entrar" class="text-white hover:text-white">Área reservada</a>
                </p>
            </div>
        </footer>
    </body>
</html>
