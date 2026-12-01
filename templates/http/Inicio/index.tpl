{* Página inicial pública da freguesia: identidade, horário, contactos e as
   secções das features ativas (ainda vazias). *}
{block name='content'}
<div class="bg-primary-subtle">
    <div class="conteudo flex flex-col items-start gap-24 py-48 md:flex-row md:items-center">
        {if $tenant->brasao_path}
        <img src="/{$tenant->brasao_path|escape}" alt="Brasão da {$tenant->nome|escape}" width="112" height="128" class="h-128 w-auto">
        {/if}
        <div>
            <h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">{$tenant->nome|escape}</h1>
            {if $tenant->concelho || $tenant->distrito}
            <p class="mt-8 text-l-regular text-neutral-800">
                {if $tenant->concelho}Concelho de {$tenant->concelho|escape}{/if}{if $tenant->concelho && $tenant->distrito} · {/if}{if $tenant->distrito}Distrito de {$tenant->distrito|escape}{/if}
            </p>
            {/if}
        </div>
    </div>
</div>

<div class="conteudo grid gap-48 py-48 md:grid-cols-3">
    <div class="flex flex-col gap-48 md:col-span-2">
        {if $features.avisos}
        <section aria-labelledby="avisos-urgentes" class="border-l-8 border-danger-700 bg-danger-50 p-24">
            <h2 id="avisos-urgentes" class="text-xl-bold text-neutral-900">Avisos urgentes</h2>
            <p class="mt-8 text-m-regular text-neutral-800">De momento não há avisos urgentes.</p>
        </section>
        {/if}

        {if $features.noticias}
        <section aria-labelledby="noticias">
            <h2 id="noticias" class="text-xl-bold text-neutral-900">Notícias</h2>
            <p class="mt-8 text-m-regular text-neutral-800">Ainda não há notícias publicadas.</p>
            <p class="mt-16"><a href="/noticias" class="text-m-semibold">Ver todas as notícias</a></p>
        </section>
        {/if}

        {if $features.agenda}
        <section aria-labelledby="agenda">
            <h2 id="agenda" class="text-xl-bold text-neutral-900">Agenda</h2>
            <p class="mt-8 text-m-regular text-neutral-800">Não há eventos agendados.</p>
            <p class="mt-16"><a href="/agenda" class="text-m-semibold">Ver a agenda</a></p>
        </section>
        {/if}
    </div>

    <aside aria-label="Atendimento" class="flex flex-col gap-32">
        <section aria-labelledby="horario" class="rounded-8 border-2 border-neutral-200 p-24">
            <h2 id="horario" class="text-l-bold text-neutral-900">Horário de atendimento</h2>
            {if $horario}
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-16 gap-y-8 text-m-regular">
                {foreach $horario as $linha}
                <dt class="font-semibold">{$linha.dias|escape}</dt>
                <dd>{$linha.horas|escape}</dd>
                {/foreach}
            </dl>
            {else}
            <p class="mt-16 text-m-regular text-neutral-800">Horário ainda não indicado.</p>
            {/if}
        </section>

        <section aria-labelledby="contactos" class="rounded-8 border-2 border-neutral-200 p-24">
            <h2 id="contactos" class="text-l-bold text-neutral-900">Contactos</h2>
            <address class="mt-16 flex flex-col gap-8 not-italic text-m-regular">
                {if $tenant->morada}<span>{$tenant->morada|escape}</span>{/if}
                {if $tenant->telefone}<span>Telefone: <a href="tel:{$tenant->telefone|replace:' ':''|escape}">{$tenant->telefone|escape}</a></span>{/if}
                {if $tenant->email}<span>Email: <a href="mailto:{$tenant->email|escape}">{$tenant->email|escape}</a></span>{/if}
            </address>
        </section>
    </aside>
</div>
{/block}
