{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/farmacias">← Farmácias de serviço</a></p>
    <h1 class="admin-page-title">Importar a escala</h1>
    <div class="mt-8 max-w-prose text-m-regular text-neutral-800">
        <p>Um ficheiro CSV com um turno por linha: a farmácia, o início e o fim, com o dia e a hora, e uma nota, se quiser. Pode guardá-lo assim numa folha de cálculo, com a primeira linha de títulos ou sem ela:</p>
        <pre class="mt-8 p-16 bg-neutral-50 text-s-regular overflow-x-auto">Farmácia;Início;Fim;Nota
Farmácia Central;13/12/2026 09:00;20/12/2026 09:00;Aberta 24 horas
Farmácia do Rio;20/12/2026 09:00;27/12/2026 09:00;</pre>
        <p class="mt-8">A farmácia escreve-se como na lista (o nome ou o nome curto). Os turnos que começam no período do ficheiro são substituídos; os outros ficam como estão. Se uma linha estiver errada, nada é importado.</p>
    </div>
    {if $import_errors}
    <div class="mt-24 callout is-danger max-w-prose" role="alert">
        <p class="text-m-bold">O que corrigir no ficheiro</p>
        <ul class="mt-8 list-disc pl-24">
            {foreach $import_errors as $error}<li>{$error|escape}</li>{/foreach}
        </ul>
    </div>
    {/if}
    <div class="mt-24">
        {Form->open form='Pharmacies.PharmacyImport/Main'}
            <div class="admin-form-fields">
                {Form->field name='file'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Importar</button>
                    <a href="/gestao/farmacias" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
    <section aria-labelledby="import-pharmacies" class="mt-48 max-w-prose">
        <h2 id="import-pharmacies" class="text-xl-bold">Farmácias da lista</h2>
        <ul class="mt-8 list-disc pl-24 text-m-regular">
            {foreach $pharmacies as $pharmacy}<li>{$pharmacy->name|escape}{if $pharmacy->short_name} ({$pharmacy->short_name|escape}){/if}</li>{/foreach}
        </ul>
    </section>
</div>
{/block}
