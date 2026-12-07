{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/cortes">← Cortes</a></p>
    <h1 class="admin-page-title">Cortes da E-REDES</h1>
    <div class="mt-8 max-w-prose flex flex-col gap-8 text-m-regular text-neutral-800">
        <p>A E-REDES publica nos seus dados abertos os cortes de eletricidade programados, por código postal. Todas as manhãs a plataforma lê os da freguesia e junta-os aqui, à espera de aprovação: só aparecem no site, e só seguem por email às pessoas inscritas, depois de a junta os aprovar.</p>
        <p>Os nomes têm de ser os da E-REDES. A freguesia só aparece nas sugestões quando tem cortes previstos.</p>
        {if $imported_at}<p class="text-s-regular">Última importação: {Content->date value=$imported_at format='datetime'}.</p>{/if}
    </div>
    <div class="mt-24">
        {Form->open form='Outages.EredesSettings/Main'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='municipality'}
                {Form->render field='parish'}
                {if $parishes}
                <datalist id="eredes-parishes">
                    {foreach $parishes as $parish}
                    <option value="{$parish|escape}"></option>
                    {/foreach}
                </datalist>
                {/if}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="/gestao/cortes" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
    <p class="mt-32 max-w-prose text-s-regular text-neutral-800">Fonte: {$attribution|escape}.</p>
</div>
{/block}
