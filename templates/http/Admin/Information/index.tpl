{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold">Informação legal</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">A plataforma escreve a <a href="/acessibilidade">declaração de acessibilidade</a> e a <a href="/privacidade">política de privacidade</a> do site com os dados da freguesia e os módulos ativos. Aqui indica o que só a junta sabe. As ligações aparecem no rodapé de todas as páginas.</p>
    {include file='shared/_flash.tpl'}
    <div class="mt-32 max-w-prose">
        {Form->open form='Tenant/Information'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Declaração de acessibilidade</legend>
                    {Form->render field='accessibility_status'}
                    {Form->render field='accessibility_evaluated_on'}
                    {Form->render field='accessibility_issues'}
                    <p class="field-description">O Observatório Português da Acessibilidade Web considera a declaração completa com, pelo menos, uma avaliação automática e uma avaliação manual, cada uma com a ligação para o seu relatório.</p>
                    {foreach $evaluation_kinds as $kind => $definition}
                    <fieldset class="flex flex-col gap-24 panel">
                        <legend class="text-m-bold">{$definition.title|escape}{if !$definition.required} (recomendado){/if}</legend>
                        {Form->render field="`$kind`_date"}
                        {Form->render field="`$kind`_report_url"}
                        {Form->render field="`$kind`_report_title"}
                        {foreach $definition.fields as $field => $name}
                        {Form->render field="`$kind`_`$field`"}
                        {/foreach}
                    </fieldset>
                    {/foreach}
                    {Form->render field='accessibility_seal'}
                    {Form->render field='accessibility_evidence'}
                </fieldset>
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Política de privacidade</legend>
                    {Form->render field='privacy_dpo_name'}
                    {Form->render field='privacy_dpo_email'}
                    {Form->render field='privacy_notes'}
                </fieldset>
                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Livro de reclamações</legend>
                    {Form->render field='complaints_book_url'}
                </fieldset>
                <div><button type="submit" class="button">Guardar</button></div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
