{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Cortes de luz, água e outros</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Os cortes programados que afetam a freguesia, publicados pela junta a partir dos avisos das entidades. As avarias não se preveem: para essas, contacte a entidade.</p>
        {include file='shared/_flash.tpl'}
    </div>

    {if $outages}
    <ul class="mt-32 item-list max-w-prose">
        {foreach $outages as $outage}
        <li id="corte-{$outage->id}" class="panel">
            <h2 class="text-l-bold">{$outage->kindLabel()|escape}</h2>
            <p class="mt-8 text-m-semibold"><time datetime="{Content->isoDate value=$outage->starts_at}">{Content->period start=$outage->starts_at end=$outage->ends_at}</time></p>
            {$areaLines = $outage->areaLines()}
            {if $areaLines|count > 1}
            <p class="mt-8 text-m-semibold">Zonas afetadas:</p>
            <ul class="mt-4 list-disc pl-24 text-m-regular">
                {foreach $areaLines as $areaLine}<li>{$areaLine|escape}</li>{/foreach}
            </ul>
            {else}
            <p class="mt-8 text-m-regular"><span class="font-semibold">Zonas afetadas:</span> {$outage->areaText()|escape}</p>
            {/if}
            {if $outage->operator}<p class="mt-8 text-m-regular"><span class="font-semibold">Entidade:</span> {if $outage->source_url}<a href="{$outage->source_url|escape}" rel="noopener">{$outage->operator|escape}</a>{else}{$outage->operator|escape}{/if}</p>{/if}
            {if $outage->notes}<div class="mt-8 text-m-regular">{Content->paragraphs text=$outage->notes}</div>{/if}
            {if $outage->source == 'eredes'}
            <p class="mt-8 text-s-regular text-neutral-800">A E-REDES indica os cortes por código postal: uma rua da lista pode não ficar toda sem luz, e as datas podem mudar. Confirme o seu código postal na <a href="{$outage->source_url|escape}" rel="noopener">página da E-REDES</a>. Fonte: E-REDES, Portal de Dados Abertos (CC BY 4.0).</p>
            {/if}
        </li>
        {/foreach}
    </ul>
    {else}
    <p class="mt-32 panel max-w-prose text-m-semibold">Sem cortes previstos.</p>
    {/if}

    <section aria-labelledby="outages-subscribe" class="mt-48 max-w-prose">
        <h2 id="outages-subscribe" class="text-xl-bold">Receber os avisos por email</h2>
        <p class="mt-8 text-m-regular text-neutral-800">Quando a junta publicar um corte, recebe um email. Pode cancelar a qualquer momento, no link de cada email.</p>
        <div class="mt-16">
            {Form->open form='Outages.OutageSubscription/Main'}
                <div class="flex flex-col gap-24">
                    {Form->field name='email'}
                    <div><button type="submit" class="button">Inscrever</button></div>
                </div>
            {Form->close}
        </div>
    </section>
</div>
{/block}
