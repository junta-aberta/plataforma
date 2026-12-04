{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Hortas comunitárias</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Talhões de terra para quem quer cultivar a sua horta. Os talhões são atribuídos pela ordem da lista de espera.</p>
    </div>

    {foreach $gardens as $garden}
    <section aria-labelledby="garden-{$garden->id}" class="mt-48 max-w-prose">
        <h2 id="garden-{$garden->id}" class="text-xl-bold">{$garden->name|escape}</h2>
        <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
            {if $garden->address}<dt class="font-semibold">Local</dt><dd>{$garden->address|escape}</dd>{/if}
            <dt class="font-semibold">Talhões</dt>
            <dd>{$summary[$garden->id].plots}{if $summary[$garden->id].plots > 0}, {if $summary[$garden->id].free == 0}todos ocupados{elseif $summary[$garden->id].free == 1}1 livre{else}{$summary[$garden->id].free} livres{/if}{/if}</dd>
            <dt class="font-semibold">Lista de espera</dt>
            <dd>{if $summary[$garden->id].waiting == 0}Ninguém à espera{elseif $summary[$garden->id].waiting == 1}1 pessoa{else}{$summary[$garden->id].waiting} pessoas{/if}{if !$garden->applications_open} · candidaturas fechadas{/if}</dd>
            {if $garden->fee}<dt class="font-semibold">Taxa</dt><dd>{$garden->fee|escape}</dd>{/if}
        </dl>
        {if $garden->description}<div class="mt-16 text-m-regular">{Content->paragraphs text=$garden->description}</div>{/if}
        {if $summary[$garden->id].watering}
        <h3 class="mt-24 text-l-bold">Calendário de rega</h3>
        <ul class="mt-8 flex flex-col gap-8 text-m-regular">
            {foreach $summary[$garden->id].watering as $line}<li>{$line|escape}</li>{/foreach}
        </ul>
        {/if}
        {if $garden->rules}
        <details class="mt-24">
            <summary class="text-m-semibold">Regras de utilização</summary>
            <div class="mt-8 text-m-regular">{Content->paragraphs text=$garden->rules}</div>
        </details>
        {/if}
    </section>
    {foreachelse}
    <p class="mt-24 text-m-regular text-neutral-800">De momento não há hortas comunitárias publicadas.</p>
    {/foreach}

    {if $accepting}
    <section aria-labelledby="garden-apply" class="mt-48 max-w-prose">
        <h2 id="garden-apply" class="text-xl-bold">Pedir um talhão</h2>
        <p class="mt-8 text-m-regular text-neutral-800">A candidatura entra na lista de espera depois de a confirmar no email que lhe enviamos. O mesmo link mostra o seu lugar na lista.</p>
        <div class="mt-24">
            {Form->open form='Allotments.AllotmentApplication/Main'}
                <div class="flex flex-col gap-24">
                    {Form->render field='form_error'}
                    {Form->render field='garden_id'}
                    {Form->render field='name'}
                    {Form->render field='email'}
                    {Form->render field='phone'}
                    {Form->render field='address'}
                    {Form->render field='motivation'}
                    <p class="text-s-regular text-neutral-800">Os seus dados só são usados pela junta para gerir a lista de espera e os talhões.</p>
                    <div>
                        <button type="submit" class="button">Entrar na lista de espera</button>
                    </div>
                </div>
            {Form->close}
            {include file='shared/_streets_datalist.tpl'}
        </div>
    </section>
    {/if}
</div>
{/block}
