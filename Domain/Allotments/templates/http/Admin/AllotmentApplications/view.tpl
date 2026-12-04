{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{if $garden}/gestao/hortas/{$garden->id}{else}/gestao/pedidos?tipo=hortas{/if}">← {if $garden}{$garden->name|escape}{else}Pedidos{/if}</a></p>
    <h1 class="mt-16 text-2xl-bold">Candidatura n.º {$application->number}: {$application->name|escape}</h1>
    {include file='shared/_flash.tpl'}

    <div class="mt-32 grid gap-48 xl:grid-cols-2">
        <div>
            <section aria-labelledby="application-data">
                <h2 id="application-data" class="text-l-bold">Candidatura</h2>
                <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                    {if $garden}<dt class="font-semibold">Horta</dt><dd>{$garden->name|escape}</dd>{/if}
                    <dt class="font-semibold">Pessoa</dt>
                    <dd>{$application->name|escape}<br><a href="mailto:{$application->email|escape}">{$application->email|escape}</a>{if $application->phone}<br>{$application->phone|escape}{/if}</dd>
                    <dt class="font-semibold">Morada</dt>
                    <dd>{$application->address|escape}</dd>
                    <dt class="font-semibold">Recebida</dt>
                    <dd>{Content->date value=$application->confirmed_at format='datetime'}</dd>
                </dl>
                {if $application->motivation}<div class="mt-24 text-m-regular">{Content->paragraphs text=$application->motivation}</div>{/if}
            </section>

            <section aria-labelledby="application-plot" class="mt-32">
                <h2 id="application-plot" class="text-l-bold">Talhão</h2>
                {if $plot}
                <p class="mt-8 text-m-regular">{if $application->released_on}Teve o talhão {$plot->code|escape} de {Content->date value=$application->assigned_on format='date'} a {Content->date value=$application->released_on format='date'}.{else}Tem o talhão {$plot->code|escape} desde {Content->date value=$application->assigned_on format='date'}.{/if}</p>
                {if !$application->released_on}
                <form method="post" action="/gestao/hortas/candidaturas/{$application->id}/libertar" class="mt-16">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <p class="text-s-regular text-neutral-800">Quando a pessoa deixa o talhão (desistiu, mudou de casa, não cumpriu as regras), liberte-o: fica livre para a próxima da lista.</p>
                    <button type="submit" class="mt-8 button button-secondary">Libertar o talhão</button>
                </form>
                {/if}
                {else}
                <p class="mt-8 text-m-regular">{if $position}Está em {$position}.º lugar na lista de espera.{else}Não está na lista de espera (o pedido foi fechado).{/if}</p>
                {if $free_plots}
                <form method="post" action="/gestao/hortas/candidaturas/{$application->id}/talhao" class="mt-16 flex flex-wrap items-end gap-16">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <div class="field-group">
                        <label for="application-plot-id" class="field-label">Talhão livre</label>
                        <select id="application-plot-id" name="plot_id" class="field">
                            {foreach $free_plots as $free}
                            <option value="{$free->id}">{$free->code|escape}{if $free->area} — {$free->area} m²{/if}</option>
                            {/foreach}
                        </select>
                    </div>
                    <button type="submit" class="button">Atribuir</button>
                </form>
                <p class="mt-8 text-s-regular text-neutral-800">Atribuir conclui o pedido e envia um email à pessoa com o talhão.</p>
                {else}
                <p class="mt-8 text-m-regular text-neutral-800">Não há talhões livres nesta horta.</p>
                {/if}
                {/if}
            </section>
        </div>

        {include file='Admin/Inbox/_follow_up.tpl'}
    </div>
</div>
{/block}
