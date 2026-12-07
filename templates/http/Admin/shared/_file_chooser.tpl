{* File field of a management form (multipart forms, App\Core\Files\Uploads):
   the dashed box of the news image ("Escolher …"), the file input hidden inside
   it (sr-only, still focusable: the box shows the focus), the name of the
   chosen file and dropping a file on the box (public/js/junta-aberta.js,
   [data-file-chooser]; without JavaScript the box opens the browser's file
   dialog). The current file, when there is one, is shown above the box.

   Parameters:
   - fc_id, fc_name (e.g. "file[]"), fc_accept, fc_label: the input;
   - fc_hint: types and size; fc_error: the upload error of the last submission;
   - fc_required: the field is required (no current file);
   - fc_icon: "document" (default) or "image"; fc_choose: the text of the box
     (default "Escolher ficheiro"); fc_choose_other: the same with a current
     file (default "Escolher outro ficheiro"; choosing one replaces it);
   - fc_current_name, fc_current_url, fc_current_info: the current file (link);
   - fc_current_image, fc_current_alt: the current image (preview), instead;
   - fc_describedby: ids of other descriptions of the field. *}
{$fcChoose = $fc_choose|default:'Escolher ficheiro'}
{$fcHasCurrent = !empty($fc_current_name) || !empty($fc_current_image)}
<div class="field-group file-field" data-file-chooser>
    <span id="{$fc_id}-label" class="field-label">{$fc_label|escape}{if !empty($fc_required)}<span class="field-required" aria-hidden="true"> *</span>{/if}</span>
    {if !empty($fc_current_image)}
    <img src="/{$fc_current_image|escape}" alt="{$fc_current_alt|default:'Imagem atual'|escape}" class="file-field-current-image">
    {elseif !empty($fc_current_name)}
    <p class="file-field-current">{include file='shared/_icon.tpl' name='document' size=20}<span>Atual: <a href="{$fc_current_url|escape}">{$fc_current_name|escape}</a>{if !empty($fc_current_info)} <span class="admin-muted">({$fc_current_info|escape})</span>{/if}</span></p>
    {/if}
    <label class="image-chooser file-chooser">
        {include file='shared/_icon.tpl' name=$fc_icon|default:'document' size=24}
        <span class="text-m-semibold" data-file-chooser-action>{if $fcHasCurrent}{$fc_choose_other|default:'Escolher outro ficheiro'|escape}{else}{$fcChoose|escape}{/if}</span>
        <span id="{$fc_id}-description" class="text-s-regular admin-muted">{$fc_hint|escape} Arraste para aqui ou clique para escolher.</span>
        <span class="file-chooser-name" data-file-chooser-name aria-live="polite" hidden></span>
        <input type="file" id="{$fc_id}" name="{$fc_name|escape}" accept="{$fc_accept|escape}" class="sr-only" aria-labelledby="{$fc_id}-label" aria-describedby="{$fc_id}-description{if !empty($fc_describedby)} {$fc_describedby}{/if} {$fc_id}-error"{if !empty($fc_required)} required{/if}{if !empty($fc_error)} aria-invalid="true"{/if}>
    </label>
    <p id="{$fc_id}-error" class="field-error">{if !empty($fc_error)}{$fc_error|escape}{/if}</p>
</div>
