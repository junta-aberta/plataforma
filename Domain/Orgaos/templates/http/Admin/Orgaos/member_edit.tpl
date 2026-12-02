{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/orgaos/mandatos/{$term->id}">← Mandato {$term->name|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $member}{$member->name|escape}{else}Novo membro{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Orgaos.OrgaoMember/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='orgao'}
                {Form->render field='name'}
                {Form->render field='role'}
                {Form->render field='party'}
                {Form->render field='responsibilities'}
                {Form->render field='position'}
                <div class="field-group">
                    <label for="member-photo" class="field-label">Fotografia</label>
                    <p id="member-photo-description" class="field-description">Opcional. JPG, PNG ou WebP, até 3 MB, de preferência na vertical.{if $member && $member->photo_path} Escolha outra só para a substituir.{/if}</p>
                    {if $member && $member->photo_path}<img src="/{$member->photo_path|escape}" alt="Fotografia atual" class="mt-8 w-80 h-96 object-cover rounded">{/if}
                    <input type="file" id="member-photo" name="photo[]" accept="{$photo_accept|escape}" class="field-file" aria-describedby="member-photo-description member-photo-error"{if $photo_error} aria-invalid="true"{/if}>
                    <p id="member-photo-error" class="field-error">{if $photo_error}{$photo_error|escape}{/if}</p>
                </div>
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
