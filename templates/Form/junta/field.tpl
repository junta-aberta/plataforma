{* A field of the 'junta' form theme (NataPHP >= 3.0; classes in
   Form.themes.junta, config/bootstrap.inc.php).

   Label, description, control and error, in this order (the description is
   read before the control). `$field` is built by Nata\Form\Renderer and its
   texts are already escaped. The label is a <label for> of the control; a
   list of options is a fieldset whose legend is the label; a control that is
   not a form control (the upload box) gets a <span id="<id>-label">, which the
   control names with aria-labelledby. The control already carries required,
   aria-describedby (description and error) and aria-invalid. The label is never
   replaced by a placeholder.

   A description that starts with "Opcional." puts "(opcional)" beside the
   label, and the rest of it stays under the label. The element's 'tooltip' (a
   longer explanation) is a "?" button beside the label that opens it: a
   <details>, which works without JavaScript, with the keyboard and on a touch
   screen (public/js/junta-aberta.js closes it with Escape or a click outside).

   `form-group`, the "<id>" class, "#<id>-error.nata-field-error" and
   [data-nata-form-error-message] are what nata.form.js looks for; the error
   element is always there (empty when valid), for the AJAX answers. *}
{$fieldOptional = false}
{$fieldDescription = $field.description}
{if !$field.required && ($fieldDescription|regex_replace:'/^Opcional\.\s*/u':'') !== $fieldDescription}
    {$fieldOptional = true}
    {$fieldDescription = $fieldDescription|regex_replace:'/^Opcional\.\s*/u':''}
{/if}
{capture name=fieldLabel}<{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}">{$field.label}{if $field.required}<span class="{$field.requiredClass}" aria-hidden="true"> {$field.requiredCue}</span>{/if}{if $fieldOptional}<span class="field-optional"> (opcional)</span>{elseif $field.optionalCue !== ''}<span class="{$field.optionalClass}"> {$field.optionalCue}</span>{/if}</{$field.labelTag}>{/capture}
{if $field.fieldset}<fieldset class="{$field.class}" {$field.groupAttrs}>{else}<div class="{$field.class}">{/if}
    {if $field.label !== '' && $field.tooltip !== '' && $field.fieldset}
        {* The legend (the fieldset's first child, which names the group) is
           for screen readers; the browsers keep a legend in the border of the
           fieldset, so the "?" could not sit beside it: the visible label is
           a copy, hidden from screen readers, in the same row as elsewhere. *}
        <legend class="sr-only">{$field.label}</legend>
        <div class="field-label-row">
            <span class="{$field.labelClass}" aria-hidden="true">{$field.label}{if $field.required}<span class="{$field.requiredClass}"> {$field.requiredCue}</span>{/if}{if $fieldOptional}<span class="field-optional"> (opcional)</span>{/if}</span>
            <details class="field-tip">
                <summary class="field-tip-button" aria-label="Ajuda sobre «{$field.labelText|escape}»">{include file="file:{$smarty.const.ROOT}templates/http/shared/_icon.tpl" name='help' size=18}</summary>
                <p id="{$field.tooltipId}" class="field-tip-text">{$field.tooltip}</p>
            </details>
        </div>
    {elseif $field.label !== '' && $field.tooltip !== ''}
        <div class="field-label-row">
            {$smarty.capture.fieldLabel}
            <details class="field-tip">
                <summary class="field-tip-button" aria-label="Ajuda sobre «{$field.labelText|escape}»">{include file="file:{$smarty.const.ROOT}templates/http/shared/_icon.tpl" name='help' size=18}</summary>
                <p id="{$field.tooltipId}" class="field-tip-text">{$field.tooltip}</p>
            </details>
        </div>
    {elseif $field.label !== ''}
        {$smarty.capture.fieldLabel}
    {/if}
    {if $fieldDescription !== ''}
        <p id="{$field.descriptionId}" class="{$field.descriptionClass}">{$fieldDescription}</p>
    {/if}
    {$field.control}
    {$field.counter}
    <p id="{$field.errorId}" class="{$field.errorClass}">
        <span data-nata-form-error-message>{$field.error}</span>
    </p>
{if $field.fieldset}</fieldset>{else}</div>{/if}
