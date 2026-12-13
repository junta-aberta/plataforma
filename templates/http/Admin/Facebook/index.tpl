{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Facebook</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Ligue a página da freguesia no Facebook e as notícias que publicar no site podem ser publicadas lá ao mesmo tempo, com o título, o resumo e a ligação para a notícia. Escolhe em cada notícia, com «Publicar também no Facebook».</p>
    {include file='shared/_flash.tpl'}

    {if $choices}
    <section class="panel mt-24" aria-labelledby="facebook-choose">
        <h2 id="facebook-choose" class="text-l-bold">Escolha a página da freguesia</h2>
        <p class="mt-8 max-w-prose">A sua conta gere várias páginas. As notícias são publicadas só na que escolher.</p>
        <form method="post" action="/gestao/facebook/escolher" class="mt-16">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <fieldset class="field-group">
                <legend class="field-label">Página</legend>
                <div class="field-choices">
                    {foreach $choices as $choice}
                    <label class="field-checkbox"><input type="radio" name="page_id" value="{$choice.id|escape}" required{if $choice@first} checked{/if}> {$choice.name|escape}</label>
                    {/foreach}
                </div>
            </fieldset>
            <div class="mt-16"><button type="submit" class="button">Ligar esta página</button></div>
        </form>
    </section>
    {/if}

    <section class="panel mt-24" aria-labelledby="facebook-status">
        <h2 id="facebook-status" class="text-l-bold">Página ligada</h2>
        {if $page}
        <p class="mt-8"><strong>{$page->page_name|escape}</strong></p>
        {if $page->invalid_at}
        <div class="callout is-warning mt-16" role="alert">
            <p><strong>A ligação deixou de funcionar</strong> a {Content->date value=$page->invalid_at format='datetime'}. As notícias não estão a ser publicadas no Facebook. Acontece quando a palavra-passe do Facebook muda, quando a pessoa que ligou a página deixa de a administrar ou quando a autorização é retirada.</p>
            {if $page->last_error}<p class="mt-8">Resposta do Facebook: {$page->last_error|escape}</p>{/if}
            <p class="mt-8">Para voltar a publicar, ligue a página de novo.</p>
        </div>
        {/if}
        <div class="mt-16 flex flex-wrap gap-12">
            <a class="button{if !$page->invalid_at} button-secondary{/if}" href="/gestao/facebook/ligar">Ligar de novo</a>
            <form method="post" action="/gestao/facebook/desligar">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <button type="submit" class="button button-secondary">Desligar a página</button>
            </form>
        </div>
        {else}
        <p class="mt-8 max-w-prose">Nenhuma página ligada. Entre no Facebook com a conta que administra a página da freguesia e autorize o Junta Aberta a publicar nela. A plataforma nunca lê as mensagens nem os comentários da página.</p>
        <div class="mt-16"><a class="button" href="/gestao/facebook/ligar">Ligar a página do Facebook</a></div>
        {/if}
    </section>

    <details class="mt-24 max-w-prose">
        <summary>Para quem mantém a instalação</summary>
        <p class="mt-8">Na aplicação da Meta, em «Valid OAuth Redirect URIs», tem de estar este endereço:</p>
        <p class="mt-8"><code>{$redirect_uri|escape}</code></p>
    </details>
</div>
{/block}
