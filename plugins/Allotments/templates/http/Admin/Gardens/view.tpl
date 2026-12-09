{block name='content'}
<div class="content">
    <p class="admin-breadcrumb"><a href="/gestao/hortas">← Hortas comunitárias</a></p>
    <div class="admin-page-head">
        <h1 class="admin-page-title">{$garden->name|escape}</h1>
        <div class="flex flex-wrap gap-16">
            <a href="/gestao/hortas/{$garden->id}/editar" class="button button-secondary">Editar</a>
            <a href="/gestao/hortas/{$garden->id}/apagar" class="button button-secondary">Apagar</a>
        </div>
    </div>
    {include file='shared/_flash.tpl'}
    <p class="mt-8 text-m-regular text-neutral-800">{if $garden->published}Visível no site{else}Escondida do site{/if} · Candidaturas {if $garden->applications_open}abertas{else}fechadas{/if}</p>

    <section aria-labelledby="garden-waiting" class="mt-48">
        <h2 id="garden-waiting" class="text-xl-bold">Lista de espera</h2>
        {if $waiting}
        <ol class="mt-16 flex flex-col gap-8 text-m-regular list-decimal pl-24">
            {foreach $waiting as $application}
            <li><a href="/gestao/hortas/candidaturas/{$application->id}">{$application->name|escape}</a> · candidatura n.º {$application->number}, desde {Content->date value=$application->confirmed_at format='date'}</li>
            {/foreach}
        </ol>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Ninguém à espera.</p>
        {/if}
    </section>

    <section aria-labelledby="garden-plots" class="mt-48">
        <div class="flex flex-wrap items-center justify-between gap-16">
            <h2 id="garden-plots" class="text-xl-bold">Talhões</h2>
            <div class="flex flex-wrap gap-16">
                <a href="/gestao/hortas/{$garden->id}/talhoes/novos" class="button button-secondary">Acrescentar talhões</a>
                <a href="/gestao/hortas/{$garden->id}/aviso" class="button button-secondary">Aviso aos horticultores</a>
            </div>
        </div>
        {if $plots}
        <div class="mt-16 admin-box admin-list">
            <table>
                <caption class="sr-only">Talhões</caption>
                <thead>
                    <tr>
                        <th scope="col">Talhão</th>
                        <th scope="col">Área</th>
                        <th scope="col">Quem o tem</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $plots as $plot}
                    <tr>
                        <td>
                            <span class="admin-list-title">{$plot->code|escape}</span>
                            {if !isset($holders[$plot->id])}
                            <span class="admin-row-actions">
                                <a href="/gestao/hortas/talhoes/{$plot->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> o talhão {$plot->code|escape}</span></a>
                            </span>
                            {/if}
                        </td>
                        <td data-label="Área">{if $plot->area}{$plot->area} m²{else}—{/if}</td>
                        <td data-label="Quem o tem">{if isset($holders[$plot->id])}<a href="/gestao/hortas/candidaturas/{$holders[$plot->id]->id}">{$holders[$plot->id]->name|escape}</a>, desde {Content->date value=$holders[$plot->id]->assigned_on format='date'}{else}<span class="admin-tag admin-tag-published">Livre</span>{/if}</td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <p class="mt-8 text-m-regular text-neutral-800">Sem talhões. Acrescente-os para os atribuir.</p>
        {/if}
    </section>
</div>
{/block}
