{* A step of an online request in steps (Services\Service\RequestSteps): each
   step is its own page and a plain form (works without JavaScript); the
   title and the h1 say the step; the list of steps is not navigation (the
   person goes back with «Voltar» or changes a part from the review). *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <p class="text-s-regular"><a href="{$back_url|escape}">← {$back_label|escape}</a></p>
        <p class="mt-16 text-m-regular text-neutral-800">Pedir: {$service->title|escape}</p>
        <h1 class="mt-8 text-2xl-bold"><span class="request-step-count">Passo {$step_number} de {$steps|count}<span class="sr-only">:</span></span> {$steps[$step]|escape}</h1>

        <ol class="request-steps mt-24" aria-label="Passos do pedido">
            {foreach $step_items as $item}
            <li class="request-step request-step-{$item.state}"{if $item.state == 'current'} aria-current="step"{/if}>
                <span class="request-step-number" aria-hidden="true">{$item@iteration}</span>
                <span>{$item.title|escape}{if $item.state == 'done'}<span class="sr-only"> (preenchido)</span>{/if}</span>
            </li>
            {/foreach}
        </ol>
    </div>

    <div class="mt-32 max-w-prose">
        {if $step == 'dados'}
            {if $needs}
            <div class="request-needs">
                <h2 class="text-m-bold">Antes de começar, tenha à mão</h2>
                <ul class="mt-8 list-disc pl-24 text-m-regular">
                    {foreach $needs as $need}<li>{$need|escape}</li>{/foreach}
                </ul>
                <p class="mt-8 text-s-regular text-neutral-800">Os documentos juntam-se no último passo. O que escrever fica guardado enquanto avança e volta atrás.</p>
            </div>
            {/if}
            {if $service->checksIdentityInPerson()}
            <p class="mt-24 text-m-regular text-neutral-800">Para concluir o pedido, a junta confirma a sua identidade ao balcão.</p>
            {/if}
        {/if}

        {if $step == 'rever'}
            <p class="text-m-regular text-neutral-800">Confirme que está tudo certo antes de enviar. Pode alterar qualquer parte.</p>
            {foreach $summary as $part}
            <section class="request-review mt-32" aria-labelledby="rever-{$part@iteration}">
                <div class="request-review-head">
                    <h2 id="rever-{$part@iteration}" class="text-l-bold">{$part.title|escape}</h2>
                    <a href="/servicos/{$service->slug|escape}/pedir/{$part.step|escape}?rever=1">Alterar<span class="sr-only">: {$part.title|escape}</span></a>
                </div>
                <dl class="request-review-list">
                    {foreach $part.rows as $row}
                    <div>
                        <dt>{$row.label|escape}</dt>
                        <dd>{$row.value|escape}</dd>
                    </div>
                    {/foreach}
                </dl>
            </section>
            {/foreach}
        {else}
            <p class="{if $step == 'dados'}mt-24 {/if}text-m-regular text-neutral-800">Os campos com * são obrigatórios.</p>
        {/if}

        <div class="mt-32">
        {Form->open form='Services.ServiceRequest/Main'}
            <div class="flex flex-col gap-32">
                {if $step == 'dados'}
                <div class="flex flex-col gap-24">
                    {Form->field name='name'}
                    {if !$auth_user}{Form->field name='email'}{/if}
                    {Form->field name='phone'}
                </div>
                {elseif $step == 'pedido'}
                <div class="flex flex-col gap-24">
                    {foreach $field_names as $field_name}
                    {Form->field name=$field_name}
                    {/foreach}
                </div>
                {elseif $step == 'testemunhas'}
                <p class="text-m-regular text-neutral-800">{if $witness_names|count == 1}A testemunha vem{else}As testemunhas vêm{/if} à junta consigo, com o documento de identificação.{if $service->witnesses_registered} {if $witness_names|count == 1}Tem{else}Têm{/if} de estar {if $witness_names|count == 1}recenseada{else}recenseadas{/if} nesta freguesia.{/if}</p>
                {foreach $witness_names as $number => $names}
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">{if $witness_names|count == 1}Testemunha{else}Testemunha {$number}{/if}</legend>
                    {foreach $names as $field_name}
                    {Form->field name=$field_name}
                    {/foreach}
                </fieldset>
                {/foreach}
                {else}
                <div>
                    <h2 class="text-l-bold">Documentos</h2>
                    {if $service->requiredDocumentList()}
                    <p class="mt-8 text-m-regular text-neutral-800">Junte estes documentos (também os pode trazer ao balcão):</p>
                    <ul class="mt-8 list-disc pl-24 text-m-regular">
                        {foreach $service->requiredDocumentList() as $document}<li>{$document|escape}</li>{/foreach}
                    </ul>
                    {/if}
                    <div class="mt-16">{Form->field name='attachments'}</div>
                </div>
                <p class="text-s-regular text-neutral-800">Os dados do pedido só são vistos por quem o trata na junta e servem só para este pedido.</p>
                {/if}
                <div>
                    <button type="submit" class="button">{if $step == 'rever'}Enviar o pedido{elseif $to_review}Guardar e voltar a rever{else}Continuar{/if}</button>
                </div>
            </div>
        {Form->close}
        </div>
        {include file='shared/_streets_datalist.tpl'}
    </div>
</div>
{/block}
