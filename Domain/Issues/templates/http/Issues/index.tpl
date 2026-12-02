{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold text-neutral-900">Ocorrências</h1>
        <p class="mt-16 text-m-regular text-neutral-800">Um buraco na estrada, um candeeiro apagado, lixo por recolher? Diga-nos onde é: a ocorrência chega à junta e pode acompanhar o que acontece a seguir.</p>
        <p class="mt-24"><a href="/ocorrencias/nova" class="button">Reportar uma ocorrência</a></p>

        <h2 class="mt-48 text-xl-bold">Como funciona</h2>
        <ol class="mt-16 flex flex-col gap-8 list-decimal pl-24 text-m-regular text-neutral-800">
            <li>Descreva o problema e o local. Pode juntar fotografias e a localização do telemóvel.</li>
            <li>Confirme no link que lhe enviamos por email. Não precisa de conta.</li>
            <li>No mesmo link vê o estado da ocorrência e a resposta da junta. Também recebe um email quando o estado muda.</li>
        </ol>
        <p class="mt-16 text-s-regular text-neutral-800">Os seus dados só são usados pela junta para tratar a ocorrência e para lhe responder.</p>

        <h2 class="mt-48 text-xl-bold">Em números</h2>
        <dl class="mt-16 grid grid-cols-2 gap-16 max-w-[480px]">
            <div class="panel">
                <dt class="text-s-regular text-neutral-800">Por resolver</dt>
                <dd class="text-2xl-bold">{$counts.open}</dd>
            </div>
            <div class="panel">
                <dt class="text-s-regular text-neutral-800">Resolvidas nos últimos 90 dias</dt>
                <dd class="text-2xl-bold">{$counts.resolved}</dd>
            </div>
        </dl>
    </div>
</div>
{/block}
