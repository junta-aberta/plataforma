{* The procedures with applications open or about to open, in the side
   column of the home page ($section.procedures). *}
<section aria-labelledby="home-recruitment" class="panel">
    <h2 id="home-recruitment" class="text-l-bold">Recrutamento</h2>
    <ul class="mt-16 flex flex-col gap-16 list-none text-m-regular">
        {foreach $section.procedures as $procedure}
        {$status = $procedure->status()}
        <li>
            <a href="{$procedure->url()|escape}" class="font-semibold">{$procedure->title|escape}</a>
            <p class="text-s-regular text-neutral-800">{$status.label|escape}</p>
        </li>
        {/foreach}
    </ul>
    <p class="mt-16 text-s-regular"><a href="/recrutamento">Ver todos os procedimentos</a></p>
</section>
