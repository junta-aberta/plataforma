{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Farmácias de serviço</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar farmácia{else}Nova farmácia{/if}</h1>
    {if $entity->id}<p class="mt-8 max-w-prose text-m-regular"><a href="{$content_url}/{$entity->id}/horario">Horário fora dos turnos</a></p>{/if}
    <div class="mt-24">
        {Form->open form='Pharmacies.Pharmacy/Main'}
            <div class="admin-form-fields">
                {Form->field name='name'}
                {Form->field name='short_name'}
                {Form->field name='address'}
                {Form->field name='freguesia'}
                {Form->field name='latitude'}
                {Form->field name='longitude'}
                {Form->field name='phone'}
                {Form->field name='night_note'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
