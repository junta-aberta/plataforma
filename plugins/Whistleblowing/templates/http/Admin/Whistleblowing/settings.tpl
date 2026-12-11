{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/denuncias">← Canal de denúncia</a></p>
    <h1 class="admin-page-title">Configuração do canal de denúncia</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O que escrever aqui aparece na página pública do canal. Quem vê e trata as denúncias são as contas com a permissão «Tratar as denúncias», dada em <a href="/gestao/utilizadores">Utilizadores</a>.</p>
    <div class="mt-24">
        {Form->open form='Whistleblowing.WhistleblowingSettings/Main'}
            <div class="admin-form-fields">
                {Form->field name='other_ways'}
                {Form->field name='handled_by'}
                <div class="flex flex-wrap gap-16"><button type="submit" class="button">Guardar</button></div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
