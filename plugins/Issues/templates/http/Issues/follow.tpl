{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <p class="text-s-regular"><a class="link-standalone" href="/ocorrencias">← Ocorrências</a></p>
        <h1 class="mt-16 text-2xl-bold">Ocorrência n.º {$issue->number}</h1>
        {include file='shared/_flash.tpl'}

        {if !$issue->confirmed_at}
        <div class="mt-24 panel">
            <p class="text-m-semibold">Esta ocorrência ainda não chegou à junta.</p>
            <p class="mt-8 text-m-regular text-neutral-800">Confirme que foi você que a reportou.</p>
            <form method="post" action="" class="mt-16">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <input type="hidden" name="confirm" value="1">
                <button type="submit" class="button">Confirmar a ocorrência</button>
            </form>
        </div>
        {/if}

        <dl class="mt-32 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
            {if $inbox_item}
            <dt class="font-semibold">Estado</dt>
            <dd><span class="status-badge is-{$inbox_item->statusTone()}">{$inbox_item->publicStatusLabel()|escape}</span>{if $inbox_item->status == 'forwarded' && $inbox_item->external_reference}<br>{$inbox_item->external_reference|escape}{/if}</dd>
            {/if}
            <dt class="font-semibold">Tipo</dt>
            <dd>{$issue->categoryLabel()|escape}</dd>
            <dt class="font-semibold">Local</dt>
            <dd>{$issue->address|escape}{if $issue->landmark}<br><span class="text-neutral-800">{$issue->landmark|escape}</span>{/if}</dd>
            <dt class="font-semibold">Reportada em</dt>
            <dd>{Content->date value=$issue->created format='datetime'}</dd>
            {if $inbox_item && $inbox_item->closed_at}
            <dt class="font-semibold">Fechada em</dt>
            <dd>{Content->date value=$inbox_item->closed_at format='date'}</dd>
            {/if}
            <dt class="font-semibold">Fotografias</dt>
            <dd>{if $photo_count}{$photo_count}{else}nenhuma{/if}</dd>
        </dl>

        <h2 class="mt-32 text-l-bold">Descrição</h2>
        <div class="mt-8 text-m-regular">{Content->paragraphs text=$issue->description}</div>

        {if $inbox_item && $inbox_item->response}
        <h2 class="mt-32 text-l-bold">Resposta da junta</h2>
        <div class="mt-8 text-m-regular">{Content->paragraphs text=$inbox_item->response}</div>
        {/if}
    </div>
</div>
{/block}
