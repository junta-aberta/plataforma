{* Layout of the platform administration: the identity of Junta Aberta (its
   symbol in white on the petroleum of the platform, its favicon), never the
   identity of a tenant. *}
<!DOCTYPE html>
<html lang="pt-PT">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{$title|escape}</title>
        <meta name="robots" content="noindex">
        <link rel="stylesheet" href="/css/app.css?v={$css_version}">
        <link rel="icon" type="image/svg+xml" href="/platform/junta-aberta-favicon.svg">
    </head>
    <body class="min-h-screen flex flex-col bg-white text-neutral-900 antialiased">
        <a href="#content" class="skip-link">Saltar para o conteúdo</a>
        <header class="platform-header">
            <div class="content py-16">
                <a href="/plataforma" class="platform-brand">
                    <img src="/platform/junta-aberta-simbolo-negativo.svg" alt="" width="34" height="40">
                    <span class="flex flex-col">
                        <span class="text-l-bold">Junta Aberta</span>
                        <span class="text-s-regular">Administração da plataforma</span>
                    </span>
                </a>
            </div>
        </header>
        <main id="content" tabindex="-1" class="flex-1">
            {block name='content'}{/block}
        </main>
        {include file='shared/_scripts.tpl'}
    </body>
</html>
