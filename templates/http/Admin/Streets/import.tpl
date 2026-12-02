{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/ruas">← Ruas</a></p>
    <h1 class="mt-16 text-2xl-bold">Importar ruas</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Cole a lista oficial (da câmara ou dos CTT). Exemplo:</p>
    <pre class="mt-8 panel text-s-regular overflow-x-auto">Rua da Escola; 0000-001; Centro
Travessa do Moinho; 0000-002
Largo da Feira</pre>
    <div class="mt-32 max-w-prose">
        {Form->open form='Street/Import'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='streets'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Importar</button>
                    <a href="/gestao/ruas" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
