{* Reporting an issue, one step per page (Issues\Service\ReportSteps): each
   step is a plain form (works without JavaScript); the title and the h1 say
   the step; the photos are on the review, so no file waits between pages. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <p class="text-s-regular"><a class="link-standalone" href="{$back_url|escape}">← {$back_label|escape}</a></p>
        <p class="mt-16 text-m-regular text-neutral-800">Reportar uma ocorrência</p>
        <h1 class="mt-8 text-2xl-bold"><span class="request-step-count">Passo {$step_number} de {$steps|count}<span class="sr-only">:</span></span> {$steps[$step]|escape}</h1>
        {include file='shared/_form_steps.tpl' steps_label='Passos da ocorrência'}
    </div>

    <div class="mt-32 max-w-prose">
        {if $step == 'onde'}
        <p class="text-m-regular text-neutral-800">Numa emergência, ligue 112. O que escrever fica guardado enquanto avança e volta atrás; as fotografias juntam-se no último passo.</p>
        {elseif $step == 'rever'}
        <p class="text-m-regular text-neutral-800">Confirme que está tudo certo antes de enviar. Pode alterar qualquer parte.</p>
        {foreach $summary as $part}
        <section class="request-review mt-32" aria-labelledby="rever-{$part@iteration}">
            <div class="request-review-head">
                <h2 id="rever-{$part@iteration}" class="text-l-bold">{$part.title|escape}</h2>
                {if $part.url}<a href="{$part.url|escape}">Alterar<span class="sr-only">: {$part.title|escape}</span></a>{/if}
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
        {/if}
        {if $step != 'rever'}
        <p class="{if $step == 'onde'}mt-8 {/if}text-m-regular text-neutral-800">Os campos com * são obrigatórios.</p>
        {/if}

        <div class="mt-32">
        {Form->open form='Issues.Issue/Report'}
            <div class="form-fields">
                {if $step == 'onde'}
                    {* Shown by junta-aberta.js only when the browser has geolocation. *}
                    {capture name='geolocation'}
                        <div data-geolocation hidden>
                            <button type="button" class="button button-secondary" data-geolocation-button>Usar a minha localização</button>
                            <p class="mt-8 text-s-regular text-neutral-800" data-geolocation-status role="status" aria-live="polite"></p>
                        </div>
                    {/capture}
                    {* With the freguesia's map: the phone's location and the
                       pin come first, and write the nearest street in the
                       address; without it (or without JavaScript), the address
                       and then the phone's location. *}
                    {if $street_map}
                    {$smarty.capture.geolocation nofilter}
                    {include file='shared/_street_map.tpl'}
                    {/if}
                    {Form->field name='address'}
                    {Form->field name='landmark'}
                    {Form->field name='latitude'}
                    {Form->field name='longitude'}
                    {Form->field name='location_accuracy'}
                    {if !$street_map}
                    {$smarty.capture.geolocation nofilter}
                    {/if}
                {elseif $step == 'problema'}
                    {Form->field name='category'}
                    {Form->field name='description'}
                {elseif $step == 'contacto'}
                    {Form->field name='reporter_name'}
                    {Form->field name='reporter_email'}
                    <p class="text-s-regular text-neutral-800">Os seus dados só são usados pela junta para tratar a ocorrência e para lhe responder.</p>
                {else}
                    {Form->field name='photos'}
                    <p class="text-s-regular text-neutral-800">Os seus dados só são usados pela junta para tratar a ocorrência e para lhe responder.</p>
                {/if}
                <div>
                    <button type="submit" class="button">{if $step == 'rever'}Enviar a ocorrência{elseif $to_review}Guardar e voltar a rever{else}Continuar{/if}</button>
                </div>
            </div>
        {Form->close}
        </div>
        {if $step == 'onde'}{include file='shared/_streets_datalist.tpl'}{/if}
    </div>
</div>
{/block}
