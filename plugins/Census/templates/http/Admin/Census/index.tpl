{* The numbers of the censuses: a fieldset for each census, the fields in the
   grid of the management forms. *}
{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Censos</h1>
    {include file='shared/_flash.tpl'}
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os números da freguesia nos Censos, copiados das tabelas do INE (em ine.pt, «Base de dados», os indicadores dos Censos por freguesia). Aparecem em <a href="/censos">/censos</a> com a fonte. Deixe vazio o que não tiver; os números por sexo e por idade têm de somar a população residente.</p>
    <div class="mt-24">
        {Form->open form='Census.Census/Main'}
            {foreach $census_years as $year}
            <fieldset class="{if !$year@first}mt-32{/if}">
                <legend class="text-l-bold">Censos {$year}</legend>
                <div class="admin-form-fields mt-16">
                    {foreach $census_indicators as $indicator => $label}
                    {Form->field name="y{$year}_{$indicator}"}
                    {/foreach}
                </div>
            </fieldset>
            {/foreach}
            <div class="mt-32 flex flex-wrap gap-16">
                <button type="submit" class="button">Guardar</button>
            </div>
        {Form->close}
    </div>
</div>
{/block}
