{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/servicos/{$service->slug|escape}">← {$service->title|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">Pedir: {$service->title|escape}</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os campos com * são obrigatórios.{if $service->checksIdentityInPerson()} Para concluir o pedido, a junta confirma a sua identidade ao balcão.{/if}</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Services.ServiceRequest/Main'}
            <div class="flex flex-col gap-32">
                {Form->render field='form_error'}
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Os seus dados</legend>
                    {Form->render field='name'}
                    {if !$auth_user}{Form->render field='email'}{/if}
                    {Form->render field='phone'}
                </fieldset>

                {if $field_names}
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Pedido</legend>
                    {foreach $field_names as $field_name}
                    {Form->render field=$field_name}
                    {/foreach}
                </fieldset>
                {/if}

                {foreach $witness_names as $number => $names}
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Testemunha {$number}</legend>
                    {if $number == 1}<p class="text-s-regular text-neutral-800">As testemunhas vêm à junta consigo, com o documento de identificação.{if $service->witnesses_registered} Têm de estar recenseadas nesta freguesia.{/if}</p>{/if}
                    {foreach $names as $field_name}
                    {Form->render field=$field_name}
                    {/foreach}
                </fieldset>
                {/foreach}

                {Form->render field='attachments'}

                <p class="text-s-regular text-neutral-800">Os dados do pedido só são vistos por quem o trata na junta e servem só para este pedido.</p>
                <div>
                    <button type="submit" class="button">Enviar o pedido</button>
                </div>
            </div>
        {Form->close}
        {include file='shared/_streets_datalist.tpl'}
    </div>
</div>
{/block}
