{* "Contactos úteis" in the side column of the home page: the published entries
   marked for it ($section.items), name and phone, and one note of what the
   calls cost ($section.call_note, PhoneNumbers::listNote()). *}
<section aria-labelledby="home-directory" class="useful-contacts">
    <h2 id="home-directory" class="useful-contacts-title">Contactos úteis</h2>
    <dl class="useful-contacts-list">
        {foreach $section.items as $entry}
        <dt>{$entry->name|escape}</dt>
        <dd>{if $entry->phone}<a href="tel:{$entry->phoneLink()|escape}">{$entry->phone|escape}</a>{else}<a href="/diretorio">Ver</a>{/if}</dd>
        {/foreach}
    </dl>
    <p class="useful-contacts-note">{if $section.call_note}{$section.call_note|escape} {/if}<a href="/diretorio">Ver todos os contactos</a></p>
</section>
