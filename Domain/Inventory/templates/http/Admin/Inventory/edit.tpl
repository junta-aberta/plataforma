{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{if $entity->id}/gestao/inventario/{$entity->id}{else}/gestao/inventario{/if}">← {if $entity->id}{$entity->name|escape}{else}Inventário{/if}</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar bem n.º {$entity->reference()}{else}Novo bem{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Inventory.InventoryItem/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='name'}
                {Form->render field='category'}
                {Form->render field='status'}
                {Form->render field='location'}
                {Form->render field='responsible'}
                {Form->render field='description'}
                {include file='Admin/shared/_image_field.tpl'}
                {Form->render field='brand_model'}
                {Form->render field='serial_number'}
                {Form->render field='acquired_on'}
                {Form->render field='supplier'}
                {Form->render field='acquisition_value'}
                {Form->render field='legacy_code'}
                {Form->render field='written_off_on'}
                {Form->render field='write_off_reason'}
                {Form->render field='notes'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/inventario" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
