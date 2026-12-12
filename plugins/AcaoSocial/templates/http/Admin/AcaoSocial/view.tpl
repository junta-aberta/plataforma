{* A process of the acao social: the household, the supports and the
   contacts, with the forms to add them (with the permission to edit). *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/acao-social">← Ação social</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">Processo n.º {$household->number}: {$household->holder_name|escape}</h1>
        {if $can_edit}<a href="/gestao/acao-social/{$household->id}/editar" class="button button-secondary">Editar os dados</a>{/if}
    </div>
    {include file='shared/_flash.tpl'}
    <dl class="mt-16 grid gap-12 xl:grid-cols-3 text-m-regular">
        <div><dt class="text-s-regular text-neutral-800">Estado</dt><dd>{$household->statusLabel()|escape}{if $household->closed_on} a {Content->date value=$household->closed_on format='date'}{if $household->closed_reason} ({$household->closed_reason|escape}){/if}{/if}</dd></div>
        <div><dt class="text-s-regular text-neutral-800">Aberto a</dt><dd>{Content->date value=$household->opened_on format='date'}{if $household->referred_by}, encaminhado por {$household->referred_by|escape}{/if}</dd></div>
        <div><dt class="text-s-regular text-neutral-800">Revisão</dt><dd>{if $household->review_on}{if $household->isReviewDue($today)}<strong class="text-danger-700">{Content->date value=$household->review_on format='date'}</strong>{else}{Content->date value=$household->review_on format='date'}{/if}{else}Sem data{/if}</dd></div>
        <div><dt class="text-s-regular text-neutral-800">Contactos</dt><dd>{if $household->phone}{$household->phone|escape}{/if}{if $household->email}<br>{$household->email|escape}{/if}{if $household->address}<br>{$household->address|escape}{/if}{if $household->nif}<br>NIF {$household->nif|escape}{/if}</dd></div>
        <div><dt class="text-s-regular text-neutral-800">Agregado ({$household->size()} {if $household->size() === 1}pessoa{else}pessoas{/if})</dt><dd>{foreach $household->memberList() as $member}{$member.name|escape}{if $member.relationship}, {$member.relationship|escape}{/if}{if $member.birth_year} ({$member.birth_year}){/if}<br>{foreachelse}Só quem pede o apoio{/foreach}</dd></div>
        <div><dt class="text-s-regular text-neutral-800">Rendimento mensal</dt><dd>{if $household->monthly_income !== null}{$household->monthly_income|number_format:2:',':' '} €{else}Não indicado{/if}</dd></div>
    </dl>
    {if !$household->informed_on}<p class="mt-16 text-m-regular"><strong>Falta registar o dia em que a pessoa foi informada sobre o tratamento dos dados.</strong></p>{/if}
    {if $household->situation}
    <h2 class="mt-32 text-l-bold">Situação e plano</h2>
    <div class="mt-8 max-w-prose text-m-regular">{Content->paragraphs text=$household->situation}</div>
    {/if}

    <div class="mt-32 grid gap-32 xl:grid-cols-2">
        <section aria-labelledby="apoios">
            <h2 id="apoios" class="text-l-bold">Apoios</h2>
            {if $supports}
            <ul class="mt-16 flex flex-col gap-12 list-none text-m-regular">
                {foreach $supports as $support}
                <li class="panel">
                    <p><span class="font-semibold">{$support_kinds[$support->kind]|default:$support->kind|escape}</span> · {Content->date value=$support->given_on format='date'}{if $support->amount !== null} · {$support->amount|number_format:2:',':' '} €{/if}</p>
                    {if $support->description}<p class="text-s-regular">{$support->description|escape}</p>{/if}
                    {if $can_edit}
                    <form method="post" action="/gestao/acao-social/apoio/{$support->id}/apagar" class="mt-8">
                        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                        <button type="submit" class="admin-link-button">Apagar<span class="sr-only"> o apoio de {Content->date value=$support->given_on format='date'}</span></button>
                    </form>
                    {/if}
                </li>
                {/foreach}
            </ul>
            {else}
            <p class="mt-16 text-m-regular">Ainda não há apoios registados.</p>
            {/if}
            {if $can_edit}
            <h3 class="mt-24 text-m-bold">Registar um apoio</h3>
            <div class="mt-16">
                {Form->open form='AcaoSocial.Support/Main'}
                    <div class="admin-form-fields">
                        {Form->field name='kind'}
                        {Form->field name='given_on'}
                        {Form->field name='amount'}
                        {Form->field name='description'}
                        <div><button type="submit" class="button">Registar o apoio</button></div>
                    </div>
                {Form->close}
            </div>
            {/if}
        </section>
        <section aria-labelledby="contactos">
            <h2 id="contactos" class="text-l-bold">Contactos</h2>
            {if $contacts}
            <ul class="mt-16 flex flex-col gap-12 list-none text-m-regular">
                {foreach $contacts as $contact}
                <li class="panel">
                    <p><span class="font-semibold">{$contact_kinds[$contact->kind]|default:$contact->kind|escape}</span> · {Content->date value=$contact->happened_on format='date'}</p>
                    <div class="mt-8">{Content->paragraphs text=$contact->notes}</div>
                    {if $can_edit}
                    <form method="post" action="/gestao/acao-social/contacto/{$contact->id}/apagar" class="mt-8">
                        <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
                        <button type="submit" class="admin-link-button">Apagar<span class="sr-only"> o contacto de {Content->date value=$contact->happened_on format='date'}</span></button>
                    </form>
                    {/if}
                </li>
                {/foreach}
            </ul>
            {else}
            <p class="mt-16 text-m-regular">Ainda não há contactos registados.</p>
            {/if}
            {if $can_edit}
            <h3 class="mt-24 text-m-bold">Registar um contacto</h3>
            <div class="mt-16">
                {Form->open form='AcaoSocial.Contact/Main'}
                    <div class="admin-form-fields">
                        {Form->field name='kind'}
                        {Form->field name='happened_on'}
                        {Form->field name='notes'}
                        <div><button type="submit" class="button">Registar o contacto</button></div>
                    </div>
                {Form->close}
            </div>
            {/if}
        </section>
    </div>
</div>
{/block}
