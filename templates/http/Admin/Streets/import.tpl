{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/ruas">← Ruas</a></p>
    <h1 class="admin-page-title">Importar ruas</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Cole a lista oficial (da câmara ou dos CTT). Exemplo:</p>
    <pre class="mt-8 panel text-s-regular overflow-x-auto">Rua da Escola; 0000-001; Centro
Travessa do Moinho; 0000-002
Largo da Feira</pre>
    <div class="mt-24">
        {Form->open form='Street/Import'}
            <div class="admin-form-fields">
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
