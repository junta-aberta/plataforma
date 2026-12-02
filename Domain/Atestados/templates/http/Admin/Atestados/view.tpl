{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/atestados">← Atestados</a></p>
    <h1 class="mt-16 text-2xl-bold">{$atestado->typeLabel()|escape}{if $atestado->reference()} n.º {$atestado->reference()|escape}{/if}</h1>
    {include file='shared/_flash.tpl'}

    <div class="mt-32 grid gap-48 lg:grid-cols-2">
        <section aria-labelledby="request-data">
            <h2 id="request-data" class="text-l-bold">Dados do pedido</h2>
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                <dt class="font-semibold">Estado</dt>
                <dd><span class="status-badge status-{$atestado->status|escape}">{$atestado->statusLabel()|escape}</span></dd>
                <dt class="font-semibold">Pedido em</dt>
                <dd>{Content->date value=$atestado->created format='datetime'}</dd>
                <dt class="font-semibold">Conta</dt>
                <dd>{if $applicant}{$applicant->name|escape}<br><a href="mailto:{$applicant->email|escape}">{$applicant->email|escape}</a>{else}—{/if}</dd>
                <dt class="font-semibold">Nome completo</dt>
                <dd>{$atestado->full_name|escape}</dd>
                <dt class="font-semibold">NIF</dt>
                <dd>{$atestado->tax_number|escape}</dd>
                <dt class="font-semibold">Morada</dt>
                <dd>{$atestado->address|escape}</dd>
                {if $atestado->resident_since}
                <dt class="font-semibold">Vive na morada desde</dt>
                <dd>{$atestado->resident_since}</dd>
                {/if}
                <dt class="font-semibold">Para que é</dt>
                <dd>{$atestado->purpose|escape}</dd>
            </dl>
            {if $atestado->details}
            <h3 class="mt-24 text-m-bold">Agregado familiar ou situação económica</h3>
            <div class="mt-8 text-m-regular whitespace-pre-line">{$atestado->details|escape}</div>
            {/if}

            <h3 class="mt-24 text-m-bold">Documentos</h3>
            {if $attachments}
            <ul class="mt-8 flex flex-col gap-8 list-none">
                {foreach $attachments as $file}
                <li><a href="/ficheiros/{$file->uuid|escape}" target="_blank" rel="noopener">{$file->original_name|escape}</a></li>
                {/foreach}
            </ul>
            {else}
            <p class="mt-8 text-m-regular text-neutral-800">Nenhum documento enviado.</p>
            {/if}
        </section>

        <section aria-labelledby="request-decision">
            <h2 id="request-decision" class="text-l-bold">Decisão</h2>
            {if $atestado->status == 'submitted'}
            <div class="mt-16 panel">
                <h3 class="text-m-bold">Emitir</h3>
                <p class="mt-8 text-m-regular text-neutral-800">Gera o PDF numerado, com a assinatura e o código de verificação, e avisa o freguês por email.</p>
                {if $has_signatory}
                <form method="post" action="/gestao/atestados/{$atestado->id}/emitir" class="mt-16">
                    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                    <button type="submit" class="button">Emitir o atestado</button>
                </form>
                {else}
                <p class="mt-16 form-alert">Antes de emitir, o administrador da junta tem de definir quem assina os atestados.</p>
                {/if}
            </div>
            <div class="mt-24 panel">
                <h3 class="text-m-bold">Recusar</h3>
                <div class="mt-16">
                    {Form->open form='Atestados.AtestadoRequest/Reject'}
                        <div class="flex flex-col gap-24">
                            {Form->render field='form_error'}
                            {Form->render field='reason'}
                            <div>
                                <button type="submit" class="button button-danger">Recusar o pedido</button>
                            </div>
                        </div>
                    {Form->close}
                </div>
            </div>
            {elseif $atestado->status == 'issued'}
            <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-16 text-m-regular">
                <dt class="font-semibold">Emitido em</dt>
                <dd>{Content->date value=$atestado->issued_at format='datetime'}</dd>
                <dt class="font-semibold">Código de verificação</dt>
                <dd>{$atestado->formattedCode()|escape}</dd>
            </dl>
            {if $pdf}<p class="mt-16"><a href="/ficheiros/{$pdf->uuid|escape}" class="button">Ver o PDF</a></p>{/if}
            {else}
            <p class="mt-16 text-m-semibold">Pedido recusado.</p>
            <div class="mt-8 text-m-regular whitespace-pre-line">{$atestado->rejection_reason|escape}</div>
            {/if}
        </section>
    </div>
</div>
{/block}
