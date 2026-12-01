{* Layout da administração da plataforma: neutro, sem identidade de freguesia. *}
<!DOCTYPE html>
<html lang="pt-PT">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{$title|escape}</title>
        <meta name="robots" content="noindex">
        <link rel="stylesheet" href="/css/app.css?v={$css_versao}">
    </head>
    <body class="min-h-screen flex flex-col bg-white text-neutral-900 antialiased">
        <a href="#conteudo" class="saltar-conteudo">Saltar para o conteúdo</a>
        <header class="bg-neutral-900 text-white">
            <div class="conteudo py-16 text-l-bold">Junta Aberta · Administração da plataforma</div>
        </header>
        <main id="conteudo" tabindex="-1" class="flex-1">
            {block name='content'}{/block}
        </main>
    </body>
</html>
