{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Candidatura n.º {$application->number}</h1>
        {include file='shared/_flash.tpl'}

        {if !$application->confirmed_at}
        <div class="mt-24 panel">
            <p class="text-m-semibold">Esta candidatura ainda não está na lista de espera.</p>
            <p class="mt-8 text-m-regular text-neutral-800">Confirme que foi você que a enviou.</p>
            <form method="post" action="" class="mt-16">
                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                <input type="hidden" name="confirm" value="1">
                <button type="submit" class="button">Confirmar a candidatura</button>
            </form>
        </div>
        {elseif $plot}
        <p class="mt-24 panel text-m-semibold">{if $application->released_on}Teve o talhão {$plot->code|escape} até {Content->date value=$application->released_on format='date'}.{else}O seu talhão é o {$plot->code|escape}{if $plot->area} ({$plot->area} m²){/if}.{/if}</p>
        {elseif $position}
        <p class="mt-24 panel text-m-semibold">Está em {$position}.º lugar na lista de espera.</p>
        {/if}

        <dl class="mt-32 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
            {if $inbox_item}
            <dt class="font-semibold">Estado</dt>
            <dd><span class="status-badge status-{$inbox_item->status|escape}">{$inbox_item->publicStatusLabel()|escape}</span></dd>
            {/if}
            {if $garden}
            <dt class="font-semibold">Horta</dt>
            <dd>{$garden->name|escape}</dd>
            {/if}
            <dt class="font-semibold">Enviada em</dt>
            <dd>{Content->date value=$application->created format='datetime'}</dd>
        </dl>

        {if $inbox_item && $inbox_item->response}
        <h2 class="mt-32 text-l-bold">Resposta da junta</h2>
        <div class="mt-8 text-m-regular">{Content->paragraphs text=$inbox_item->response}</div>
        {/if}
    </div>
</div>
{/block}
