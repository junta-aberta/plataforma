{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{if $entity->id}/gestao/inventario/{$entity->id}{else}/gestao/inventario{/if}">← {if $entity->id}{$entity->name|escape}{else}Inventário{/if}</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar bem n.º {$entity->reference()}{else}Novo bem{/if}</h1>
    <div class="mt-24">
        {Form->open form='Inventory.InventoryItem/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='name'}
                {Form->field name='category'}
                {Form->field name='status'}
                {Form->field name='location'}
                {Form->field name='responsible'}
                {Form->field name='description'}
                {include file='Admin/shared/_image_field.tpl'}
                {Form->field name='brand_model'}
                {Form->field name='serial_number'}
                {Form->field name='acquired_on'}
                {Form->field name='supplier'}
                {Form->field name='acquisition_value'}
                {Form->field name='legacy_code'}
                {Form->field name='written_off_on'}
                {Form->field name='write_off_reason'}
                {Form->field name='notes'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/inventario" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
