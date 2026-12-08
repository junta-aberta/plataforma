{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Informação legal</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">A plataforma escreve a <a href="/acessibilidade">declaração de acessibilidade</a> e a <a href="/privacidade">política de privacidade</a> do site com os dados da freguesia e os módulos ativos. Aqui indica o que só a junta sabe. As ligações aparecem no rodapé de todas as páginas.</p>
    {include file='shared/_flash.tpl'}
    <div class="mt-24">
        {Form->open form='Tenant/Information'}
            <div class="admin-form-fields">
                {Form->field name='form_error'}
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Declaração de acessibilidade</legend>
                    {Form->field name='accessibility_status'}
                    {Form->field name='accessibility_evaluated_on'}
                    {Form->field name='accessibility_issues'}
                    <p class="field-description">O Observatório Português da Acessibilidade Web considera a declaração completa com, pelo menos, uma avaliação automática e uma avaliação manual, cada uma com a ligação para o seu relatório.</p>
                    {foreach $evaluation_kinds as $kind => $definition}
                    <fieldset class="admin-form-fields panel">
                        <legend class="text-m-bold">{$definition.title|escape}{if !$definition.required} (recomendado){/if}</legend>
                        {Form->field name="`$kind`_date"}
                        {Form->field name="`$kind`_report_url"}
                        {Form->field name="`$kind`_report_title"}
                        {foreach $definition.fields as $field => $name}
                        {Form->field name="`$kind`_`$field`"}
                        {/foreach}
                    </fieldset>
                    {/foreach}
                    {Form->field name='accessibility_seal'}
                    {Form->field name='accessibility_evidence'}
                </fieldset>
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Política de privacidade</legend>
                    {Form->field name='privacy_dpo_name'}
                    {Form->field name='privacy_dpo_email'}
                    {Form->field name='privacy_notes'}
                </fieldset>
                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Livro de reclamações</legend>
                    {Form->field name='complaints_book_url'}
                </fieldset>
                <div><button type="submit" class="button">Guardar</button></div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
