{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Atestados</h1>
        <p class="mt-16 text-m-regular text-neutral-800">Peça o atestado pelo site e descarregue-o quando estiver pronto, sem ir à junta. A junta confirma os dados e emite o atestado com um código que permite verificar que é verdadeiro.</p>
        {include file='shared/_flash.tpl'}

        {if $auth_user}
        <p class="mt-24"><a href="/atestados/pedir" class="button">Pedir um atestado</a></p>
        {else}
        <p class="mt-24 text-m-regular">Para pedir um atestado precisa de uma conta.</p>
        <p class="mt-16 flex flex-wrap gap-16">
            <a href="/atestados/pedir" class="button">Entrar e pedir</a>
            <a href="/criar-conta" class="button button-secondary">Criar conta</a>
        </p>
        {/if}

        {if $auth_user}
        <h2 class="mt-48 text-xl-bold">Os meus pedidos</h2>
        {if $requests}
        <ul class="mt-16 flex flex-col gap-16 list-none">
            {foreach $requests as $request}
            <li class="panel">
                <p class="text-m-semibold">{$request->typeLabel()|escape}{if $request->reference()} n.º {$request->reference()|escape}{/if}</p>
                <p class="mt-8 text-s-regular text-neutral-800">Pedido em {Content->date value=$request->created format='date'} · <span class="status-badge status-{$request->status|escape}">{$request->statusLabel()|escape}</span></p>
                {if $request->status == 'issued' && isset($file_uuids[$request->file_id])}
                <p class="mt-8"><a href="/ficheiros/{$file_uuids[$request->file_id]|escape}">Descarregar o atestado (PDF)<span class="sr-only"> {$request->typeLabel()|escape} n.º {$request->reference()|escape}</span></a></p>
                {elseif $request->status == 'rejected' && $request->rejection_reason}
                <div class="mt-8 text-s-regular">Motivo: {$request->rejection_reason|escape}</div>
                {/if}
            </li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Ainda não fez nenhum pedido.</p>
        {/if}
        {/if}

        <h2 class="mt-48 text-xl-bold">Que atestados pode pedir</h2>
        <dl class="mt-16 flex flex-col gap-16">
            {foreach $types as $key => $type}
            <div>
                <dt class="text-m-semibold"><a href="/atestados/pedir?tipo={$key|escape}">{$type.label|escape}</a></dt>
                <dd class="mt-8 text-m-regular text-neutral-800">{$type.summary|escape}</dd>
            </div>
            {/foreach}
        </dl>

        <h2 class="mt-48 text-xl-bold">Recebeu um atestado?</h2>
        <p class="mt-16 text-m-regular text-neutral-800"><a href="/atestados/verificar">Confirme que é verdadeiro</a> com o código de verificação impresso no documento.</p>
    </div>
</div>
{/block}
