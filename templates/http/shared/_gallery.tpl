{* Photo gallery of a content (App\Core\Files\Photos::gallery(): the photos
   other than the cover). Each photo is a link to a large copy: public/js/junta-aberta.js
   opens it in a lightbox; without JavaScript the browser opens the photo.
   Parameters: photos, title (of the content, for the text alternative of a
   photo without a description), first_number (number of the first photo,
   default 2: the cover is the first). *}
{$firstNumber = $first_number|default:2}
{if $photos}
<section class="photo-gallery" aria-labelledby="photo-gallery-title">
    <h2 id="photo-gallery-title" class="text-xl-bold">Fotografias</h2>
    <ul class="photo-gallery-list" data-gallery data-gallery-label="Fotografias de {$title|escape}">
        {foreach $photos as $photo}
        <li>
            <a href="{Images->photoUrl photo=$photo width=1920}" class="photo-gallery-link" data-gallery-item data-caption="{Images->alt photo=$photo title=$title number=$photo@index+$firstNumber}">
                {Images->img photo=$photo title=$title number=$photo@index+$firstNumber sizes='(min-width: 768px) 240px, 50vw' class='photo-gallery-image'}
            </a>
        </li>
        {/foreach}
    </ul>
</section>
{/if}
