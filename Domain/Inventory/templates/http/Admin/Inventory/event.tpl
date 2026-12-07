{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/inventario/{$item->id}">← {$item->name|escape}</a></p>
    <h1 class="admin-page-title">{$heading|escape}</h1>
    <div class="mt-24">
        {Form->open form='Inventory.InventoryEvent/Main'}
            <div class="admin-form-fields">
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
