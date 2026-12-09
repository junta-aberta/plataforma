{*
 * Form of a special day (Admin/shared/_opening_hours.tpl): a listed day (its
 * date is fixed, sent hidden) or a new one. Posts to <page>/dias-especiais
 * (ManagesOpeningHours::_hoursSpecialDay()).
 *
 * Parameters:
 *   form_id  id of the listed day, or 'new'
 *   form     date, label, closed, slots ([slot => {opens, closes}]), errors (field => message)
 *   button   text of the button
 *}
{assign var="prefix" value="special-`$form_id`"}
<form method="post" action="{$hours_page.url|escape}/dias-especiais" class="mt-16 flex flex-col gap-16" data-special-form>
    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
    {if $form_id == 'new'}
    <div class="field-group">
        <label for="{$prefix}-date" class="field-label">Dia</label>
        <input type="date" id="{$prefix}-date" name="date" value="{$form.date|escape}" min="{$special_min_date}" class="field field-datetime" aria-describedby="{$prefix}-date-error"{if isset($form.errors.date)} aria-invalid="true"{/if}>
        <p id="{$prefix}-date-error" class="field-error">{if isset($form.errors.date)}{$form.errors.date|escape}{/if}</p>
    </div>
    {else}
    <input type="hidden" name="date" value="{$form.date|escape}">
    <input type="hidden" name="day_id" value="{$form_id}">
    {if isset($form.errors.date)}<p class="field-error" role="alert">{$form.errors.date|escape}</p>{/if}
    {/if}
    <div class="field-group">
        <label for="{$prefix}-label" class="field-label">O que é este dia</label>
        <p id="{$prefix}-label-description" class="field-description">Aparece no site. Por exemplo: Véspera de Natal, Festa da freguesia, Férias do assistente técnico.</p>
        <input type="text" id="{$prefix}-label" name="label" value="{$form.label|escape}" maxlength="{$special_label_length}" class="field" aria-describedby="{$prefix}-label-description {$prefix}-label-error"{if isset($form.errors.label)} aria-invalid="true"{/if}>
        <p id="{$prefix}-label-error" class="field-error">{if isset($form.errors.label)}{$form.errors.label|escape}{/if}</p>
    </div>
    <label class="field-checkbox">
        <input type="checkbox" name="closed" value="1" data-special-closed{if $form.closed} checked{/if}>
        <span>Fechado todo o dia</span>
    </label>
    <fieldset class="flex flex-col gap-8" data-special-hours>
        <legend class="field-label">Horário neste dia (se não fechar)</legend>
        {foreach $form.slots as $slot => $values}
        {if $slot == 0}{$slotName = '1.º período'}{else}{$slotName = '2.º período'}{/if}
        <div class="hours-pair" data-special-slot>
            <span class="hours-slot-name">{$slotName}</span>
            <input type="time" name="opens_{$slot}" value="{$values.opens|escape}" class="field field-datetime" aria-label="{$slotName}: abre" aria-describedby="{$prefix}-hours-error"{if isset($form.errors.hours)} aria-invalid="true"{/if}>
            <span aria-hidden="true">–</span>
            <input type="time" name="closes_{$slot}" value="{$values.closes|escape}" class="field field-datetime" aria-label="{$slotName}: fecha" aria-describedby="{$prefix}-hours-error"{if isset($form.errors.hours)} aria-invalid="true"{/if}>
        </div>
        {/foreach}
        <p id="{$prefix}-hours-error" class="field-error">{if isset($form.errors.hours)}{$form.errors.hours|escape}{/if}</p>
    </fieldset>
    <div>
        <button type="submit" class="button">{$button|escape}</button>
    </div>
</form>
