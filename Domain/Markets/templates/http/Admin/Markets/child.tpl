{* Form page of something of a market (a day, stalls, the notice to the
   vendors): the controller passes the form (`form_name`), the order of its
   fields (`fields`), the button and an optional introduction. *}
{block name='content'}
<div class="content py-48">
    <p class="text-s-regular"><a href="/gestao/feiras/{$market->id}">← {$market->name|escape}</a></p>
    <h1 class="mt-16 text-2xl-bold">{$heading|escape}</h1>
    {if isset($intro)}<p class="mt-8 max-w-prose text-m-regular text-neutral-800">{$intro|escape}</p>{/if}
    <div class="mt-32 max-w-prose">
        {Form->open form=$form_name}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {foreach $fields as $field}
                {Form->render field=$field}
                {/foreach}
                <div class="flex flex-wrap gap-16">
                    <button type="submit" class="button">{$button|escape}</button>
                    <a href="/gestao/feiras/{$market->id}" class="button button-secondary">Cancelar</a>
                </div>
            </div>
        {Form->close}
    </div>
</div>
{/block}
