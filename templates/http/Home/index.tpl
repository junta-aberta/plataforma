{* Public home page of the tenant: identity, opening hours, contacts and the
   sections registered by the modules of the enabled features (HomeSections). *}
{block name='content'}
<div class="bg-primary-subtle">
    <div class="content flex flex-col items-start gap-24 py-48 md:flex-row md:items-center">
        {if $tenant->coat_of_arms_path}
        <img src="/{$tenant->coat_of_arms_path|escape}" alt="Brasão da {$tenant->name|escape}" width="112" height="128" class="h-128 w-auto">
        {/if}
        <div>
            <h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">{$tenant->name|escape}</h1>
            {if $tenant->concelho || $tenant->distrito}
            <p class="mt-8 text-l-regular text-neutral-800">
                {if $tenant->concelho}Concelho de {$tenant->concelho|escape}{/if}{if $tenant->concelho && $tenant->distrito} · {/if}{if $tenant->distrito}Distrito de {$tenant->distrito|escape}{/if}
            </p>
            {/if}
        </div>
    </div>
</div>

<div class="content grid gap-48 py-48 md:grid-cols-3">
    <div class="flex flex-col gap-48 md:col-span-2">
        {foreach $home_sections as $section}
        {include file="file:`$section.template`" section=$section.vars}
        {foreachelse}
        <p class="text-m-regular text-neutral-800">Bem-vindo ao site da {$tenant->name|escape}.</p>
        {/foreach}
    </div>

    <aside aria-label="Atendimento" class="flex flex-col gap-32">
        <section aria-labelledby="opening-hours" class="rounded-8 border-2 border-neutral-200 p-24">
            <h2 id="opening-hours" class="text-l-bold text-neutral-900">Horário de atendimento</h2>
            {if $opening_hours}
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-16 gap-y-8 text-m-regular">
                {foreach $opening_hours as $line}
                <dt class="font-semibold">{$line.days|escape}</dt>
                <dd>{$line.hours|escape}</dd>
                {/foreach}
            </dl>
            {else}
            <p class="mt-16 text-m-regular text-neutral-800">Horário ainda não indicado.</p>
            {/if}
        </section>

        <section aria-labelledby="contacts" class="rounded-8 border-2 border-neutral-200 p-24">
            <h2 id="contacts" class="text-l-bold text-neutral-900">Contactos</h2>
            <address class="mt-16 flex flex-col gap-8 not-italic text-m-regular">
                {if $tenant->address}<span>{$tenant->address|escape}</span>{/if}
                {if $tenant->phone}<span>Telefone: <a href="tel:{$tenant->phone|replace:' ':''|escape}">{$tenant->phone|escape}</a></span>{/if}
                {if $tenant->email}<span>Email: <a href="mailto:{$tenant->email|escape}">{$tenant->email|escape}</a></span>{/if}
            </address>
        </section>
    </aside>
</div>
{/block}
