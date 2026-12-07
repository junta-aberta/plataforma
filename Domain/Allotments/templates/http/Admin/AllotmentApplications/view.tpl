{block name='content'}
<div class="content">
    {include file='Admin/Inbox/_request_head.tpl'}

    <div class="inbox-request">
        <div class="inbox-request-main">
            <section class="admin-box" aria-labelledby="application-data">
                <h2 id="application-data" class="admin-box-title">Candidatura</h2>
                <div class="admin-box-body">
                    <dl class="admin-dl">
                        {if $garden}<dt>Horta</dt><dd><a href="/gestao/hortas/{$garden->id}">{$garden->name|escape}</a></dd>{/if}
                        <dt>Pessoa</dt>
                        <dd>{$application->name|escape}<br><a href="mailto:{$application->email|escape}">{$application->email|escape}</a>{if $application->phone}<br>{$application->phone|escape}{/if}</dd>
                        <dt>Morada</dt>
                        <dd>{$application->address|escape}</dd>
                        {if $application->motivation}<dt>Motivação</dt><dd>{Content->paragraphs text=$application->motivation}</dd>{/if}
                    </dl>
                </div>
            </section>

            {include file='Admin/Inbox/_history.tpl'}
        </div>

        <aside class="inbox-request-side" aria-label="Tratar do pedido">
            <section class="admin-box inbox-next-step" aria-labelledby="application-plot">
                <div class="inbox-next-step-head">
                    <h2 id="application-plot">Próximo passo</h2>
                </div>
                <div class="inbox-next-step-action">
                    {if $plot}
                    <p>{if $application->released_on}Teve o talhão {$plot->code|escape} de {Content->date value=$application->assigned_on format='date'} a {Content->date value=$application->released_on format='date'}.{else}Tem o talhão {$plot->code|escape} desde {Content->date value=$application->assigned_on format='date'}.{/if}</p>
                    {if !$application->released_on}
                    <form method="post" action="/gestao/hortas/candidaturas/{$application->id}/libertar" class="flex flex-col gap-8">
                        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                        <p id="application-release-help" class="admin-muted">Quando a pessoa deixa o talhão (desistiu, mudou de casa, não cumpriu as regras), liberte-o: fica livre para a próxima da lista.</p>
                        <button type="submit" class="button button-secondary button-block" aria-describedby="application-release-help">Libertar o talhão</button>
                    </form>
                    {/if}
                    {else}
                    <p>{if $position}Está em {$position}.º lugar na lista de espera.{else}Não está na lista de espera (o pedido foi fechado).{/if}</p>
                    {if $free_plots}
                    <form method="post" action="/gestao/hortas/candidaturas/{$application->id}/talhao" class="flex flex-col gap-12">
                        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                        <div class="field-group">
                            <label for="application-plot-id" class="field-label">Talhão livre</label>
                            <p id="application-plot-help" class="field-description">Atribuir conclui o pedido e envia um email à pessoa com o talhão.</p>
                            <select id="application-plot-id" name="plot_id" class="field field-select" aria-describedby="application-plot-help">
                                {foreach $free_plots as $free}
                                <option value="{$free->id}">{$free->code|escape}{if $free->area} — {$free->area} m²{/if}</option>
                                {/foreach}
                            </select>
                        </div>
                        <button type="submit" class="button button-block">Atribuir o talhão</button>
                    </form>
                    {else}
                    <p class="admin-muted">Não há talhões livres nesta horta.</p>
                    {/if}
                    {/if}
                </div>
            </section>

            {include file='Admin/Inbox/_follow_up.tpl'}
        </aside>
    </div>
</div>
{/block}
