{block name='content'}
<div class="content">
    <h1 class="admin-page-title">Dados da freguesia</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">O que aparece no cabeçalho e no rodapé do site, nos emails e nos atestados. O endereço do site, o concelho e o distrito são definidos pela plataforma.</p>
    {include file='shared/_flash.tpl'}
    {if $color_warnings}
    <div class="mt-24 callout is-info">
        <p>Para os textos se lerem bem (contraste AAA, de pelo menos 7:1, como pede o Ágora), o site usa nalguns sítios um tom mais claro ou mais escuro das cores escolhidas:</p>
        <ul class="mt-8 list-disc pl-24">
            {foreach $color_warnings as $warning}<li>{$warning|escape}</li>{/foreach}
        </ul>
    </div>
    {/if}
    <div class="mt-24">
        {Form->open form='Tenant/Settings'}
            <div class="admin-form-fields">
                {Form->field name='name'}
                {Form->field name='email'}
                {Form->field name='phone'}
                {Form->field name='address'}
                <p class="text-m-regular">O horário de atendimento, as alterações de horário, os encerramentos e os feriados estão em <a href="/gestao/horario">Horário</a>.</p>
                {Form->field name='municipal_holiday_rule'}
                {Form->field name='municipal_holiday_date'}

                <fieldset class="admin-form-fields" aria-describedby="social-links-description">
                    <legend class="text-l-bold">Redes sociais</legend>
                    <p id="social-links-description" class="field-description">O endereço da página da freguesia em cada rede, se tiver. Aparecem no rodapé e na página de contacto, com o logótipo e o nome da rede. Deixe em branco as que não usa.</p>
                    {Form->field name='social_facebook'}
                    {Form->field name='social_instagram'}
                    {Form->field name='social_youtube'}
                    {Form->field name='social_whatsapp'}
                    {Form->field name='social_tiktok'}
                </fieldset>

                <fieldset class="admin-form-fields">
                    <legend class="text-l-bold">Identidade</legend>
                    {Form->field name='primary_color'}
                    {Form->field name='secondary_color'}
                    {* The scales of the two colours (App\Core\Theme\ColorScale), as the site uses them. *}
                    <div class="color-scales">
                        <p class="field-description">Os tons de cada cor que o site usa (do 50, o mais claro, ao 900), com o mesmo contraste dos tons do Ágora. Mudam com a cor, depois de guardar.</p>
                        {foreach $color_scales as $label => $scale}
                        <div class="color-scale">
                            <p class="text-m-bold">{$label|escape}</p>
                            <ol class="color-scale-steps">
                                {foreach $scale as $step => $hex}
                                <li><span class="color-scale-swatch" style="background-color: {$hex|escape}" aria-hidden="true"></span><span class="color-scale-step">{$step}</span> <span class="color-scale-hex">{$hex|escape}</span></li>
                                {/foreach}
                            </ol>
                        </div>
                        {/foreach}
                    </div>
                    {Form->field name='coat_of_arms'}
                </fieldset>

                {* Style of the site (App\Core\Theme\SiteThemes): a card for each
                   style, with a sketch in the freguesia's colours and a link to
                   preview it on the site (?estilo=, only for the junta admin). *}
                <fieldset class="flex flex-col gap-16" aria-describedby="site-theme-description">
                    <legend class="text-l-bold">Estilo do site</legend>
                    <p id="site-theme-description" class="field-description">Muda as cores do cabeçalho e do menu. Todas as páginas e secções aparecem em qualquer estilo, com as cores e o brasão da freguesia.</p>
                    <div class="theme-options">
                        {foreach $site_themes as $key => $theme}
                        <div class="theme-option">
                            <input type="radio" id="site-theme-{$key}" name="tenant__settings[site_theme]" value="{$key}" class="theme-option-input"{if $key === $current_theme} checked{/if} aria-describedby="site-theme-{$key}-description">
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
                {Form->field name='cover_caption'}

                <div>
                    <button type="submit" class="button">Guardar</button>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
