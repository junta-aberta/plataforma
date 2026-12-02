{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{if $term}/gestao/orgaos/mandatos/{$term->id}{else}/gestao/orgaos{/if}">← {if $term}Mandato {$term->name|escape}{else}Órgãos{/if}</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $term}Editar mandato{else}Novo mandato{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Orgaos.OfficeTerm/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='name'}
                {Form->render field='starts_on'}
                {Form->render field='ends_on'}
                {if $can_copy}{Form->render field='copy_members'}{/if}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/orgaos" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
