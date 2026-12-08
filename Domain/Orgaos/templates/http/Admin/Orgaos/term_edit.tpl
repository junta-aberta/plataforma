{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="{if $term}/gestao/orgaos/mandatos/{$term->id}{else}/gestao/orgaos{/if}">← {if $term}Mandato {$term->name|escape}{else}Órgãos{/if}</a></p>
    <h1 class="admin-page-title">{if $term}Editar mandato{else}Novo mandato{/if}</h1>
    <div class="mt-24">
        {Form->open form='Orgaos.OfficeTerm/Main'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                {Form->field name='name'}
                {Form->field name='starts_on'}
                {Form->field name='ends_on'}
                {if $can_copy}{Form->field name='copy_members'}{/if}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/orgaos" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
