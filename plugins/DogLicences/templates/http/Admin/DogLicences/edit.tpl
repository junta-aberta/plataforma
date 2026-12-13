{* A dog licence: new or existing (its number, validity, where it came from
   and the SIAC record). *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/licencas-caes">← Licenças de canídeos</a></p>
    <h1 class="admin-page-title">{if $entity->id}Licença {$entity->code()|escape} · {$entity->dog_name|escape}{else}Nova licença{/if}</h1>
    {include file='shared/_flash.tpl'}
    {if $entity->id}
    <div class="mt-16 flex flex-col gap-8 text-m-regular">
        <p>Válida de {Content->date value=$entity->valid_from format='date'} a {Content->date value=$entity->valid_until format='date'}{if $entity->isExpired($today)} <strong class="text-danger-700">(caducada)</strong>{/if}.{if $entity->feeLabel()} Taxa: {$entity->feeLabel()|escape}.{/if}</p>
        {if $entity->source_reference}<p>Criada pelo {$entity->source_reference|escape} do serviço «Licença de canídeo».</p>{/if}
        {if $entity->reminder_sent_at}<p>Lembrete enviado a {Content->date value=$entity->reminder_sent_at format='date'}.</p>{/if}
        {if !$entity->siac_recorded_on}
        <form method="post" action="/gestao/licencas-caes/{$entity->id}/averbar" class="flex flex-wrap items-center gap-16">
            <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
            <input type="hidden" name="back" value="licence">
            <span>Por averbar no SIAC.</span>
            <button type="submit" class="button">Averbada hoje</button>
        </form>
        {/if}
    </div>
    {/if}
    <div class="mt-24">
        {Form->open form='DogLicences.DogLicence/Main'}
            <div class="admin-form-fields">
                {Form->field name='kind'}
                {Form->field name='previous_number'}
                {Form->field name='name'}
                {Form->field name='email'}
                {Form->field name='phone'}
                {Form->field name='dog_name'}
                {Form->field name='transponder'}
                {Form->field name='breed'}
                {Form->field name='category'}
                {Form->field name='insurance'}
                {Form->field name='fee'}
                {Form->field name='exemption'}
                {Form->field name='valid_from'}
                {Form->field name='siac_recorded_on'}
                {Form->field name='notes'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">{if $entity->id}Guardar{else}Registar{/if}</button>
                    {if $entity->id}<a href="/gestao/licencas-caes/{$entity->id}/apagar" class="button button-secondary">Apagar</a>{/if}
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
