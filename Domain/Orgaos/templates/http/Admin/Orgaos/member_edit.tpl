{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/orgaos/mandatos/{$term->id}">← Mandato {$term->name|escape}</a></p>
    <h1 class="admin-page-title">{if $member}{$member->name|escape}{else}Novo membro{/if}</h1>
    <div class="mt-24">
        {Form->open form='Orgaos.OrgaoMember/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='orgao'}
                {Form->render field='name'}
                {Form->render field='role'}
                {Form->render field='party'}
                {Form->render field='responsibilities'}
                {Form->render field='position'}
                {Form->render field='photo'}
                {if $member && $member->photo_path}{Form->render field='remove_photo'}{/if}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/orgaos/mandatos/{$term->id}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
