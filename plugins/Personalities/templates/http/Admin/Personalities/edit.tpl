{* A personality: who they were (the name, the area, the years, the line on
   the card), the consent of a living person, the photo with its origin, the
   biography and the publication. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{$content_url}">← Personalidades</a></p>
    <h1 class="admin-page-title">{if $entity->id}Editar personalidade{else}Nova personalidade{/if}</h1>
    {include file='shared/_flash.tpl'}
    {if $entity->id && $entity->published && (!$entity->isLiving() || $entity->living_consent)}<p class="mt-8 text-s-regular"><a href="{$entity->url()|escape}">Ver no site</a></p>{/if}
    <div class="mt-24">
        {Form->open form='Personalities.Personality/Main'}
            <div class="admin-form-fields">
                {Form->field name='name'}
                {Form->field name='kind'}
                {Form->field name='born_year'}
                {Form->field name='died_year'}
                <div>
                    <p class="field-description">Uma pessoa viva (sem ano da morte) só aparece no site com o consentimento dela.</p>
                    {Form->field name='living_consent'}
                </div>
                {Form->field name='summary'}
                {Form->field name='photos'}
                {Form->field name='photo_credit'}
                {Form->field name='biography'}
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
