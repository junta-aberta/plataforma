{* «Exportar dados»: what goes in the file, «Preparar a exportação» and the
   last exports with their state and the download. *}
{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Exportar dados</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os dados são da junta. Aqui descarrega, quando quiser, um único ficheiro ZIP com todos os dados da freguesia, para os guardar, abrir noutros programas ou continuar noutra instalação da Junta Aberta.</p>
    {include file='shared/_flash.tpl'}

    <section class="mt-24 max-w-prose" aria-labelledby="export-contents">
        <h2 id="export-contents" class="text-l-bold">O que vem no ficheiro</h2>
        <ul class="mt-8 list-disc pl-24 text-m-regular">
            <li>Os conteúdos do site: notícias, avisos, agenda, páginas, destaques, órgãos, atas, editais e outros documentos.</li>
            <li>Os pedidos, as ocorrências, as mensagens de contacto e as candidaturas, com o histórico e as respostas.</li>
            <li>Os módulos que a junta usa (cemitério, feiras, hortas, inventário…), as contas, os papéis e as permissões, os contactos e as configurações.</li>
            <li>Todos os ficheiros: documentos, anexos dos pedidos, fotografias, brasão.</li>
            <li>Um ficheiro <span lang="en">LEIA-ME</span> que explica a organização: uma tabela por ficheiro, em JSON (formato aberto), e os ficheiros originais.</li>
        </ul>
        <p class="mt-12 text-m-regular">Não vêm as palavras-passe (noutra instalação, cada pessoa define uma nova) nem o que só funciona nesta instalação:</p>
        <ul class="mt-8 list-disc pl-24 text-s-regular text-neutral-800">
            {foreach $excluded_tables as $reason}
            <li>{$reason|escape}</li>
            {/foreach}
        </ul>
        {if $restricted_labels}
        <p class="mt-12 text-m-regular">Os dados sensíveis só entram na exportação pedida por quem tem a permissão do módulo. Como não a tem, também não vêm:</p>
        <ul class="mt-8 list-disc pl-24 text-s-regular text-neutral-800">
            {foreach $restricted_labels as $label}
            <li>{$label|escape}</li>
            {/foreach}
        </ul>
        <p class="mt-8 text-s-regular text-neutral-800">Para os levar, peça a exportação com uma conta que tenha essa permissão (em «Utilizadores»; dar uma permissão fica registado).</p>
        {/if}
        <p class="mt-12 text-m-regular"><strong>O ficheiro tem dados pessoais</strong> dos fregueses. Guarde-o num lugar seguro. Fica disponível aqui durante {$keep_days} dias e depois é apagado do servidor. Cada pedido e cada descarga ficam registados.</p>
    </section>

    <div class="mt-24">
        {Form->open form='Tenant/DataExport'}
            <button type="submit" class="button">Preparar a exportação</button>
        {Form->close}
    </div>

    {if $exports}
    <section class="mt-32" aria-labelledby="export-list">
        <h2 id="export-list" class="text-l-bold">Exportações</h2>
        <div class="mt-16 overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Pedida</th>
                        <th scope="col">Por</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Ficheiro</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $exports as $export}
                    <tr>
                        <td class="whitespace-nowrap"><time datetime="{Content->isoDate value=$export->created}">{Content->date value=$export->created format='datetime'}</time></td>
                        <td>{$requested_by[$export->requested_by]|default:''|escape}</td>
                        <td>
                            {$labels[$export->status]|default:$export->status|escape}
                            {if $export->status == 'failed' && $export->error}<br><span class="text-s-regular text-neutral-800">{$export->error|escape}</span>{/if}
                        </td>
                        <td>
                            {if $export->status == 'ready'}
                            <a href="/gestao/exportar/{$export->id}/descarregar" class="text-s-semibold">Descarregar</a>
                            <span class="text-s-regular text-neutral-800">({Content->fileInfo name='exportacao.zip' bytes=$export->size}; {$export->rows_count} registos e {$export->files_count} ficheiros; disponível até <time datetime="{Content->isoDate value=$export->expires_at}">{Content->date value=$export->expires_at format='datetime'}</time>)</span>
                            {/if}
                        </td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </section>
    {/if}
</div>
{/block}
