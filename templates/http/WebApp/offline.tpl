{* Page shown by the service worker when a page cannot be opened for lack of
   a connection (App\Controller\WebApp::offline()). Kept on the device without
   a session and shown at the address that was asked, so "Tentar de novo" (an
   empty href: the same address) works without JavaScript. The contacts of the
   junta are in the footer. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Sem ligação à internet</h1>
        <p class="mt-16 text-m-regular text-neutral-800">Esta página não abriu porque o telemóvel ou o computador está sem ligação à internet. Quando a ligação voltar, tente de novo.</p>
        <p class="mt-16 text-m-regular text-neutral-800">Se precisar de falar com a junta, o telefone e o email estão no fim desta página.</p>
        <p class="mt-24"><a class="button" href="">Tentar de novo</a></p>
    </div>
</div>
{/block}
