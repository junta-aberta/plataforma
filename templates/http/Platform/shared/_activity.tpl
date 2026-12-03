{* Short list of audit entries ($activity from AuditEntries::present()), the
   latest first; $show_tenant adds the freguesia of each entry. The stored
   description is shown only for the actions that describe the change in
   pt-PT (AuditActions::DESCRIBED); the audit page shows every one. *}
{if $activity}
<ol class="list-none">
    {foreach $activity as $entry}
    <li class="border-b-2 border-neutral-200 py-16 last:border-b-0">
        <p class="text-m-semibold">{$entry.label|escape}{if $entry.success === false} <span class="status-badge status-rejected">Falhou</span>{/if}</p>
        <p class="mt-8 text-s-regular text-neutral-800">
            <time datetime="{Content->isoDate value=$entry.created}">{Content->date value=$entry.created format='datetime'}</time>
            {if $show_tenant} · {if $entry.tenant_id}<a href="/plataforma/freguesias/{$entry.tenant_id}">{$entry.tenant|escape}</a>{else}{$entry.tenant|escape}{/if}{/if}
            · {$entry.actor|escape}
        </p>
        {if $entry.described}<p class="text-s-regular text-neutral-800">{$entry.reason|escape}</p>{/if}
    </li>
    {/foreach}
</ol>
{else}
<p class="text-m-regular text-neutral-800">Ainda não há atividade registada.</p>
{/if}
