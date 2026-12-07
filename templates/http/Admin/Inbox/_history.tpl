{* "Histórico e mensagens" of the page of a request (FollowsInboxItem): the
   timeline (`inbox_history`: the receipt, the status changes, the checks and
   what the module did, the messages to the person and the internal notes,
   each with who and when) and the box to write: a message to the person
   (Inbox/Message, emailed now) or an internal note (Inbox/Note). With
   JavaScript the two are tabs (junta-aberta.js, [data-tabs]); without it, one
   below the other. *}
<section class="admin-box" id="inbox-history" aria-labelledby="inbox-history-title">
    <h2 id="inbox-history-title" class="admin-box-title">Histórico e mensagens</h2>
    <div class="admin-box-body">
        <ol class="inbox-timeline">
            {foreach $inbox_history as $entry}
            <li class="inbox-timeline-entry inbox-timeline-{$entry.kind|escape}">
                <p class="inbox-timeline-when"><time datetime="{Content->isoDate value=$entry.at}">{Content->date value=$entry.at format='short'}</time> · {$entry.who|escape}</p>
                <p class="inbox-timeline-text">{$entry.text|escape}{if $entry.emailed}<span class="inbox-timeline-emailed"> · email enviado ao freguês</span>{/if}</p>
                {if $entry.body !== null}
                <div class="inbox-timeline-body inbox-timeline-body-{$entry.kind|escape}">
                    {if $entry.kind === 'note'}<p class="sr-only">Nota interna, só para a junta:</p>{/if}
                    {Content->paragraphs text=$entry.body}
                </div>
                {/if}
            </li>
            {/foreach}
        </ol>

        <div class="inbox-compose" data-tabs="Escrever">
            <div class="inbox-compose-panel" data-tab-panel>
                <h3 class="inbox-compose-heading" data-tab-heading>Responder ao freguês</h3>
                {Form->open form='Inbox/Message'}
                    <div class="inbox-compose-fields">
                        {Form->render field='form_error'}
                        {Form->render field='body'}
                        <div><button type="submit" class="button">Enviar ao freguês</button></div>
                    </div>
                {Form->close}
            </div>
            <div class="inbox-compose-panel" data-tab-panel>
                <h3 class="inbox-compose-heading" data-tab-heading>Nota interna</h3>
                {Form->open form='Inbox/Note'}
                    <div class="inbox-compose-fields">
                        {Form->render field='form_error'}
                        {Form->render field='body'}
                        <div><button type="submit" class="button button-secondary">Guardar nota</button></div>
                    </div>
                {Form->close}
            </div>
        </div>
    </div>
</section>
