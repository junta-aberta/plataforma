{* The pharmacy on duty today, in the side column of the home page
   ($section.items: shift and pharmacy). *}
<section aria-labelledby="home-pharmacies" class="panel">
    <h2 id="home-pharmacies" class="text-l-bold">Farmácia de serviço hoje</h2>
    <ul class="mt-16 flex flex-col gap-16 list-none text-m-regular">
        {foreach $section.items as $item}
        <li>
            <p class="font-semibold">{$item.pharmacy->name|escape}</p>
            {if $item.pharmacy->address}<p>{$item.pharmacy->address|escape}</p>{/if}
            {if $item.pharmacy->phone}<p><a href="tel:{$item.pharmacy->phoneLink()|escape}">{$item.pharmacy->phone|escape}</a> {Content->phoneNote number=$item.pharmacy->phone}</p>{/if}
            {if $item.shift->notes}<p class="text-s-regular text-neutral-800">{$item.shift->notes|escape}</p>{/if}
        </li>
        {/foreach}
    </ul>
    <p class="mt-16 text-s-regular">Confirme por telefone antes de se deslocar. <a href="/farmacias">Ver a escala</a></p>
</section>
