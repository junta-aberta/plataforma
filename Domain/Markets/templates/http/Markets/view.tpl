{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/feiras">← Feiras e mercados</a></p>
    <div class="mt-16 max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">{$market->name|escape}</h1>
        <p class="mt-8 text-l-regular text-neutral-800">{$market->summary|escape}</p>

        <dl class="mt-24 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
            {if $market->schedule}<dt class="font-semibold">Quando</dt><dd>{$market->schedule|escape}</dd>{/if}
            {if $market->place}<dt class="font-semibold">Onde</dt><dd>{$market->place|escape}</dd>{/if}
            {if $market->fee}<dt class="font-semibold">Taxa por banca</dt><dd>{$market->fee|escape}</dd>{/if}
        </dl>

        {if $market->description}
        <div class="mt-24 text-m-regular">{Content->paragraphs text=$market->description}</div>
        {/if}

        <section aria-labelledby="market-dates" class="mt-32">
            <h2 id="market-dates" class="text-xl-bold">Próximas datas</h2>
            {if $dates}
            <ul class="mt-16 flex flex-col gap-8 list-none text-m-regular">
                {foreach $dates as $date}
                <li><time datetime="{Content->isoDate value=$date->starts_at}">{Content->period start=$date->starts_at end=$date->ends_at}</time>{if $date->notes} — {$date->notes|escape}{/if}</li>
                {/foreach}
            </ul>
            {else}
            <p class="mt-8 text-m-regular text-neutral-800">Ainda não há datas marcadas.</p>
            {/if}
        </section>

        {if $accepts_applications}
        <section aria-labelledby="market-apply" class="mt-48">
            <h2 id="market-apply" class="text-xl-bold">Candidatar-se a uma banca</h2>
            <p class="mt-8 text-m-regular text-neutral-800">Para vender nesta feira. A candidatura chega à junta depois de a confirmar no email que lhe enviamos; a resposta, e a banca, vêm por email.{if $market->applications_until} Candidaturas até {Content->date value=$market->applications_until format='date'}.{/if}</p>
            <div class="mt-24">
                {Form->open form='Markets.MarketApplication/Main'}
                    <div class="flex flex-col gap-24">
                        {Form->render field='form_error'}
                        {Form->render field='name'}
                        {Form->render field='business_name'}
                        {Form->render field='email'}
                        {Form->render field='phone'}
                        {Form->render field='tax_number'}
                        {Form->render field='product'}
                        {Form->render field='description'}
                        <p class="text-s-regular text-neutral-800">Os seus dados só são usados pela junta para decidir a candidatura e falar consigo sobre a feira.</p>
                        <div>
                            <button type="submit" class="button">Enviar candidatura</button>
                        </div>
                    </div>
                {Form->close}
            </div>
        </section>
        {/if}
    </div>
</div>
{/block}
