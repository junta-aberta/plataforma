{block name='content'}
<div class="content py-48">
    <div class="max-w-prose">
        <p class="text-s-regular"><a href="/atestados">← Atestados</a></p>
        <h1 class="mt-16 text-2xl-bold">Verificar um atestado</h1>
        <p class="mt-8 text-m-regular text-neutral-800">Escreva o código de verificação impresso no fundo do atestado.</p>

        <form method="get" action="/atestados/verificar" class="mt-24 flex flex-wrap items-end gap-16">
            <div class="field-group">
                <label for="verification-code" class="field-label">Código de verificação</label>
                <input type="text" id="verification-code" name="codigo" value="{$code|escape}" class="field" autocomplete="off" spellcheck="false" autocapitalize="characters" maxlength="20">
            </div>
            <button type="submit" class="button">Verificar</button>
        </form>

        {if $code}
        <div role="status" class="mt-32">
            {if $atestado}
            <div class="panel">
                <p class="text-l-bold">Atestado verdadeiro</p>
                <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular">
                    <dt class="font-semibold">Atestado</dt>
                    <dd>{$atestado->typeLabel()|escape}</dd>
                    <dt class="font-semibold">Número</dt>
                    <dd>{$atestado->reference()|escape}</dd>
                    <dt class="font-semibold">Emitido em</dt>
                    <dd>{Content->date value=$atestado->issued_at format='date'}</dd>
                    <dt class="font-semibold">Em nome de</dt>
                    <dd>{$atestado->full_name|escape}</dd>
                </dl>
                <p class="mt-16 text-s-regular text-neutral-800">Confirme que estes dados são os do documento que recebeu.</p>
            </div>
            {else}
            <p class="form-alert">Não encontrámos nenhum atestado desta junta com este código. Confirme o código ou contacte a junta.</p>
            {/if}
        </div>
        {/if}
    </div>
</div>
{/block}
