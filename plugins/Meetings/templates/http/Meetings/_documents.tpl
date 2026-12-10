{* Documents of a meeting ($meeting_documents: kind => list of {row, file}),
   grouped by kind (convocatória, ata, outros), each one a link to the file
   with its type and size. $heading_level: 2 on the meeting's page, 3 in the
   list. *}
{$kind_labels = ['convocation' => 'Convocatória', 'minutes' => 'Ata', 'other' => 'Outros documentos']}
<ul class="meeting-documents">
    {foreach $meeting_documents as $kind => $items}
    {foreach $items as $document}
    <li>
        {include file='shared/_icon.tpl' name='document' size=20}
        <span><a href="/ficheiros/{$document.file->uuid|escape}">{if $kind === 'other'}{$document.file->original_name|escape}{else}{$kind_labels[$kind]}{if isset($meeting)}<span class="sr-only"> da {$meeting->titleInSentence()|escape}, {Content->date value=$meeting->starts_at}</span>{/if}{/if}</a>
        <span class="text-s-regular text-neutral-700">({Content->fileInfo name=$document.file->original_name bytes=$document.file->size})</span></span>
    </li>
    {/foreach}
    {/foreach}
</ul>
