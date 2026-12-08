{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/dar-e-receber">← Dar e receber</a></p>
    <div class="mt-16 max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Oferecer um objeto</h1>
        <p class="mt-8 text-m-regular text-neutral-800">O anúncio fica no site enquanto o objeto estiver disponível (pode renová-lo). Quem o quiser escreve-lhe pelo site e a mensagem chega ao seu email; o seu email só fica a ser conhecido quando responder.</p>
        <div class="mt-32">
            {Form->open form='Giveaways.GiveawayItem/Main'}
                <div class="flex flex-col gap-24">
                    {Form->render field='form_error'}
                    {Form->render field='title'}
                    {Form->render field='category'}
                    {Form->render field='description'}
                    {Form->render field='photo'}
                    {Form->render field='place'}
                    <p class="text-s-regular text-neutral-800">Só se oferecem objetos: nada de venda, animais, medicamentos, armas ou alimentos abertos. A junta pode retirar um anúncio que não cumpra as regras.</p>
                    <div><button type="submit" class="button">Publicar</button></div>
                </div>
            {Form->close}
        </div>
    </div>
</div>
{/block}
