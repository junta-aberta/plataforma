{block name='content'}
{$status = $meeting->status()}
<article class="content py-48">
    <p class="text-s-regular"><a class="link-standalone" href="/reunioes">← Reuniões e sessões</a></p>
    <p class="mt-16"><span class="status-badge is-{$status.tone}">{$status.label|escape}</span></p>
    <h1 class="mt-8 text-2xl-bold md:text-3xl-bold text-neutral-900">{$meeting->title()|escape}</h1>
    {if $meeting->cancelled && $meeting->cancel_reason}
    <p class="mt-16 max-w-prose text-m-regular text-neutral-900">{$meeting->cancel_reason|escape}</p>
    {/if}

    <dl class="meeting-facts mt-24">
        <div>
            <dt>Quando</dt>
            <dd><time datetime="{Content->isoDate value=$meeting->starts_at}">{Content->date value=$meeting->starts_at format='weekdayYear'}, às {Content->date value=$meeting->starts_at format='time'}</time></dd>
        </div>
        <div>
            <dt>Onde</dt>
            <dd>{$meeting->place|escape}</dd>
        </div>
        <div>
            <dt>Público</dt>
            <dd>{if $meeting->public}Aberta ao público{else}Não aberta ao público{/if}</dd>
        </div>
    </dl>

    <section aria-labelledby="meeting-agenda" class="mt-40">
        <h2 id="meeting-agenda" class="text-xl-bold text-neutral-900">Ordem do dia</h2>
        {$items = $meeting->agendaItems()}
        {if $items}
        <ol class="meeting-agenda mt-16 max-w-prose">
            {foreach $items as $item}<li>{$item|escape}</li>{/foreach}
        </ol>
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">A ordem do dia ainda não foi publicada.</p>
        {/if}
    </section>

    {if $meeting->notes}
    <section aria-labelledby="meeting-notes" class="mt-40">
        <h2 id="meeting-notes" class="text-xl-bold text-neutral-900">Informações</h2>
        <div class="mt-16 flex max-w-prose flex-col gap-16 text-m-regular text-neutral-900">{Content->paragraphs text=$meeting->notes}</div>
    </section>
    {/if}

    <section aria-labelledby="meeting-documents" class="mt-40">
        <h2 id="meeting-documents" class="text-xl-bold text-neutral-900">Documentos</h2>
        {if $documents}
        <div class="mt-16">{include file="file:`$smarty.current_dir`/_documents.tpl" meeting_documents=$documents}</div>
        {/if}
        {if empty($documents.minutes) && $status.state === 'past'}
        <p class="mt-16 text-m-regular text-neutral-800">A ata é publicada aqui depois de aprovada, normalmente na reunião ou sessão seguinte.</p>
        {elseif !$documents}
        <p class="mt-16 text-m-regular text-neutral-800">Ainda não há documentos desta {if $meeting->orgao === 'assembleia'}sessão{else}reunião{/if}.</p>
        {/if}
    </section>
</article>
{/block}
