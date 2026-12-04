{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/inventario/{$item->id}">← {$item->name|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">{$heading|escape}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Inventory.InventoryEvent/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='kind'}
                {Form->render field='happened_on'}
                {Form->render field='description'}
                {Form->render field='done_by'}
                {Form->render field='next_due_on'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/inventario/{$item->id}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
