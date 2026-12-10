{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/inventario">← Inventário</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">N.º {$item->reference()}: {$item->name|escape}</h1>
        <div class="flex flex-wrap gap-16">
            <a href="/gestao/inventario/{$item->id}/etiqueta" class="button button-secondary">Etiqueta com QR</a>
            <a href="/gestao/inventario/{$item->id}/editar" class="button button-secondary">Editar</a>
            <a href="/gestao/inventario/{$item->id}/apagar" class="button button-secondary">Apagar</a>
        </div>
    </div>
    {include file='shared/_flash.tpl'}

    <div class="mt-32 grid gap-48 xl:grid-cols-2">
        <dl class="grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular self-start">
            <dt class="font-semibold">Categoria</dt><dd>{$item->categoryLabel()|escape}</dd>
            <dt class="font-semibold">Estado</dt><dd>{$item->statusLabel()|escape}{if $item->written_off_on}, em {Content->date value=$item->written_off_on format='date'}{if $item->write_off_reason} ({$item->write_off_reason|escape}){/if}{/if}</dd>
            {if $item->location}<dt class="font-semibold">Localização</dt><dd>{$item->location|escape}</dd>{/if}
            {if $item->responsible}<dt class="font-semibold">Responsável</dt><dd>{$item->responsible|escape}</dd>{/if}
            {if $item->brand_model}<dt class="font-semibold">Marca e modelo</dt><dd>{$item->brand_model|escape}</dd>{/if}
            {if $item->serial_number}<dt class="font-semibold">N.º de série ou matrícula</dt><dd>{$item->serial_number|escape}</dd>{/if}
            {if $item->acquired_on}<dt class="font-semibold">Aquisição</dt><dd>{Content->date value=$item->acquired_on format='date'}{if $item->supplier}, {$item->supplier|escape}{/if}</dd>{/if}
            {if $item->acquisition_value !== null}<dt class="font-semibold">Valor de aquisição</dt><dd>{$item->acquisition_value|number_format:2:',':' '} €</dd>{/if}
            {if $item->legacy_code}<dt class="font-semibold">Código anterior</dt><dd>{$item->legacy_code|escape}</dd>{/if}
        </dl>
        {if $item->cover()}<div>{Images->img of=$item title=$item->name sizes='(min-width: 1280px) 600px, 100vw' class='w-full rounded'}</div>{/if}
    </div>
    {if $item->description}<div class="mt-24 max-w-prose text-m-regular">{Content->paragraphs text=$item->description}</div>{/if}
    {if $item->notes}<div class="mt-16 max-w-prose text-m-regular text-neutral-800">{Content->paragraphs text=$item->notes}</div>{/if}
    {include file='shared/_gallery.tpl' photos=$item->galleryPhotos() title=$item->name}

    <section aria-labelledby="inventory-history" class="mt-48">
        <div class="flex flex-wrap items-center justify-between gap-16">
            <h2 id="inventory-history" class="text-xl-bold">Histórico</h2>
            <a href="/gestao/inventario/{$item->id}/registos/novo" class="button button-secondary">Novo registo</a>
        </div>
        {if $events}
        <ul class="mt-16 flex flex-col gap-16 list-none">
            {foreach $events as $event}
            <li class="panel">
                <p class="text-m-semibold">{Content->date value=$event->happened_on format='date'} · {$event->kindLabel()|escape}{if $event->done_by} · {$event->done_by|escape}{/if}</p>
                <div class="mt-8 text-m-regular">{Content->paragraphs text=$event->description}</div>
                {if $event->next_due_on}<p class="mt-8 text-m-regular">Próxima: {Content->date value=$event->next_due_on format='date'}</p>{/if}
                <p class="mt-8 text-s-regular"><a href="/gestao/inventario/registos/{$event->id}/editar">Editar</a> · <a href="/gestao/inventario/registos/{$event->id}/apagar">Apagar</a></p>
            </li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Sem registos. Registe aqui as manutenções, as reparações, as inspeções e as mudanças de local.</p>
        {/if}
    </section>
</div>
{/block}
