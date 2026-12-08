{* New freguesia, in four groups: identification, contacts and colours,
   modules, first junta admin (optional). *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/freguesias">← Freguesias</a></p>
    <h1 class="mt-16 text-2xl-bold">Nova freguesia</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O site fica disponível no domínio assim que o DNS apontar para esta instalação. O resto (horário, brasão, conteúdos) é a junta que o preenche na sua gestão.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Platform/Tenant'}
            <div class="flex flex-col gap-32">
                {Form->field name='form_error'}
                <fieldset class="flex flex-col gap-24">
                    <legend class="mb-16 text-l-bold">Identificação</legend>
                    {Form->field name='name'}
                    {Form->field name='domain'}
                    {Form->field name='slug'}
                    {Form->field name='concelho'}
                    {Form->field name='distrito'}
                    {Form->field name='concelho_code'}
                </fieldset>
                <fieldset class="flex flex-col gap-24">
                    <legend class="mb-16 text-l-bold">Contactos e cores</legend>
                    {Form->field name='email'}
                    {Form->field name='phone'}
                    {Form->field name='address'}
                    {Form->field name='primary_color'}
                    {Form->field name='secondary_color'}
                </fieldset>
                {Form->field name='features'}
                <fieldset class="flex flex-col gap-24">
                    <legend class="mb-16 text-l-bold">Administrador da junta</legend>
                    <p class="-mt-8 text-m-regular text-neutral-800">Opcional: pode convidá-lo depois, na página da freguesia. Recebe o email em nome da freguesia.</p>
                    {Form->field name='admin_name'}
                    {Form->field name='admin_email'}
                </fieldset>
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Criar a freguesia</button>
                    <a href="/freguesias" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
