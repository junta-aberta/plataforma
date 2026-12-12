{* A place of interest: the text, where it is (the map of the freguesia,
   whose pin fills the latitude and the longitude; without the map or without
   JavaScript, they are typed or pasted), the visit, the contacts, the photos
   (the cover, the order, the description of each) and the publication. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Locais de interesse</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar local{else}Novo local{/if}</h1>
    {include file='shared/_flash.tpl'}
    {if $entity->id && $entity->published}<p class="mt-8 text-s-regular"><a href="{$entity->url()|escape}">Ver no site</a></p>{/if}
    <div class="mt-24">
        {Form->open form='Places.Place/Main'}
            <div class="admin-form-fields">
                {Form->field name='name'}
                {Form->field name='category'}
                {Form->field name='summary'}
                {Form->field name='description'}
                {include file='Admin/shared/_photos_field.tpl'}
            </div>
            <fieldset class="mt-32">
                <legend class="text-l-bold">Onde fica</legend>
                <div class="admin-form-fields mt-16">
                    {Form->field name='address'}
                    {Form->field name='latitude'}
                    {Form->field name='longitude'}
                    {Form->field name='location_accuracy'}
                    {if $street_map|default:null}
                    <div>{include file='shared/_street_map.tpl' map_title='Marque o local no mapa' map_help='Arraste o marcador até ao local, ou toque nele: a latitude e a longitude ficam escritas. A rua mais próxima fica no campo «Morada ou indicação» se ele estiver vazio.' address_label='Morada ou indicação'}</div>
                    {/if}
                </div>
            </fieldset>
            <fieldset class="mt-32">
                <legend class="text-l-bold">Para quem visita</legend>
                <div class="admin-form-fields mt-16">
                    {Form->field name='visiting'}
                    {Form->field name='accessibility'}
                    {Form->field name='facilities'}
                    {Form->field name='phone'}
                    {Form->field name='email'}
                    {Form->field name='website'}
                </div>
            </fieldset>
            <div class="admin-form-fields mt-32">
                {Form->field name='position'}
                {Form->field name='published'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
