{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{if $market}/gestao/feiras/{$market->id}{else}/gestao/pedidos?tipo=feiras{/if}">← {if $market}{$market->name|escape}{else}Pedidos{/if}</a></p>
    <h1 class="mt-16 text-2xl-bold">Candidatura n.º {$application->number}: {$application->name|escape}</h1>
    {include file='shared/_flash.tpl'}

    <div class="mt-32 grid gap-48 xl:grid-cols-2">
        <div>
            <section aria-labelledby="application-data">
                <h2 id="application-data" class="text-l-bold">Candidatura</h2>
                <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                    {if $market}<dt class="font-semibold">Feira</dt><dd>{$market->name|escape}</dd>{/if}
                    <dt class="font-semibold">Feirante</dt>
                    <dd>{$application->name|escape}{if $application->business_name}<br>{$application->business_name|escape}{/if}<br><a href="mailto:{$application->email|escape}">{$application->email|escape}</a>{if $application->phone}<br>{$application->phone|escape}{/if}</dd>
                    {if $application->tax_number}<dt class="font-semibold">NIF</dt><dd>{$application->tax_number|escape}</dd>{/if}
                    <dt class="font-semibold">O que vende</dt>
                    <dd>{$application->productLabel()|escape}</dd>
                    <dt class="font-semibold">Recebida</dt>
                    <dd>{Content->date value=$application->confirmed_at format='datetime'}</dd>
                </dl>
                <div class="mt-24 text-m-regular">{Content->paragraphs text=$application->description}</div>
            </section>

            <section aria-labelledby="application-stall" class="mt-32">
                <h2 id="application-stall" class="text-l-bold">Banca</h2>
                {if $stalls}
                <p class="mt-8 text-m-regular text-neutral-800">Atribuir uma banca aceita a candidatura: fica concluída e o feirante recebe um email com a banca.</p>
                <form method="post" action="/gestao/feiras/candidaturas/{$application->id}/banca" class="mt-16 flex flex-wrap items-end gap-16">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <div class="field-group">
                        <label for="application-stall-id" class="field-label">Banca</label>
                        <select id="application-stall-id" name="stall_id" class="field">
                            <option value="">Sem banca</option>
                            {foreach $stalls as $stall}
                            <option value="{$stall->id}"{if $application->stall_id == $stall->id} selected{/if}{if isset($taken_stalls[$stall->id])} disabled{/if}>{$stall->code|escape}{if $stall->description} — {$stall->description|escape}{/if}{if isset($taken_stalls[$stall->id])} (ocupada){/if}</option>
                            {/foreach}
                        </select>
                    </div>
                    <button type="submit" class="button">Guardar a banca</button>
                </form>
                {else}
                <p class="mt-8 text-m-regular text-neutral-800">Esta feira ainda não tem bancas. {if $market}<a href="/gestao/feiras/{$market->id}/bancas/novas">Acrescentar bancas</a>{/if}</p>
                {/if}
            </section>
        </div>

        {include file='Admin/Inbox/_follow_up.tpl'}
    </div>
</div>
{/block}
