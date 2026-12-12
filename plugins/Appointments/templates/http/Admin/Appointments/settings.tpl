{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/marcacoes">← Marcações de atendimento</a></p>
    <h1 class="admin-page-title">Configuração das marcações</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">As horas livres saem do <a href="/gestao/horario">horário da junta</a>: os encerramentos e os feriados ficam fechados sem mais nada a fazer.</p>
    <div class="mt-24">
        {Form->open form='Appointments.AppointmentSettings/Main'}
            <div class="admin-form-fields">
                {Form->field name='subjects'}
                {Form->field name='minutes'}
                {Form->field name='desks'}
                {Form->field name='notice_hours'}
                {Form->field name='days_ahead'}
                {Form->field name='info'}
                <div class="flex flex-wrap gap-16"><button type="submit" class="button">Guardar</button></div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
