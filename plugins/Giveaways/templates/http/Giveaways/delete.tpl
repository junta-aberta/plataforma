{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/dar-e-receber/os-meus">← Os meus anúncios</a></p>
    <h1 class="mt-16 text-2xl-bold">Apagar anúncio</h1>
    <p class="mt-16 max-w-prose text-m-regular">Vai apagar «{$item->title|escape}», com a fotografia.</p>
    <form method="post" action="" class="mt-24 flex flex-wrap gap-16">
        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
        <button type="submit" class="button">Apagar</button>
        <a href="/dar-e-receber/os-meus" class="button button-secondary">Cancelar</a>
    </form>
</div>
{/block}
