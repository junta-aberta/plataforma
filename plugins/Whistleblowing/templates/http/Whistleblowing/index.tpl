{* The reporting channel: what it is for, how a report is handled, the
   other ways to report and the form. *}
{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <h1 class="text-2xl-bold">Canal de denúncia</h1>
        <p class="mt-16 text-l-regular">Para denunciar uma infração de que teve conhecimento no trabalho com a junta: como trabalhador, prestador de serviços, fornecedor, voluntário ou estagiário, mesmo que a relação já tenha terminado ou ainda não tenha começado.</p>
        <p class="mt-16 text-m-regular">É o canal de denúncia interna da junta, previsto na Lei n.º 93/2021 (regime geral de proteção de denunciantes de infrações). Para um problema na via pública, um pedido ou uma reclamação sobre um serviço, use {if $features.issues|default:false}as <a href="/ocorrencias">ocorrências</a> ou {/if}o <a href="/contacto">contacto</a>.</p>

        <h2 class="mt-32 text-xl-bold">Como é tratada</h2>
        <ul class="mt-16 list-disc pl-24 flex flex-col gap-8 text-m-regular">
            <li>Pode fazer a denúncia anónima ou com a sua identificação. Com identificação, o seu nome é <strong>confidencial</strong>: só o conhecem as pessoas que tratam as denúncias, e só é divulgado por obrigação legal ou decisão judicial.</li>
            <li>Ao enviar, recebe uma <strong>referência e uma chave</strong>. Com elas, acompanha a denúncia nesta página, lê as mensagens da junta e responde, mesmo sendo anónima.</li>
            <li>A junta comunica-lhe as medidas previstas ou adotadas, com a fundamentação, no prazo máximo de {$months} meses, e o resultado quando a análise terminar.</li>
            <li>É proibida qualquer retaliação contra quem denuncia de boa-fé.</li>
            <li>Não guardamos o endereço IP nem outro dado de quem visita esta página.</li>
        </ul>
        {if $settings.handled_by|default:''}
        <h2 class="mt-32 text-xl-bold">Quem trata as denúncias</h2>
        <div class="mt-16 text-m-regular">{Content->paragraphs text=$settings.handled_by}</div>
        {/if}
        {if $settings.other_ways|default:''}
        <h2 class="mt-32 text-xl-bold">Outras formas de denunciar</h2>
        <div class="mt-16 text-m-regular">{Content->paragraphs text=$settings.other_ways}</div>
        {/if}
        <h2 class="mt-32 text-xl-bold">Denúncia externa</h2>
        <p class="mt-16 text-m-regular">Também pode denunciar às autoridades competentes (por exemplo, o Ministério Público, os órgãos de polícia criminal ou o Mecanismo Nacional Anticorrupção) se tiver motivos para crer que a infração não pode ser resolvida internamente ou que há risco de retaliação, se não receber resposta nos prazos, ou se a infração for crime ou contraordenação com coima superior a 50 000 €.</p>
        <p class="mt-16 text-m-regular">Já fez uma denúncia? <a href="/denuncias/acompanhar">Acompanhe-a com a referência e a chave</a>.</p>
    </div>

    <section class="mt-48 max-w-prose" aria-labelledby="denunciar">
        <h2 id="denunciar" class="text-xl-bold">Fazer uma denúncia</h2>
        <div class="mt-16">
            {Form->open form='Whistleblowing.Report/Submit'}
                <div class="form-fields">
                    {Form->field name='category'}
                    {Form->field name='description'}
                    {Form->field name='involved'}
                    {Form->field name='anonymous'}
                    {* Shown only with «Com a minha identificação» (junta-aberta.js, data-shown-when); without JavaScript the legend says when. *}
                    <fieldset class="form-fields" data-shown-when="anonymous" data-shown-value="0">
                        <legend class="text-m-bold">A sua identificação (só se não for anónima)</legend>
                        {Form->field name='name'}
                        {Form->field name='email'}
                        {Form->field name='phone'}
                    </fieldset>
                    <div><button type="submit" class="button">Enviar a denúncia</button></div>
                </div>
            {Form->close}
        </div>
    </section>
</div>
{/block}
