{block name='content'}
<div class="content py-48">
    <h1 class="text-2xl-bold text-neutral-900">Recrutamento</h1>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Os procedimentos concursais da junta de freguesia: o aviso de abertura, as listas de candidatos, as atas do júri e a lista de ordenação final. O aviso completo e a candidatura estão também na Bolsa de Emprego Público.</p>

    <section aria-labelledby="recruitment-open" class="mt-40">
        <h2 id="recruitment-open" class="text-xl-bold text-neutral-900">Candidaturas abertas</h2>
        {if $open}
        <ul class="mt-24 flex flex-col gap-24 list-none">
            {foreach $open as $procedure}
            <li class="border-b-2 border-neutral-200 pb-24">{include file="file:`$smarty.current_dir`/_item.tpl"}</li>
            {/foreach}
        </ul>
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Não há candidaturas abertas de momento.</p>
        {/if}
    </section>

    <section aria-labelledby="recruitment-previous" class="mt-48">
        <h2 id="recruitment-previous" class="text-xl-bold text-neutral-900">Procedimentos anteriores e em curso</h2>
        {if $previous}
        <ul class="mt-24 flex flex-col gap-24 list-none">
            {foreach $previous as $procedure}
            <li class="border-b-2 border-neutral-200 pb-24">{include file="file:`$smarty.current_dir`/_item.tpl"}</li>
            {/foreach}
        </ul>
        {include file='shared/_pagination.tpl'}
        {else}
        <p class="mt-16 text-m-regular text-neutral-800">Ainda não há outros procedimentos no site.</p>
        {/if}
    </section>
</div>
{/block}
