{* A booking at the desk or by phone: the free times of the day (without the
   notice), the person and the subject. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/marcacoes?dia={$date|escape:'url'}">← Marcações de atendimento</a></p>
    <h1 class="admin-page-title">Nova marcação</h1>
    <p class="mt-8 text-m-regular">{$date_label|escape}.</p>
    {if $settings.subjects === []}
    <p class="mt-16 text-m-regular">Escreva primeiro os assuntos na <a href="/gestao/marcacoes/configuracao">configuração</a>.</p>
    {elseif !$times}
    <p class="mt-16 text-m-regular">Não há horas livres neste dia. <a href="/gestao/marcacoes">Voltar à agenda</a> e escolher outro dia.</p>
    {else}
    <div class="mt-24">
        {Form->open form='Appointments.Appointment/Book'}
            <div class="admin-form-fields">
                {Form->field name='subject'}
                <div class="appointment-times">{Form->field name='time'}</div>
                {Form->field name='name'}
                {Form->field name='phone'}
                {Form->field name='email'}
                {Form->field name='notes'}
                <div class="flex flex-wrap gap-16"><button type="submit" class="button">Guardar</button></div>
            </div>
        {Form->close}
    </div>
    {/if}
</div>
{/block}
