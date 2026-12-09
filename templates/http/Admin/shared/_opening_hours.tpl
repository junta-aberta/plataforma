{*
 * Management of a schedule (Admin\Traits\ManagesOpeningHours): the junta's
 * (/gestao/horario) or a cemetery's. Design copied from aobalcao.
 *
 * Three kinds of plain POST forms, which work without JavaScript:
 *   - the week: one row per day, two periods each (hours[<day>][<slot>][opens|closes]),
 *     and the note;
 *   - each special day, its form opened under «Editar» (a <details>);
 *   - a new special day.
 *
 * The script (junta-aberta.js, [data-hours-page]) only moves values between
 * the week's own fields: «Mudar vários dias de uma vez» on a phone, the
 * «Aberto» switch, «Copiar para…», the × of a period, and redraws the
 * summary. What only works with it starts with the hidden attribute
 * ([data-hours-js]); the server reads nothing else.
 *}
<div class="content" data-hours-page>
    {if $hours_page.back}<p class="admin-breadcrumb"><a href="{$hours_page.back.url|escape}">← {$hours_page.back.label|escape}</a></p>{/if}
    <h1 class="admin-page-title">{$hours_page.title|escape}</h1>
    {if $hours_page.intro}<p class="mt-8 max-w-prose text-m-regular text-neutral-800">{$hours_page.intro|escape}</p>{/if}
    {include file='shared/_flash.tpl'}

    <form method="post" action="{$hours_page.url|escape}" class="mt-32 hours-form" id="hours-form" novalidate>
        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
        {if $hours_week_failed}
        <p class="form-alert mb-24" role="alert">O horário não foi guardado: veja os dias assinalados.</p>
        {/if}

        {* Phone: several days at once. Inputs without a name: nothing here is
           sent; «Aplicar» writes into the days below. *}
        <div class="panel hours-editor md:hidden" id="hours-editor" data-hours-js hidden>
            <h2 class="text-l-bold">Mudar vários dias de uma vez</h2>
            <p class="mt-8 text-s-regular text-neutral-800">Escolha os dias e as horas e carregue em «Aplicar». Os dias em baixo mudam logo; só fica gravado com «Guardar horário».</p>
            <p class="mt-16 field-label" id="hours-editor-days">Dias</p>
            <div class="hours-chips" role="group" aria-labelledby="hours-editor-days">
                {foreach $hours_rows as $row}
                <button type="button" class="hours-chip" data-editor-day="{$row.weekday}" aria-pressed="false">{$row.short}</button>
                {/foreach}
            </div>
            {foreach [0 => '1.º período', 1 => '2.º período'] as $slot => $slotName}
            <div class="mt-16" data-editor-slot="{$slot}">
                <div class="flex items-center justify-between gap-16">
                    <span class="field-label">{$slotName}</span>
                    <label class="field-checkbox"><input type="checkbox" data-editor-none{if $slot == 1} checked{/if}> <span>Sem {$slotName}</span></label>
                </div>
                <div class="hours-pair">
                    <input type="time" class="field field-datetime" data-editor-opens value="{if $slot == 0}09:00{else}14:00{/if}" aria-label="{$slotName}: abre">
                    <span aria-hidden="true">–</span>
                    <input type="time" class="field field-datetime" data-editor-closes value="{if $slot == 0}12:30{else}17:30{/if}" aria-label="{$slotName}: fecha">
                </div>
            </div>
            {/foreach}
            <button type="button" class="mt-24 button button-secondary" data-editor-apply disabled>Escolha os dias</button>
        </div>

        {* Phone: the week as it now stands (drawn again by the script). *}
        <div class="mt-24 md:hidden" data-hours-js hidden>
            <h2 class="text-m-bold">A semana fica assim</h2>
            <ul class="mt-8 hours-summary" id="hours-summary" aria-live="polite">
                {foreach $hours_summary as $line}
                <li><span class="font-semibold">{$line.days|escape}</span> <span>{$line.hours|escape}</span></li>
                {/foreach}
            </ul>
        </div>

        {* The days one by one. Folded on a phone by the script (open when a day
           has an error); always open without it. *}
        <details class="mt-24 hours-grid" id="hours-grid" data-hours-grid open>
            <summary class="hours-grid-summary">Acertar dia a dia</summary>
            <div class="hours-colheads" aria-hidden="true">
                <span>Dia</span><span>Aberto</span><span>1.º período</span><span>2.º período</span><span></span>
            </div>
            {foreach $hours_rows as $row}
            <fieldset class="hours-row{if !$row.open} is-closed{/if}" data-weekday="{$row.weekday}" data-day-name="{$row.name|escape}" data-short-name="{$row.short}"{if $row.error} aria-describedby="hours-{$row.weekday}-error"{/if}>
                <legend class="sr-only">{$row.name|escape}</legend>
                <div class="hours-head">
                    <span class="hours-day" aria-hidden="true">{$row.name|escape}</span>
                    <label class="hours-open" data-hours-js hidden>
                        <input type="checkbox" class="hours-switch" data-hours-open{if $row.open} checked{/if} aria-label="Aberto à {$row.name|lower|escape}">
                        <span class="hours-open-text" data-hours-open-label>{if $row.open}Sim{else}Não{/if}</span>
                    </label>
                    <details class="hours-copy" data-copy-menu data-hours-js hidden>
                        <summary class="hours-icon-button" aria-label="Copiar o horário de {$row.name|lower|escape} para outros dias" title="Copiar para…">
                            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                        </summary>
                        <div class="hours-copy-menu">
                            <p class="text-s-bold">Copiar para</p>
                            {foreach $hours_rows as $target}
                            {if $target.weekday != $row.weekday}
                            <label class="field-checkbox"><input type="checkbox" value="{$target.weekday}" data-copy-target> <span>{$target.name|escape}</span></label>
                            {/if}
                            {/foreach}
                            <button type="button" class="button" data-copy-apply>Copiar</button>
                        </div>
                    </details>
                </div>
                <p class="hours-closed-note">Fechado todo o dia</p>
                {foreach $row.slots as $slot => $values}
                {if $slot == 0}{$slotName = '1.º período'}{else}{$slotName = '2.º período'}{/if}
                <div class="hours-slot" data-hours-slot="{$slot}">
                    <span class="hours-slot-name" aria-hidden="true">{$slotName}</span>
                    <input type="time" name="hours[{$row.weekday}][{$slot}][opens]" value="{$values.opens|escape}" class="field field-datetime" aria-label="{$row.name|escape}, {$slotName}: abre"{if $row.error} aria-invalid="true"{/if}>
                    <span aria-hidden="true">–</span>
                    <input type="time" name="hours[{$row.weekday}][{$slot}][closes]" value="{$values.closes|escape}" class="field field-datetime" aria-label="{$row.name|escape}, {$slotName}: fecha"{if $row.error} aria-invalid="true"{/if}>
                    <button type="button" class="hours-icon-button" data-hours-clear-slot data-hours-js hidden aria-label="Sem {$slotName} à {$row.name|lower|escape}" title="Limpar">
                        <svg class="icon" aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                {/foreach}
                <p class="field-error hours-error" id="hours-{$row.weekday}-error">{if $row.error}{$row.error|escape}{/if}</p>
            </fieldset>
            {/foreach}
        </details>
        <p class="mt-8 text-s-regular text-neutral-800">Um dia sem horas fica fechado. Para um horário seguido, use só o 1.º período.</p>

        <div class="mt-24 max-w-prose field-group">
            <label for="hours-note" class="field-label">Nota</label>
            <p id="hours-note-description" class="field-description">Aparece por baixo do horário. Por exemplo: «Em agosto, só de manhã.»</p>
            <textarea id="hours-note" name="note" rows="2" maxlength="{$hours_note_length}" class="field field-textarea" aria-describedby="hours-note-description hours-note-error"{if $hours_note_error} aria-invalid="true"{/if}>{$hours_note|escape}</textarea>
            <p id="hours-note-error" class="field-error">{if $hours_note_error}{$hours_note_error|escape}{/if}</p>
        </div>

        <div class="mt-24">
            <button type="submit" class="button">Guardar horário</button>
        </div>
    </form>

    <section id="dias-especiais" aria-labelledby="special-days-title" class="mt-48 max-w-prose">
        <h2 id="special-days-title" class="text-xl-bold">Horário alterado e encerramentos</h2>
        <p class="mt-8 text-m-regular text-neutral-800">Um dia desta lista substitui o horário da semana: um encerramento, uma tarde de folga, um feriado em que abre. Os dias que já passaram saem da lista.</p>

        {if $special_days}
        <ul class="mt-24 flex flex-col gap-16">
            {foreach $special_days as $day}
            <li class="panel">
                <div class="flex flex-wrap items-start justify-between gap-16">
                    <div>
                        <p class="text-m-bold">{$day.label|escape}</p>
                        <p class="mt-4 text-s-regular text-neutral-800">{$day.date_label|escape} · {if $day.is_closed}<span class="status-badge">Encerrado</span>{else}Horário alterado: {$day.hours|escape}{/if}</p>
                    </div>
                    <form method="post" action="{$hours_page.url|escape}/dias-especiais/{$day.id}/apagar">
                        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                        <button type="submit" class="admin-link-button" aria-label="Apagar {$day.label|escape}">Apagar</button>
                    </form>
                </div>
                <details class="mt-16"{if $day.open} open{/if}>
                    <summary class="admin-link-button" aria-label="Editar {$day.label|escape}">Editar</summary>
                    {include file='Admin/shared/_special_day_form.tpl' form_id=$day.id form=$day button='Guardar'}
                </details>
            </li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-24 text-m-regular">Não há alterações de horário nem encerramentos marcados: vale o horário da semana, e nos feriados está encerrado.</p>
        {/if}

        <details class="mt-24 panel" id="special-day-new"{if $special_new.open} open{/if}>
            <summary class="text-m-bold hours-add-summary">Acrescentar um dia</summary>
            {include file='Admin/shared/_special_day_form.tpl' form_id='new' form=$special_new button='Acrescentar'}
        </details>
    </section>

    <section aria-labelledby="holidays-title" class="mt-48 max-w-prose">
        <h2 id="holidays-title" class="text-xl-bold">Feriados</h2>
        <p class="mt-8 text-m-regular text-neutral-800">Nos feriados nacionais e no feriado municipal está encerrado. Para abrir num feriado, acrescente-o em «Horário alterado e encerramentos» com o horário.</p>
        {if $holidays}
        <table class="mt-24 admin-table">
            <caption class="sr-only">Feriados nos próximos 12 meses</caption>
            <thead><tr><th scope="col">Dia</th><th scope="col">Feriado</th><th scope="col">Horário</th></tr></thead>
            <tbody>
                {foreach $holidays as $holiday}
                <tr><td>{$holiday.date_label|escape}</td><td>{$holiday.name|escape}</td><td>{$holiday.hours|escape}</td></tr>
                {/foreach}
            </tbody>
        </table>
        {/if}
    </section>
</div>
