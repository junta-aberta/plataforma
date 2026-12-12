{* A report: the codes (once, after recording it), what was reported, who
   reported it, the messages and the follow-up. *}
{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/denuncias">← Canal de denúncia</a></p>
    <h1 class="admin-page-title">Denúncia {$report->reference|escape}</h1>
    {include file='shared/_flash.tpl'}
    {if $codes}
    <div role="status" class="mt-16 panel max-w-prose">
        <p class="text-m-bold">Denúncia registada. Dê a referência e a chave a quem denunciou: são a única forma de a acompanhar, e não voltam a aparecer.</p>
        <p class="mt-8 text-m-regular">Referência: <strong class="whistleblowing-code">{$codes.reference|escape}</strong> · Chave: <strong class="whistleblowing-code">{$codes.key|escape}</strong></p>
    </div>
    {/if}
    <div class="mt-24 grid gap-32 xl:grid-cols-2">
        <section aria-labelledby="whistleblowing-report">
            <h2 id="whistleblowing-report" class="text-l-bold">O que foi denunciado</h2>
            <dl class="mt-16 flex flex-col gap-12 text-m-regular">
                <div><dt class="text-s-regular text-neutral-800">Recebida</dt><dd>{Content->date value=$report->received_at format='date'} · {$report->channelLabel()|escape}</dd></div>
                <div><dt class="text-s-regular text-neutral-800">Assunto</dt><dd>{$report->categoryLabel()|escape}</dd></div>
                <div><dt class="text-s-regular text-neutral-800">Descrição</dt><dd>{Content->paragraphs text=$report->description}</dd></div>
                {if $report->involved}<div><dt class="text-s-regular text-neutral-800">Quem está envolvido</dt><dd>{Content->paragraphs text=$report->involved}</dd></div>{/if}
                <div><dt class="text-s-regular text-neutral-800">Quem denunciou</dt><dd>{if $report->isAnonymous()}Anónima{else}{$report->name|escape}{if $report->email}<br>{$report->email|escape}{/if}{if $report->phone}<br>{$report->phone|escape}{/if}{/if}</dd></div>
            </dl>
            <h2 class="mt-32 text-l-bold">Mensagens</h2>
            {if $messages}
            <ol class="mt-16 flex flex-col gap-16">
                {foreach $messages as $message}
                <li class="panel">
                    <p class="text-s-regular text-neutral-800">{if $message->author === 'junta'}Junta{else}Quem denunciou{/if} · {Content->date value=$message->created format='datetime'}</p>
                    <div class="mt-8 text-m-regular">{Content->paragraphs text=$message->body}</div>
                </li>
                {/foreach}
            </ol>
            {else}
            <p class="mt-16 text-m-regular">Ainda não há mensagens.</p>
            {/if}
            <div class="mt-24">
                {Form->open form='Whistleblowing.Report/Message'}
                    <div class="admin-form-fields">
                        {Form->field name='body'}
                        <div><button type="submit" class="button">Enviar mensagem</button></div>
                    </div>
                {Form->close}
            </div>
        </section>
        <section aria-labelledby="whistleblowing-follow-up">
            <h2 id="whistleblowing-follow-up" class="text-l-bold">Seguimento</h2>
            <p class="mt-8 text-m-regular">{if $report->measures_at}Medidas comunicadas a {Content->date value=$report->measures_at format='date'}.{else}Medidas a comunicar até {Content->date value=$due format='date'}.{/if}</p>
            <div class="mt-16">
                {Form->open form='Whistleblowing.Report/Update'}
                    <div class="admin-form-fields">
                        {Form->field name='status'}
                        {Form->field name='measures'}
                        {Form->field name='result'}
                        {Form->field name='legal_hold'}
                        <div><button type="submit" class="button">Guardar</button></div>
                    </div>
                {Form->close}
            </div>
        </section>
    </div>
</div>
{/block}
