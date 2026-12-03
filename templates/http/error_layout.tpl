{* Neutral layout of the error pages (without a tenant identity). *}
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
        <main id="content" tabindex="-1" class="flex-1">
            {block name='content'}{/block}
        </main>
    </body>
</html>
