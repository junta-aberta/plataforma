{* An entry of the directory ($entry), in the public list and on the home page. *}
<p class="text-m-bold">{$entry->name|escape}</p>
{if $entry->description}<p class="mt-8 text-s-regular text-neutral-800">{$entry->description|escape}</p>{/if}
<ul class="mt-8 flex flex-col gap-8 list-none text-s-regular">
    {if $entry->phone}<li>Telefone: <a href="tel:{$entry->phoneLink()|escape}">{$entry->phone|escape}</a></li>{/if}
    {if $entry->email}<li>Email: <a href="mailto:{$entry->email|escape}">{$entry->email|escape}</a></li>{/if}
    {if $entry->address}<li>{$entry->address|escape}</li>{/if}
    {if $entry->opening_hours}<li>Horário: {$entry->opening_hours|escape}</li>{/if}
    {if $entry->website}<li><a href="{$entry->website|escape}" rel="noopener noreferrer">Site<span class="sr-only"> de {$entry->name|escape}</span></a></li>{/if}
</ul>
