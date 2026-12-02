{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="{$content_url}">← Destaques</a></p>
    <h1 class="mt-16 text-2xl-bold">{if $entity->id}Editar destaque{else}Novo destaque{/if}</h1>
    <div class="mt-32 max-w-prose">
        {Form->open form='Highlights.Highlight/Main'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='title'}
                {Form->render field='subtitle'}
                {Form->render field='link_url'}
                <div class="field-group">
                    <label for="highlight-image" class="field-label">Imagem{if !$current_image}<span class="field-required" aria-hidden="true"> *</span>{/if}</label>
                    <p id="highlight-image-description" class="field-description">JPG, PNG ou WebP, até 5 MB, na horizontal (por exemplo 1200 × 675). O título aparece por baixo da imagem: não precisa de texto na imagem.{if $current_image} Escolha outra só para a substituir.{/if}</p>
                    {if $current_image}<img src="/{$current_image|escape}" alt="Imagem atual" class="mt-8 w-full max-w-[480px] h-auto rounded">{/if}
                    <input type="file" id="highlight-image" name="image[]" accept="{$image_accept|escape}" class="field-file" aria-describedby="highlight-image-description highlight-image-error"{if !$current_image} required{/if}{if $image_error} aria-invalid="true"{/if}>
                    <p id="highlight-image-error" class="field-error">{if $image_error}{$image_error|escape}{/if}</p>
                </div>
                {Form->render field='published'}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">Guardar</button>
                    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
