{* President's message on the home page ($section.excerpt, the first
   paragraph; $section.has_more; $section.president, a member or null). The
   photo is decorative: the name is next to it. *}
<section aria-labelledby="home-president-message" class="home-news president-message">
    <h2 id="home-president-message" class="section-title">Mensagem do presidente</h2>
    <figure class="president-message-body">
        <blockquote class="president-message-text">{Content->paragraphs text=$section.excerpt}</blockquote>
        {if $section.president}
        <figcaption class="president-message-signature">
            {if $section.president->photo_path}<img src="{Images->url path=$section.president->photo_path}" alt="" width="64" height="76" class="president-message-photo">{/if}
            <span><strong>{$section.president->name|escape}</strong><br>{$section.president->role|escape} da Junta de {$tenant->name|escape}</span>
        </figcaption>
        {/if}
    </figure>
    {if $section.has_more}
    <p><a href="/orgaos#mensagem" class="more-link">Ler a mensagem completa{include file='shared/_icon.tpl' name='arrow' size=18}</a></p>
    {/if}
</section>
