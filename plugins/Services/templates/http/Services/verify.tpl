{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <p class="text-s-regular"><a class="link-standalone" href="/servicos">← Serviços</a></p>
        <h1 class="mt-16 text-2xl-bold">Verificar um documento</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Escreva o código de verificação impresso no fundo do atestado ou da declaração.</p>

        <form method="get" action="/servicos/verificar" class="mt-24 flex flex-wrap items-end gap-16">
            <div class="field-group">
                <label for="verification-code" class="field-label">Código de verificação</label>
                <input type="text" id="verification-code" name="codigo" value="{$code|escape}" class="field" autocomplete="off" spellcheck="false" autocapitalize="characters" maxlength="20">
            </div>
            <button type="submit" class="button">Verificar</button>
        </form>

        {if $code}
        <div role="status" class="mt-32">
            {if $document}
            <div class="panel">
                <p class="text-l-bold">Documento verdadeiro</p>
                <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular">
                    <dt class="font-semibold">Documento</dt>
                    <dd>{$document->title|escape}</dd>
                    <dt class="font-semibold">Número</dt>
                    <dd>{$document->reference()|escape}</dd>
                    <dt class="font-semibold">Emitido em</dt>
                    <dd>{Content->date value=$document->issued_at format='date'}</dd>
                    <dt class="font-semibold">Em nome de</dt>
                    <dd>{$document->holder_name|escape}</dd>
                </dl>
                <p class="mt-16 text-s-regular text-neutral-800">Confirme que estes dados são os do documento que recebeu.</p>
            </div>
            {else}
            <p class="callout is-danger">Não encontrámos nenhum documento desta junta com este código. Confirme o código ou contacte a junta.</p>
            {/if}
        </div>
        {/if}
    </div>
</div>
{/block}
