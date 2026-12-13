{* The page to subscribe: what each list is, the email and a switch for
   each one; the other email notices of the site (meetings, outages), which
   keep their own subscription. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Receber por email</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Saiba o que se passa na freguesia sem ter de vir ao site. Escolha o que quer receber: os alertas, logo que acontecem, e a newsletter, uma vez por semana. Enviamos-lhe um email para confirmar.</p>
        {include file='shared/_flash.tpl'}
        <div class="mt-24">
            {Form->open form='Newsletter.Subscriber/Main'}
                <div class="flex flex-col gap-24">
                    {Form->field name='email'}
                    <fieldset class="newsletter-switches">
                        <legend class="field-label">O que quer receber</legend>
                        {Form->field name='alerts'}
                        {Form->field name='newsletter'}
                    </fieldset>
                    <div><button type="submit" class="button">Inscrever</button></div>
                </div>
            {Form->close}
        </div>
        <p class="mt-24 text-s-regular text-neutral-700">Usamos o email só para isto. Cada email traz um link para mudar o que recebe ou deixar de receber. Mais na <a href="/privacidade">política de privacidade</a>.</p>
        {if $features.meetings || $features.outages}
        <section aria-labelledby="newsletter-other" class="mt-40">
            <h2 id="newsletter-other" class="text-l-bold text-neutral-900">Outros avisos por email</h2>
            <ul class="mt-8 flex flex-col gap-8">
                {if $features.meetings}<li><a href="/reunioes#avisos">Avisos das reuniões e sessões</a>: quando são marcadas, na véspera e quando a ata é publicada.</li>{/if}
                {if $features.outages}<li><a href="/cortes">Avisos dos cortes de luz e água</a>, com mais pormenor do que os alertas.</li>{/if}
            </ul>
        </section>
        {/if}
    </div>
</div>
{/block}
