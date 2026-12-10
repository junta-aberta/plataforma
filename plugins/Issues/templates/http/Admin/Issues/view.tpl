{block name='content'}
<div class="content">
    {include file='Admin/Inbox/_request_head.tpl'}

    <div class="inbox-request">
        <div class="inbox-request-main">
            <section class="admin-box" aria-labelledby="issue-details">
                <h2 id="issue-details" class="admin-box-title">Ocorrência</h2>
                <div class="admin-box-body">
                    <dl class="admin-dl">
                        <dt>Tipo</dt>
                        <dd>{$issue->categoryLabel()|escape}</dd>
                        <dt>Local</dt>
                        <dd>
                            {$issue->address|escape}
                            {if $issue->landmark}<br>{$issue->landmark|escape}{/if}
                            {if $issue->hasLocation()}
                            <br><a href="{$issue->mapUrl()|escape}" rel="noopener noreferrer" target="_blank">Ver a localização no OpenStreetMap<span class="sr-only"> (abre noutra janela)</span></a>
                            {if $issue->location_accuracy}<span class="admin-muted"> (precisão de cerca de {$issue->location_accuracy} m)</span>{/if}
                            {/if}
                            {if $street_map}
                            <div class="mt-8">{include file='shared/_street_map.tpl' readonly=true}</div>
                            {/if}
                        </dd>
                        <dt>Reportada por</dt>
                        <dd>{$issue->reporter_name|escape}<br><a href="mailto:{$issue->reporter_email|escape}">{$issue->reporter_email|escape}</a></dd>
                        <dt>Descrição</dt>
                        <dd>{Content->paragraphs text=$issue->description}</dd>
                    </dl>
                </div>
            </section>

            <section class="admin-box" aria-labelledby="issue-photos">
                <h2 id="issue-photos" class="admin-box-title">Fotografias</h2>
                <div class="admin-box-body">
                    {if $photos}
                    <ul class="inbox-photos">
                        {foreach $photos as $photo}
                        <li>
                            <a href="/ficheiros/{$photo->uuid|escape}" target="_blank" rel="noopener">
                                <img src="/ficheiros/{$photo->uuid|escape}" alt="Fotografia {$photo@iteration} da ocorrência (abre noutra janela)" loading="lazy">
                            </a>
                        </li>
                        {/foreach}
                    </ul>
                    {else}
                    <p class="admin-muted">Quem reportou não juntou fotografias.</p>
                    {/if}
                </div>
            </section>

            {include file='Admin/Inbox/_history.tpl'}
        </div>

        <aside class="inbox-request-side" aria-label="Tratar do pedido">
            {include file='Admin/Inbox/_next_step_conclude.tpl'}
            {include file='Admin/Inbox/_follow_up.tpl'}
        </aside>
    </div>
</div>
{/block}
