{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/dar-e-receber">← Dar e receber</a></p>
    <div class="mt-16 grid gap-48 md:grid-cols-2">
        <div>
            {if $item->image_path}{Images->img row=$item sizes='(min-width: 768px) 50vw, 100vw' class='w-full rounded' decorative=true}{/if}
        </div>
        <div class="max-w-prose">
            <h1 class="text-2xl-bold text-neutral-900">{$item->title|escape}</h1>
            {include file='shared/_flash.tpl'}
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                <dt class="font-semibold">Categoria</dt><dd>{$item->categoryLabel()|escape}</dd>
                {if $item->place}<dt class="font-semibold">Onde</dt><dd>{$item->place|escape}</dd>{/if}
                <dt class="font-semibold">Estado</dt><dd>{$item->statusLabel()|escape}</dd>
                <dt class="font-semibold">Publicado</dt><dd>{Content->date value=$item->created format='date'}</dd>
            </dl>
            <div class="mt-24 text-m-regular">{Content->paragraphs text=$item->description}</div>

            {if $own}
            <p class="mt-32 panel text-m-regular">Este anúncio é seu. <a href="/dar-e-receber/os-meus">Gerir os meus anúncios</a>{if $item->hidden_at}<br><span class="text-m-semibold">Retirado pela junta:</span> {$item->hidden_reason|escape}{/if}</p>
            {elseif $user}
            <section aria-labelledby="giveaway-contact" class="mt-32">
                <h2 id="giveaway-contact" class="text-l-bold">Quero este objeto</h2>
                {if $item->status == 'reserved'}<p class="mt-8 text-m-regular text-neutral-800">Já está prometido a alguém, mas pode deixar o seu contacto caso a entrega não aconteça.</p>{/if}
                <div class="mt-16">
                    {Form->open form='Giveaways.GiveawayContact/Main'}
                        <div class="flex flex-col gap-24">
                            {Form->render field='form_error'}
                            {Form->render field='message'}
                            <div><button type="submit" class="button">Enviar mensagem</button></div>
                        </div>
                    {Form->close}
                </div>
            </section>
            {else}
            <p class="mt-32 panel text-m-regular">Para pedir este objeto, <a href="/entrar">entre com a sua conta</a> ou <a href="/criar-conta">crie uma</a>. A sua mensagem chega a quem o oferece por email.</p>
            {/if}
        </div>
    </div>
</div>
{/block}
