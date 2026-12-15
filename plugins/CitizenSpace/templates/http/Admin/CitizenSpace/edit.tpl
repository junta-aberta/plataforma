{* The Espaço Cidadão of the junta: where it is and the contacts, the
   hours (a page of their own; empty, those of the junta), the services
   of the catalogue it offers (a group of checkboxes per entity), other
   services, the counters next to it, the note and the publication. *}
{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Espaço Cidadão</h1>
    {include file='shared/_flash.tpl'}
    <p class="mt-8 max-w-prose text-m-regular">A página do Espaço Cidadão da junta: onde fica, quando abre e que serviços do Estado lá se tratam. A lista dos serviços é a mesma para todas as juntas e é mantida pela plataforma; marque só os que o seu Espaço Cidadão faz.</p>
    {if $entity->id}
    <p class="mt-8 text-s-regular">
        {if $entity->published}<a href="/espaco-cidadao">Ver no site</a> · {/if}<a href="/gestao/espaco-cidadao/horario">Horário</a>: {if $own_hours}próprio{else}o da junta{/if}
    </p>
    {/if}
    <div class="mt-24">
        {Form->open form='CitizenSpace.CitizenSpace/Main'}
            <div class="admin-form-fields">
                {Form->field name='place'}
                {Form->field name='address'}
                {Form->field name='phone'}
                {Form->field name='email'}
            </div>
            <fieldset class="mt-32">
                <legend class="text-l-bold">Serviços do Estado que o seu Espaço Cidadão faz</legend>
                <div class="admin-form-fields mt-16">
                    {foreach $entities as $entity_key => $catalogue_entity}
                    {Form->field name="services_`$entity_key`"}
                    {/foreach}
                    {Form->field name='other_services'}
                </div>
            </fieldset>
            <div class="admin-form-fields mt-32">
                {Form->field name='counters'}
                {Form->field name='notes'}
                {Form->field name='published'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
