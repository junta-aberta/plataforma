{block name='content'}
<div class="content">
    {include file='Admin/Inbox/_request_head.tpl'}

    <div class="inbox-request">
        <div class="inbox-request-main">
            <section class="admin-box" aria-labelledby="application-data">
                <h2 id="application-data" class="admin-box-title">Candidatura</h2>
                <div class="admin-box-body">
                    <dl class="admin-dl">
                        {if $market}<dt>Feira</dt><dd><a href="/gestao/feiras/{$market->id}">{$market->name|escape}</a></dd>{/if}
                        <dt>Feirante</dt>
                        <dd>{$application->name|escape}{if $application->business_name}<br>{$application->business_name|escape}{/if}<br><a href="mailto:{$application->email|escape}">{$application->email|escape}</a>{if $application->phone}<br>{$application->phone|escape}{/if}</dd>
                        {if $application->tax_number}<dt>NIF</dt><dd>{$application->tax_number|escape}</dd>{/if}
                        <dt>O que vende</dt>
                        <dd>{$application->productLabel()|escape}</dd>
                        {if $application->description}<dt>Descrição</dt><dd>{Content->paragraphs text=$application->description}</dd>{/if}
                    </dl>
                </div>
            </section>

            {include file='Admin/Inbox/_history.tpl'}
        </div>

        <aside class="inbox-request-side" aria-label="Tratar do pedido">
            <section class="admin-box inbox-next-step" aria-labelledby="application-stall">
                <div class="inbox-next-step-head">
                    <h2 id="application-stall">Próximo passo</h2>
                </div>
                <div class="inbox-next-step-action">
                    {if $stalls}
                    <form method="post" action="/gestao/feiras/candidaturas/{$application->id}/banca" class="flex flex-col gap-12">
                        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                        <div class="field-group">
                            <label for="application-stall-id" class="field-label">Banca</label>
                            <p id="application-stall-help" class="field-description">Atribuir uma banca aceita a candidatura: fica concluída e o feirante recebe um email com a banca.</p>
                            <select id="application-stall-id" name="stall_id" class="field field-select" aria-describedby="application-stall-help">
                                <option value="">Sem banca</option>
                                {foreach $stalls as $stall}
                                <option value="{$stall->id}"{if $application->stall_id == $stall->id} selected{/if}{if isset($taken_stalls[$stall->id])} disabled{/if}>{$stall->code|escape}{if $stall->description} — {$stall->description|escape}{/if}{if isset($taken_stalls[$stall->id])} (ocupada){/if}</option>
                                {/foreach}
                            </select>
                        </div>
                        <button type="submit" class="button button-block">Guardar a banca</button>
                    </form>
                    {else}
                    <p class="admin-muted">Esta feira ainda não tem bancas.{if $market} <a href="/gestao/feiras/{$market->id}/bancas/novas">Acrescentar bancas</a>{/if}</p>
                    {/if}
                </div>
            </section>

            {include file='Admin/Inbox/_follow_up.tpl'}
        </aside>
    </div>
</div>
{/block}
