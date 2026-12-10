{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Reuniões e sessões</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">As reuniões da Junta de Freguesia e as sessões da Assembleia de Freguesia: quando e onde são, a ordem do dia e, depois, a ata.</p>

    <nav aria-label="Escolher o órgão" class="mt-24">
        <ul class="news-categories">
            <li><a href="/reunioes" class="news-category-chip"{if !$orgao} aria-current="page"{/if}>Todas</a></li>
            {foreach $orgaos as $key => $label}
            <li><a href="/reunioes?orgao={$key|escape}" class="news-category-chip"{if $orgao === $key} aria-current="page"{/if}>{$label|escape}</a></li>
            {/foreach}
        </ul>
    </nav>

    <section aria-labelledby="meetings-upcoming" class="mt-40">
        <h2 id="meetings-upcoming" class="text-xl-bold text-neutral-900">Próximas</h2>
        {if $upcoming}
        <ul class="mt-24 flex flex-col gap-24 list-none">
            {foreach $upcoming as $meeting}
            <li class="border-b-2 border-neutral-200 pb-24">{include file="file:`$smarty.current_dir`/_item.tpl"}</li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Não há reuniões nem sessões marcadas de momento.</p>
        {/if}
    </section>

    <section id="avisos" aria-labelledby="meetings-notices" class="mt-48 max-w-prose">
        <h2 id="meetings-notices" class="text-xl-bold text-neutral-900">Receber os avisos por email</h2>
        {include file='shared/_flash.tpl'}
        <p class="mt-8 text-m-regular text-neutral-800">Recebe um email quando uma reunião aberta ao público é marcada, outro na véspera, se for cancelada e quando a ata é publicada. Pode mudar ou cancelar a qualquer momento, no link de cada email.</p>
        <div class="mt-16">
            {Form->open form='Meetings.MeetingSubscription/Main'}
                <div class="flex flex-col gap-24">
                    {Form->field name='email'}
                    {Form->field name='orgaos'}
                    <div><button type="submit" class="button">Inscrever</button></div>
                </div>
            {Form->close}
        </div>
    </section>

    <section aria-labelledby="meetings-past" class="mt-48">
        <h2 id="meetings-past" class="text-xl-bold text-neutral-900">Anteriores</h2>
        {if $past}
        <ul class="mt-24 flex flex-col gap-24 list-none">
            {foreach $past as $meeting}
            <li class="border-b-2 border-neutral-200 pb-24">{include file="file:`$smarty.current_dir`/_item.tpl"}</li>
            {/foreach}
        </ul>
        {include file='shared/_pagination.tpl'}
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Ainda não há reuniões nem sessões anteriores no site.</p>
        {/if}
    </section>
</div>
{/block}
