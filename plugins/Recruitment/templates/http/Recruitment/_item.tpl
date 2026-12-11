{* A procedure in the list ($procedure): its status, the post (link to its
   page), the posts and the employment, and the dates of the applications. *}
{$status = $procedure->status()}
<article>
    <p><span class="recruitment-status recruitment-status-{$status.state}">{$status.label|escape}</span></p>
    <h3 class="mt-8 text-l-bold"><a href="{$procedure->url()|escape}">{$procedure->title|escape}</a></h3>
    <p class="mt-8 text-m-regular text-neutral-800">{$procedure->positionsLabel()|escape} · {$procedure->employmentLabel()|escape}</p>
    <p class="mt-4 text-s-regular text-neutral-700">Candidaturas de {Content->date value=$procedure->applications_from} a {Content->date value=$procedure->applications_until}{if $procedure->reference} · {$procedure->reference|escape}{/if}</p>
</article>
