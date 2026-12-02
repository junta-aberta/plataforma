{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold">Dados da freguesia</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O que aparece no cabeçalho e no rodapé do site, nos emails e nos atestados. O endereço do site, o concelho e o distrito são definidos pela plataforma.</p>
    {include file='shared/_flash.tpl'}
    {if $color_warnings}
    <div class="mt-24 form-alert">
        <p>As cores foram ajustadas para se lerem bem:</p>
        <ul class="mt-8 list-disc pl-24">
            {foreach $color_warnings as $warning}<li>{$warning|escape}</li>{/foreach}
        </ul>
    </div>
    {/if}
    <div class="mt-32 max-w-prose">
        {Form->open form='Tenant/Settings'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='name'}
                {Form->render field='email'}
                {Form->render field='phone'}
                {Form->render field='address'}
                {Form->render field='opening_hours'}
                {Form->render field='municipal_holiday_rule'}
                {Form->render field='municipal_holiday_date'}

                <fieldset class="flex flex-col gap-24">
                    <legend class="text-l-bold">Identidade</legend>
                    {Form->render field='primary_color'}
                    {Form->render field='secondary_color'}
                    <div class="field-group">
                        <label for="tenant-coat-of-arms" class="field-label">Brasão</label>
                        <p id="tenant-coat-of-arms-description" class="field-description">{if $tenant->coat_of_arms_path}Escolha um ficheiro só para substituir o atual. {/if}PNG, JPG ou WebP, até 2 MB, de preferência com fundo transparente.</p>
                        {if $tenant->coat_of_arms_path}<img src="/{$tenant->coat_of_arms_path|escape}" alt="Brasão atual" class="mt-8 h-64 w-auto">{/if}
                        <input type="file" id="tenant-coat-of-arms" name="coat_of_arms[]" accept="{$coat_of_arms_accept|escape}" class="field-file" aria-describedby="tenant-coat-of-arms-description tenant-coat-of-arms-error"{if $coat_of_arms_error} aria-invalid="true"{/if}>
                        <p id="tenant-coat-of-arms-error" class="field-error">{if $coat_of_arms_error}{$coat_of_arms_error|escape}{/if}</p>
                    </div>
                </fieldset>

                <div>
                    <button type="submit" class="button">Guardar</button>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
