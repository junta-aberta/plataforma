{* Editor of a news item, as the editor of a CMS (design "Junta Aberta · Área
   de gestão", DesktopEditor): the title, the formatted text and the summary;
   on the side, the box "Publicar" (state, when, visibility, save a draft,
   preview, move to the trash, publish/schedule or send for review), the
   featured image (point of interest over the preview, description or
   "decorativa", replace, remove) and the options (featured on the home page,
   category).

   Each submit button says what the save does with its formaction
   (?acao=rascunho|publicar|rever); the first, invisible one, is the default of
   Enter in a field: it keeps the state. "Pré-visualizar" posts the form to the
   preview, in a new tab, without saving. "Mover para o lixo" submits the
   Action form (rendered once, outside this one).
   public/js/junta-aberta.js: the automatic save of a draft, the dates of
   "Agendar" and the label of the main button, the counter of the summary, the
   preview of a chosen image, the description of a decorative image. *}
{block name='content'}
{Form->open form='News.NewsItem/Action'}{$action_form_id = "form-`$form->id()`"}{Form->close}
{$state = $entity->state()}
{$is_out = $entity->id && $entity->isPublishedOrScheduled()}
<div class="flex flex-col gap-16" data-news-editor{if $entity->id && !$locked && ($state == 'draft' || $state == 'pending')} data-autosave-url="{$content_url}/{$entity->id}/guardar-rascunho" data-autosave-seconds="{$autosave_seconds}"{/if}>
    <div class="admin-page-head admin-editor-head">
        <div>
            <p class="admin-breadcrumb"><a href="{$content_url}">Notícias</a> <span aria-hidden="true" class="admin-muted">›</span></p>
            <h1 class="admin-page-title">{if $entity->id}Editar notícia{else}Nova notícia{/if}</h1>
        </div>
        <p class="text-s-regular admin-muted" role="status" data-autosave-status>{$saved_label|escape}</p>
    </div>
    {include file='shared/_flash.tpl'}

    {Form->open form='News.NewsItem/Main'}
        <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Guardar</button>
        <div class="flex flex-col gap-16">
            <div class="admin-editor">
                <div class="flex min-w-0 flex-col gap-24">
                    <div class="admin-editor-title">{Form->field name='title'}</div>
                    <div class="admin-editor-body">{Form->field name='body'}</div>
                    {Form->field name='summary'}
                </div>

                <aside aria-label="Publicação e opções" class="flex flex-col gap-16">
                    <section class="admin-box" aria-labelledby="news-publish-title">
                        <h2 id="news-publish-title" class="admin-box-title">Publicar</h2>
                        <div class="admin-box-body flex flex-col gap-16">
                            <p class="admin-publish-state"><span>Estado</span><strong>{$entity->statusLabel()|escape}</strong></p>
                            {if $locked}
                            <p class="field-warning">Esta notícia está publicada: só o executivo ou o administrador da junta a pode alterar.</p>
                            {/if}
                            <div class="publish-when" data-publish-when>
                                {Form->field name='when'}
                                <div class="publish-schedule" data-publish-schedule>
                                    {Form->field name='publish_date'}
                                    {Form->field name='publish_time'}
                                </div>
                            </div>
                            {if $can_publish}{Form->field name='visibility'}{/if}
                            {* The freguesia's Facebook page (News\NewsFacebook): posted once, when the
                               news item is out; the result, or the box to mark it. *}
                            {if $entity->facebook_post_id}
                            <p class="text-s-regular">Publicada no Facebook a {Content->date value=$entity->facebook_posted_at format='datetime'}. <a href="https://www.facebook.com/{$entity->facebook_post_id|escape:'url'}" target="_blank" rel="noopener">Ver no Facebook<span class="sr-only"> (abre noutro separador)</span></a></p>
                            {elseif $entity->facebook_error && $entity->facebook_share}
                            <div class="field-warning">
                                <p>Não foi publicada no Facebook: {$entity->facebook_error|escape}</p>
                                {if $facebook_page && $entity->isOut() && $entity->status === 'published'}
                                <p class="mt-8"><button type="submit" form="{$action_form_id|escape}" formaction="{$content_url}/{$entity->id}/facebook" class="admin-link-button">Tentar de novo</button></p>
                                {elseif !$facebook_page && $can_publish}
                                <p class="mt-8">A página do Facebook não está ligada: o administrador da junta liga-a em Configuração, Facebook.</p>
                                {/if}
                            </div>
                            {elseif $facebook_page}
                            {Form->field name='facebook_share'}
                            {if $entity->facebook_share && $entity->isOut() && $entity->status === 'published'}
                            <p class="text-s-regular">Ainda não foi publicada no Facebook. <button type="submit" form="{$action_form_id|escape}" formaction="{$content_url}/{$entity->id}/facebook" class="admin-link-button">Publicar agora no Facebook</button></p>
                            {/if}
                            {/if}
                            {if !$locked}
                            <div class="admin-publish-actions">
                                <button type="submit" formaction="?acao=rascunho" class="button button-secondary">{if $is_out}Mudar para rascunho{else}Guardar rascunho{/if}</button>
                                <button type="submit" formaction="{if $entity->id}{$content_url}/{$entity->id}/pre-visualizar{else}{$content_url}/pre-visualizar{/if}" formtarget="_blank" class="button button-secondary">Pré-visualizar<span class="sr-only"> (abre noutro separador)</span></button>
                            </div>
                            {else}
                            <div class="admin-publish-actions">
                                <a href="{$content_url}/{$entity->id}/pre-visualizar" target="_blank" class="button button-secondary">Pré-visualizar<span class="sr-only"> (abre noutro separador)</span></a>
                            </div>
                            {/if}
                            {if $entity->id}
                            <p class="text-s-regular admin-muted">
                                {if $entity->author_id && isset($people[$entity->author_id])}Criada por {$people[$entity->author_id]|escape}{else}Criada{/if} a {Content->date value=$entity->created}.
                                {if $entity->updated_by && isset($people[$entity->updated_by])}Alterada por {$people[$entity->updated_by]|escape} a {Content->date value=$entity->updated|default:$entity->created format='datetime'}.{/if}
                                {if $entity->isOut()}<br><a href="/noticias/{$entity->slug|escape}" target="_blank">Ver no site<span class="sr-only"> (abre noutro separador)</span></a>{/if}
                                {* A published news item (not a private one) shared on the freguesia's
                                   page: the share dialog of Facebook with the address; the card comes
                                   from the Open Graph tags of the page (App\Core\Content\OpenGraph). *}
                                {if $entity->isOut() && $entity->status === 'published'} · <a href="https://www.facebook.com/sharer/sharer.php?u={('https://'|cat:$tenant->domain|cat:'/noticias/'|cat:$entity->slug)|escape:'url'}" target="_blank" rel="noopener">Partilhar no Facebook<span class="sr-only"> (abre noutro separador)</span></a>{/if}
                            </p>
                            {/if}
                        </div>
                        <div class="admin-box-foot">
                            {if $entity->id && !$locked}
                            <button type="submit" form="{$action_form_id|escape}" formaction="{$content_url}/{$entity->id}/lixo" class="admin-link-button admin-danger-link text-s-regular">Mover para o lixo</button>
                            {else}
                            <a href="{$content_url}" class="text-s-regular">Cancelar</a>
                            {/if}
                            {if !$locked}
                                {if $can_publish}
                                <button type="submit" formaction="?acao=publicar" class="button" data-publish-button data-label-now="{if $is_out}Atualizar{else}Publicar{/if}" data-label-schedule="Agendar">{if $entity->when == 'schedule'}Agendar{elseif $is_out}Atualizar{else}Publicar{/if}</button>
                                {else}
                                <button type="submit" formaction="?acao=rever" class="button">Enviar para revisão</button>
                                {/if}
                            {/if}
                        </div>
                    </section>

                    <section class="admin-box" aria-labelledby="news-image-title" data-image-field data-large-min-width="{$image_large_min.width}" data-large-min-height="{$image_large_min.height}"{if $current_image} data-has-image{/if}>
                        <h2 id="news-image-title" class="admin-box-title">Imagem de destaque</h2>
                        <div class="admin-box-body flex flex-col gap-16">
                            {Form->field name='image_focus'}
                            <p id="news-image-focus-help" class="field-description" data-focus-help{if !$current_image} hidden{/if}>Escolha o ponto de interesse: é a parte que nunca fica cortada nas listas e no telemóvel. Agora: <strong class="text-neutral-900" data-focus-current>{$focus_label|escape}</strong>.</p>
                            {if $image_warning}<p class="field-warning">{$image_warning|escape}</p>{/if}
                            <p id="content-image-size" class="field-warning" data-image-size-warning aria-live="polite" hidden></p>
                            {Form->field name='image'}
                            <p class="field-description">Para {$image_large_use|escape}, pelo menos {$image_large_min.width} × {$image_large_min.height} píxeis, na horizontal.</p>
                            {* Without an image, public/js/junta-aberta.js hides the description until a file is sent (without JavaScript it stays visible). *}
                            <div class="flex flex-col gap-16" data-image-details>
                                {Form->field name='image_alt'}
                                {Form->field name='image_decorative'}
                            </div>
                            {if $current_image}
                            <div class="admin-image-actions">
                                {Form->field name='remove_image'}
                            </div>
                            {/if}
                        </div>
                    </section>

                    <section class="admin-box" aria-labelledby="news-options-title">
                        <h2 id="news-options-title" class="admin-box-title">Opções</h2>
                        <div class="admin-box-body flex flex-col gap-16">
                            {if $featured_available}{Form->field name='featured'}{/if}
                            {Form->field name='category_id'}
                            <p class="admin-breadcrumb"><a href="{$content_url}/categorias">Gerir as categorias</a></p>
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    {Form->close}
</div>
{/block}
