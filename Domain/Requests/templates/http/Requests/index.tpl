{block name='content'}
<div class="content py-48">
    <div class="grid gap-48 lg:grid-cols-[2fr_1fr]">
        <div>
            <h1 class="text-2xl-bold text-neutral-900">Contacto</h1>
            <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Uma pergunta, uma sugestão ou uma reclamação? Escreva-nos: a mensagem chega à junta e a resposta vem por email. Para um problema na rua (um buraco, um candeeiro apagado), use as <a href="/ocorrencias">ocorrências</a>.</p>
            <div class="mt-32 max-w-prose">
                {Form->open form='Requests.ContactRequest/Send'}
                    <div class="flex flex-col gap-24">
                        {Form->render field='form_error'}
                        {Form->render field='type'}
                        {Form->render field='subject'}
                        {Form->render field='message'}
                        {Form->render field='name'}
                        {Form->render field='email'}
                        {Form->render field='phone'}
                        <p class="text-s-regular text-neutral-800">Os seus dados só são usados pela junta para lhe responder.</p>
                        <div>
                            <button type="submit" class="button">Enviar</button>
                        </div>
                    </div>
                {Form->close}
            </div>
        </div>
        <aside aria-labelledby="contact-junta" class="panel self-start">
            <h2 id="contact-junta" class="text-l-bold">{$tenant->name|escape}</h2>
            <address class="mt-16 not-italic text-m-regular flex flex-col gap-8">
                {if $tenant->address}<span>{$tenant->address|escape}</span>{/if}
                {if $tenant->phone}<span>Telefone: <a href="tel:{$tenant->phone|replace:' ':''|escape}">{$tenant->phone|escape}</a></span>{/if}
                {if $tenant->email}<span>Email: <a href="mailto:{$tenant->email|escape}">{$tenant->email|escape}</a></span>{/if}
            </address>
            {if $opening_hours}
            <h3 class="mt-24 text-m-bold">Horário de atendimento</h3>
            <dl class="mt-8 text-m-regular grid grid-cols-[auto_1fr] gap-x-16 gap-y-8">
                {foreach $opening_hours as $line}
                <dt class="font-semibold">{$line.days|escape}</dt>
                <dd>{Content->hours text=$line.hours}</dd>
                {/foreach}
            </dl>
            {/if}
        </aside>
    </div>
</div>
{/block}
