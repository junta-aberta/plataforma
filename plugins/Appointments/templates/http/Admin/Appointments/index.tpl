{* Appointments, management: the agenda of a day (previous and next day),
   each appointment with its state and what to do (plain POST forms with the
   token), the booking at the desk and the settings. *}
{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Marcações de atendimento</h1>
        <a href="/gestao/marcacoes/nova?dia={$date|escape:'url'}" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova marcação</a>
    </div>
    {include file='shared/_flash.tpl'}
    <nav aria-label="Dias" class="mt-16 flex flex-wrap items-center gap-16 text-m-regular">
        <a href="/gestao/marcacoes?dia={$previous|escape:'url'}">← Dia anterior</a>
        <h2 class="text-l-bold">{if $is_today}Hoje, {/if}{$date_label|escape}</h2>
        <a href="/gestao/marcacoes?dia={$next|escape:'url'}">Dia seguinte →</a>
        {if !$is_today}<a href="/gestao/marcacoes">Hoje</a>{/if}
    </nav>
    <p class="mt-8 text-s-regular text-neutral-800">{if $ranges}Horário: {$ranges|escape}. {$free_count} {if $free_count === 1}hora livre{else}horas livres{/if}.{else}A junta está fechada neste dia.{/if}</p>

    {if $appointments}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <caption class="sr-only">Marcações de {$date_label|escape}</caption>
            <thead><tr><th scope="col">Hora</th><th scope="col">Pessoa</th><th scope="col">Assunto</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
            <tbody>
                {foreach $appointments as $appointment}
                <tr>
                    <td class="font-semibold">{Content->date value=$appointment->starts_at format='time'}</td>
                    <td>{$appointment->name|escape}{if $appointment->phone}<br><span class="text-s-regular">{$appointment->phone|escape}</span>{/if}{if $appointment->email}<br><span class="text-s-regular">{$appointment->email|escape}</span>{/if}</td>
                    <td>{$appointment->subject|escape}{if $appointment->notes}<br><span class="text-s-regular">{$appointment->notes|escape}</span>{/if}</td>
                    <td>{$appointment->statusLabel()|escape}{if $appointment->status === 'cancelled' && $appointment->cancelled_by === 'person'}<br><span class="text-s-regular">pela pessoa</span>{/if}</td>
                    <td>
                        <div class="flex flex-wrap gap-8">
                        {if $appointment->status === 'booked'}
                            {foreach ['attended' => 'Atendida', 'missed' => 'Faltou', 'cancelled' => 'Cancelar'] as $status => $label}
                            <form method="post" action="/gestao/marcacoes/{$appointment->id}/estado">
                                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                <input type="hidden" name="status" value="{$status}">
                                <button type="submit" class="admin-link-button">{$label}<span class="sr-only">: {$appointment->name|escape}, {Content->date value=$appointment->starts_at format='time'}</span></button>
                            </form>
                            {/foreach}
                        {elseif $appointment->status === 'attended' || $appointment->status === 'missed'}
                            <form method="post" action="/gestao/marcacoes/{$appointment->id}/estado">
                                <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                                <input type="hidden" name="status" value="booked">
                                <button type="submit" class="admin-link-button">Desfazer<span class="sr-only">: {$appointment->name|escape}</span></button>
                            </form>
                        {/if}
                        </div>
                    </td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {else}
    <p class="mt-16 text-m-regular">Nenhuma marcação neste dia.</p>
    {/if}

    <section aria-labelledby="appointments-settings" class="mt-32 max-w-prose">
        <h2 id="appointments-settings" class="text-xl-bold">Como se marca</h2>
        <p class="mt-8 text-m-regular">Atendimentos de {$settings.minutes} minutos, {$settings.desks} de cada vez, dentro do horário da junta (os encerramentos e os feriados ficam fechados), com {if $settings.notice_hours}{$settings.notice_hours} {if $settings.notice_hours === 1}hora{else}horas{/if} de antecedência{else}nenhuma antecedência mínima{/if}, até {$settings.days_ahead} dias à frente. Assuntos: {$subjects_text|escape}.</p>
        <p class="mt-8 text-m-regular"><a href="/gestao/marcacoes/configuracao">Mudar a configuração</a> · <a href="/gestao/horario">Horário e encerramentos</a></p>
    </section>
</div>
{/block}
