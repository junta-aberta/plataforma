{* Recording a report made by phone, in a meeting, by email or by letter. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/denuncias">← Canal de denúncia</a></p>
    <h1 class="admin-page-title">Registar uma denúncia</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Uma denúncia feita por telefone ou numa reunião regista-se, com o consentimento de quem denunciou, pela transcrição ou pela ata, que a pessoa pode ver, corrigir e aprovar (Lei n.º 93/2021, artigo 20.º). Depois de guardar, a página mostra a referência e a chave para lhe dar.</p>
    <div class="mt-24">
        {Form->open form='Whistleblowing.Report/Submit'}
            <div class="admin-form-fields">
                {Form->field name='channel'}
                {Form->field name='received_on'}
                {Form->field name='category'}
                {Form->field name='description'}
                {Form->field name='involved'}
                {Form->field name='anonymous'}
                {Form->field name='name'}
                {Form->field name='email'}
                {Form->field name='phone'}
                <div><button type="submit" class="button">Registar</button></div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
