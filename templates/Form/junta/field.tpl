{* A field of the 'junta' form theme (NataPHP >= 3.1; classes in
   Form.themes.junta, config/bootstrap.inc.php).

   The core's field template (templates/Form/nata/field.tpl) with the order of
   the Ágora design system: label, description, control, error (the
   description is read before the control). As the Ágora asks
   (https://zeroheight.com/1be481dc2/p/600b68-inputs-and-select), only the
   optional fields are marked, under the control: "Este campo é opcional"
   (theme 'optionalCue'); a required field has no mark, only the `required`
   attribute for assistive technologies. `$field` is built by
   Nata\Form\Renderer and its texts are already escaped; the optional cue
   and the tooltip button ($field.tooltipHtml, the
   element's 'tooltip', with nata.form.css and nata.form.js) are the core's.
   A list of options is a fieldset whose legend is the label, with the tooltip
   inside it; a control that is not a form control (the upload box) gets a
   <span id="<id>-label">, which the control names with aria-labelledby. The
   label is never replaced by a placeholder.

   `form-group`, the "<id>" class, "#<id>-error.nata-field-error" and
   [data-nata-form-error-message] are what nata.form.js looks for; the error
   element is always there (empty when valid), for the AJAX answers. *}
{capture name=fieldLabel}<{$field.labelTag} {$field.labelAttrs} class="{$field.labelClass}">{$field.label}{if $field.fieldset}{$field.tooltipHtml}{/if}</{$field.labelTag}>{/capture}
{if $field.fieldset}<fieldset class="{$field.class}" {$field.groupAttrs}>{else}<div class="{$field.class}">{/if}
    {if $field.fieldset && $field.label !== ''}
        {$smarty.capture.fieldLabel}
    {elseif $field.tooltipHtml !== ''}
        <div class="{$field.headClass}">{if $field.label !== ''}{$smarty.capture.fieldLabel}{/if}{$field.tooltipHtml}</div>
    {elseif $field.label !== ''}
        {$smarty.capture.fieldLabel}
    {/if}
    {if $field.description !== ''}
        <p id="{$field.descriptionId}" class="{$field.descriptionClass}">{$field.description}</p>
    {/if}
    {$field.control}
    {$field.counter}
    {if $field.optionalCue !== ''}
        <p class="{$field.optionalClass}">{$field.optionalCue}</p>
    {/if}
    <p id="{$field.errorId}" class="{$field.errorClass}">
        <span data-nata-form-error-message>{$field.error}</span>
    </p>
{if $field.fieldset}</fieldset>{else}</div>{/if}
