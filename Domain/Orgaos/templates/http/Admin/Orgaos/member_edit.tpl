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
                {$currentPhoto = ''}{if $member && $member->photo_path}{$currentPhoto = $member->photo_path}{/if}
                {include file='Admin/shared/_file_chooser.tpl' fc_id='member-photo' fc_name='photo[]' fc_accept=$photo_accept fc_label='Fotografia (opcional)' fc_icon='image' fc_choose='Escolher fotografia' fc_choose_other='Escolher outra fotografia' fc_hint='JPG, PNG ou WebP, até 3 MB, de preferência na vertical.' fc_error=$photo_error fc_current_image=$currentPhoto fc_current_alt='Fotografia atual'}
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
