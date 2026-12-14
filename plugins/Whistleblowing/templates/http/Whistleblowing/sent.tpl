{* After sending: the reference and the key, shown once. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Denúncia recebida</h1>
        {if $codes}
        <p role="status" class="mt-16 text-l-regular">A junta recebeu a sua denúncia. Guarde a referência e a chave: são a única forma de a acompanhar, e não as voltamos a mostrar.</p>
        <dl class="mt-24 panel flex flex-col gap-12">
            <div><dt class="text-s-regular text-neutral-800">Referência</dt><dd class="text-xl-bold whistleblowing-code">{$codes.reference|escape}</dd></div>
            <div><dt class="text-s-regular text-neutral-800">Chave</dt><dd class="text-xl-bold whistleblowing-code">{$codes.key|escape}</dd></div>
        </dl>
        <p class="mt-16 text-m-regular">Escreva-as num papel ou tire uma fotografia a este ecrã. Se perder a chave, a junta não a pode recuperar: faça uma nova denúncia a dizer que é a mesma.</p>
        {if $codes.email|default:false}<p class="mt-16 text-m-regular">Enviámos um email a confirmar a receção, só com a referência. Avisamos por email quando houver novidades, sem escrever o conteúdo.</p>{/if}
        <p class="mt-16 text-m-regular">A junta comunica-lhe as medidas no prazo máximo de {$months} meses e, quando a análise terminar, o resultado.</p>
        {else}
        <p class="mt-16 text-m-regular">A referência e a chave só aparecem uma vez, logo a seguir ao envio.</p>
        {/if}
        <p class="mt-24 text-m-regular"><a class="link-standalone" href="/denuncias/acompanhar">Acompanhar uma denúncia</a></p>
    </div>
</div>
{/block}
