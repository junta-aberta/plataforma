{* New freguesia, in four groups: identification, contacts and colours,
   modules, first junta admin (optional). *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/plataforma/freguesias">← Freguesias</a></p>
    <h1 class="mt-16 text-2xl-bold">Nova freguesia</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O site fica disponível no domínio assim que o DNS apontar para esta instalação. O resto (horário, brasão, conteúdos) é a junta que o preenche na sua gestão.</p>
    <div class="mt-32 max-w-prose">
        {Form->open form='Platform/Tenant'}
            <div class="flex flex-col gap-32">
                {Form->render field='form_error'}
                <fieldset class="flex flex-col gap-24">
                    <legend class="mb-16 text-l-bold">Identificação</legend>
                    {Form->render field='name'}
                    {Form->render field='domain'}
                    {Form->render field='slug'}
                    {Form->render field='concelho'}
                    {Form->render field='distrito'}
                    {Form->render field='concelho_code'}
                </fieldset>
                <fieldset class="flex flex-col gap-24">
                    <legend class="mb-16 text-l-bold">Contactos e cores</legend>
                    {Form->render field='email'}
                    {Form->render field='phone'}
                    {Form->render field='address'}
                    {Form->render field='primary_color'}
                    {Form->render field='secondary_color'}
                </fieldset>
                {Form->render field='features'}
                <fieldset class="flex flex-col gap-24">
                    <legend class="mb-16 text-l-bold">Administrador da junta</legend>
                    <p class="-mt-8 text-m-regular text-neutral-800">Opcional: pode convidá-lo depois, na página da freguesia. Recebe o email em nome da freguesia.</p>
                    {Form->render field='admin_name'}
                    {Form->render field='admin_email'}
                </fieldset>
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Criar a freguesia</button>
                    <a href="/plataforma/freguesias" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
