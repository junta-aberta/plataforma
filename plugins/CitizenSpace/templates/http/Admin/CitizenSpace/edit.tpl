{* The Espaço Cidadão of the junta: where it is and the contacts, the
   hours (a page of their own; empty, those of the junta), the services
   of the catalogue it offers (a group of checkboxes per entity,
   each in a section of the accordion, with how many are checked), other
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
                <div class="accordion-group" data-accordion-group data-accordion-open-all="Abrir todas as áreas" data-accordion-close-all="Fechar todas as áreas">
                    {foreach $entities as $entity_key => $catalogue_entity}
                    {$checked = $entity->get("services_`$entity_key`")|@count}
                    <section aria-labelledby="entidade-{$entity_key|escape}" class="accordion">
                        <h3 id="entidade-{$entity_key|escape}" class="accordion-heading">{$catalogue_entity.label|escape} <span class="accordion-count"><span data-accordion-checked>{$checked}</span> de {$catalogue_entity.services|@count} marcados</span></h3>
                        <div id="entidade-{$entity_key|escape}-servicos" class="accordion-panel">
                            <div>{Form->field name="services_`$entity_key`"}</div>
                        </div>
                    </section>
                    {/foreach}
                </div>
                <div class="admin-form-fields mt-32">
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
