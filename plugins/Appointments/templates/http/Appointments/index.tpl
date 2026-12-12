{* Appointments at the junta's desk: the days with free times (links: works
   without JavaScript), the free times of the chosen day and the form. With
   a session, the account's appointments ahead first. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Marcar atendimento</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Escolha o dia e a hora para ser atendido no balcão da junta, sem esperar.{if $mode === 'public'} Enviamos-lhe um email para confirmar a marcação.{/if}</p>
        {if $settings.info}<div class="mt-16 text-m-regular">{Content->paragraphs text=$settings.info}</div>{/if}
        {include file='shared/_flash.tpl'}
    </div>

    {if $upcoming}
    <section aria-labelledby="appointments-mine" class="mt-32 max-w-prose panel">
        <h2 id="appointments-mine" class="text-l-bold">As suas marcações</h2>
        <ul class="mt-8 flex flex-col gap-8 list-none text-m-regular">
            {foreach $upcoming as $appointment}
            <li><time datetime="{Content->isoDate value=$appointment->starts_at}" class="font-semibold">{Content->date value=$appointment->starts_at format='weekday'}, às {Content->date value=$appointment->starts_at format='time'}</time> · {$appointment->subject|escape}</li>
            {/foreach}
        </ul>
        <p class="mt-8 text-s-regular text-neutral-800">Para cancelar, use o link do email da marcação.</p>
    </section>
    {/if}

    {if $days}
    <section aria-labelledby="appointments-days" class="mt-32">
        <h2 id="appointments-days" class="text-xl-bold">Dia</h2>
        <ul class="appointment-days mt-16 list-none">
            {foreach $days as $day => $link}
            <li><a href="/marcar?dia={$day|escape:'url'}#hora"{if $day === $date} aria-current="date"{/if}>{$link.label|escape}<span class="sr-only"> ({$link.full|escape}), {$link.count} {if $link.count === 1}hora livre{else}horas livres{/if}</span></a></li>
            {/foreach}
        </ul>
    </section>

    <section aria-labelledby="hora" class="mt-32 max-w-prose">
        <h2 id="hora" class="text-xl-bold">{$date_label|escape}</h2>
        <div class="mt-16">
            {Form->open form='Appointments.Appointment/Book'}
                <div class="flex flex-col gap-24">
                    {Form->field name='subject'}
                    <div class="appointment-times">{Form->field name='time'}</div>
                    {Form->field name='name'}
                    {if $mode === 'public'}{Form->field name='email'}{/if}
                    {Form->field name='phone'}
                    {Form->field name='notes'}
                    <div><button type="submit" class="button">Marcar</button></div>
                </div>
            {Form->close}
        </div>
    </section>
    {else}
    <p class="mt-32 max-w-prose text-m-regular">De momento não há horas livres para marcar. Contacte a junta por telefone ou passe no balcão.</p>
    {/if}
</div>
{/block}
