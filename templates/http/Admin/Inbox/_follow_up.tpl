{* Follow-up of a request of the inbox (form Inbox/Update), on the module's page
   of the request. Needs `inbox_item` (FollowsInboxItem::_followInboxItem()). *}
<section aria-labelledby="inbox-follow-up">
    <h2 id="inbox-follow-up" class="text-l-bold">Acompanhamento</h2>
    <dl class="mt-16 grid grid-cols-[auto_1fr] gap-x-24 gap-y-8 text-m-regular">
        <dt class="font-semibold">Estado</dt>
        <dd><span class="status-badge status-{$inbox_item->status|escape}">{$inbox_item->statusLabel()|escape}</span></dd>
        <dt class="font-semibold">Prazo</dt>
        <dd>{if $inbox_item->dueDate()}{Content->date value=$inbox_item->dueDate() format='date'}{if $inbox_item->isOverdue()} <strong>(passou)</strong>{/if}{else}—{/if}</dd>
        {if $inbox_item->closed_at}
        <dt class="font-semibold">Fechado</dt>
        <dd>{Content->date value=$inbox_item->closed_at format='datetime'}</dd>
        {/if}
    </dl>
    <div class="mt-24">
        {Form->open form='Inbox/Update'}
            <div class="flex flex-col gap-24">
                {Form->render field='form_error'}
                {Form->render field='status'}
                {Form->render field='assignee_id'}
                {Form->render field='due_on'}
                {Form->render field='external_reference'}
                {Form->render field='response'}
                {Form->render field='internal_notes'}
                <div>
                    <button type="submit" class="button">Guardar</button>
                </div>
            </div>
        {Form->close}
    </div>
</section>
