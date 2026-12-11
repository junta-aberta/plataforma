{* The data of a process of the acao social. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb">{if $household}<a href="/gestao/acao-social/{$household->id}">← Processo n.º {$household->number}</a>{else}<a href="/gestao/acao-social">← Ação social</a>{/if}</p>
    <h1 class="admin-page-title">{if $household}Dados do processo n.º {$household->number}{else}Novo processo{/if}</h1>
    <div class="mt-24">
        {Form->open form='AcaoSocial.Household/Main'}
            <div class="admin-form-fields">
                {Form->field name='holder_name'}
                {Form->field name='nif'}
                {Form->field name='phone'}
                {Form->field name='email'}
                {Form->field name='address'}
                {Form->field name='members_text'}
                {Form->field name='monthly_income'}
                {Form->field name='referred_by'}
                {Form->field name='situation'}
                {Form->field name='opened_on'}
                {Form->field name='review_on'}
                {Form->field name='informed_on'}
                {Form->field name='status'}
                {Form->field name='closed_reason'}
                <div class="flex flex-wrap gap-16"><button type="submit" class="button">Guardar</button></div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
