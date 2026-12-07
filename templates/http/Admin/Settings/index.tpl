{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Dados da freguesia</h1>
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
    <div class="mt-24">
        {Form->open form='Tenant/Settings'}
            <div class="admin-form-fields">
                {Form->render field='form_error'}
                {Form->render field='name'}
                {Form->render field='email'}
                {Form->render field='phone'}
                {Form->render field='address'}
                <p class="text-m-regular">O horário de atendimento, os dias especiais e os feriados estão em <a href="/gestao/horario">Horário</a>.</p>
                {Form->render field='municipal_holiday_rule'}
                {Form->render field='municipal_holiday_date'}

                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Identidade</legend>
                    {Form->render field='primary_color'}
                    {Form->render field='secondary_color'}
                    {include file='Admin/shared/_file_chooser.tpl' fc_id='tenant-coat-of-arms' fc_name='coat_of_arms[]' fc_accept=$coat_of_arms_accept fc_label='Brasão' fc_icon='image' fc_choose='Escolher brasão' fc_choose_other='Escolher outro brasão' fc_hint='PNG, JPG ou WebP, até 2 MB, de preferência com fundo transparente.' fc_error=$coat_of_arms_error fc_current_image=$tenant->coat_of_arms_path|default:'' fc_current_alt='Brasão atual'}
                </fieldset>

                {* Style of the site (App\Core\Theme\SiteThemes): a card for each
                   style, with a sketch in the freguesia's colours and a link to
                   preview it on the site (?estilo=, only for the junta admin). *}
                <fieldset class="flex flex-col gap-16" aria-describedby="site-theme-description">
                    <legend class="text-l-bold">Estilo do site</legend>
                    <p id="site-theme-description" class="field-description">Muda o cabeçalho, o menu e o topo da página inicial. Todas as páginas e secções aparecem em qualquer estilo, com as cores e o brasão da freguesia.</p>
                    <div class="theme-options">
                        {foreach $site_themes as $key => $theme}
                        <div class="theme-option">
                            <input type="radio" id="site-theme-{$key}" name="site_theme" value="{$key}" class="theme-option-input"{if $key === $current_theme} checked{/if} aria-describedby="site-theme-{$key}-description">
                            <label for="site-theme-{$key}" class="theme-option-label">
                                <span class="theme-sketch theme-sketch-{$key}" aria-hidden="true">
                                    <span class="theme-sketch-header"></span>
                                    <span class="theme-sketch-menu"></span>
                                    <span class="theme-sketch-top"></span>
                                    <span class="theme-sketch-cards"><span></span><span></span><span></span></span>
                                </span>
                                <span class="theme-option-name">{$theme.label|escape}</span>
                            </label>
                            <p id="site-theme-{$key}-description" class="theme-option-description">{$theme.description|escape}</p>
                            <a href="/?estilo={$key}" target="_blank" class="theme-option-preview">Pré-visualizar «{$theme.label|escape}» <span class="sr-only">(abre noutro separador)</span></a>
                        </div>
                        {/foreach}
                    </div>
                </fieldset>

                {include file='Admin/shared/_image_field.tpl'}

                <div>
                    <button type="submit" class="button">Guardar</button>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
