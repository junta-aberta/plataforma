{block name='content'}
<div class="content py-48">
    <p class="text-s-regular print:hidden"><a href="/gestao/inventario/{$item->id}">← {$item->name|escape}</a></p>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800 print:hidden">Imprima esta página (no browser: Imprimir, ou Ctrl+P) e cole a etiqueta no bem. Com o telemóvel, o código QR abre a ficha do bem na gestão (só para quem tem conta de gestão).</p>
    <div class="mt-32 inline-flex items-center gap-24 border-2 border-neutral-900 rounded p-24">
        <img src="{$qr_code}" alt="Código QR da ficha do bem n.º {$item->reference()}" width="160" height="160">
        <div>
            <p class="text-s-regular">{$tenant->name|escape}</p>
            <p class="mt-8 text-2xl-bold">N.º {$item->reference()}</p>
            <p class="mt-8 text-m-regular">{$item->name|escape}</p>
        </div>
    </div>
</div>
{/block}
