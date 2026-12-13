{* «Criar» (App\Core\Shortcuts\Shortcuts::menu(), $admin_create): a <details>
   that opens and closes without JavaScript; the junta-aberta.js closes it with
   Escape (focus back on the button) and a click outside. First, alone, what
   the account used most in the last 30 days («a que mais usa»), then the
   groups (Conteúdos, Registos, Comunicação). $block: the button takes the
   whole width and the list opens below it, in the page (the phone, after the
   list of the dashboard). *}
{if $admin_create.top || $admin_create.groups}
<details class="admin-create{if $block|default:false} is-block{/if}" data-admin-create>
    <summary class="button{if $block|default:false} button-block{/if}">{include file='shared/_icon.tpl' name='plus' size=18}Criar<span class="admin-create-chevron">{include file='shared/_icon.tpl' name='chevron' size=16}</span></summary>
    <div class="admin-create-panel">
        {if $admin_create.top}
        <a href="{$admin_create.top.url|escape}" class="admin-create-item is-top">{$admin_create.top.label|escape} <span class="admin-create-note">a que mais usa</span></a>
        {/if}
        {foreach $admin_create.groups as $group}
        <p class="admin-create-group" id="admin-create-{$group.key}{if $block|default:false}-block{/if}">{$group.name|escape}</p>
        <ul class="list-none" aria-labelledby="admin-create-{$group.key}{if $block|default:false}-block{/if}">
            {foreach $group.items as $item}
            <li><a href="{$item.url|escape}" class="admin-create-item">{$item.label|escape}</a></li>
            {/foreach}
        </ul>
        {/foreach}
    </div>
</details>
{/if}
