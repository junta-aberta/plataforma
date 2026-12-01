{block name='content'}
<div class="content py-48">
    <div class="flex flex-wrap items-start justify-between gap-16">
        <div>
            <h1 class="text-2xl-bold">Gestão</h1>
            <p class="mt-8 text-m-regular text-neutral-800">{$user->name|escape}{foreach $roles as $role} · {$role|escape}{/foreach}</p>
        </div>
        <form method="post" action="/sair">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <button type="submit" class="button">Sair</button>
        </form>
    </div>
    <p class="mt-24 text-m-regular text-neutral-800">A área de gestão ainda está em construção.</p>
</div>
{/block}
