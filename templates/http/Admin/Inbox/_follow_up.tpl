{* "Acompanhamento" of the page of a request (form Inbox/Update), in the side
   column: status, who deals with it, deadline and, only for the status
   «Encaminhado», where it was forwarded (shown by CSS, :has()). Needs
   `inbox_item` (FollowsInboxItem::_followInboxItem()). *}
<section class="admin-box inbox-follow-up" aria-labelledby="inbox-follow-up-title">
    <h2 id="inbox-follow-up-title" class="admin-box-title">Acompanhamento</h2>
    <div class="admin-box-body">
        {Form->open form='Inbox/Update'}
            <div class="inbox-follow-up-fields">
                {Form->render field='form_error'}
                {Form->render field='status'}
                <div class="inbox-forwarded">{Form->render field='external_reference'}</div>
                {Form->render field='assignee_id'}
                {Form->render field='due_on'}
                {if $inbox_item->dueDate()}<p class="admin-muted inbox-due-date">Prazo: {Content->date value=$inbox_item->dueDate() format='date'}</p>{/if}
                <div><button type="submit" class="button button-secondary">Guardar alterações</button></div>
            </div>
        {Form->close}
        {if $inbox_item->closed_at}<p class="admin-muted">Fechado a {Content->date value=$inbox_item->closed_at format='datetime'}.</p>{/if}
    </div>
</section>
