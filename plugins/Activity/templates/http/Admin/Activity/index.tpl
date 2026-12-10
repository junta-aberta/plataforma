{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Atividade da junta</h1>
        <a href="{$content_url}/novo" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Registar trabalho</a>
    </div>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 admin-box admin-list">
        <table>
            <caption class="sr-only">Trabalho registado</caption>
            <thead>
                <tr>
                    <th scope="col">O que foi feito</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">Dia</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td>
                        <a href="{$content_url}/{$row->id}/editar" class="admin-list-title">{$row->title|escape}</a>{if !$row->published} <span class="admin-tag admin-tag-draft">Escondido</span>{/if}
                        <span class="admin-row-actions">
                            <a href="{$content_url}/{$row->id}/editar">Editar<span class="sr-only"> «{$row->title|escape}»</span></a>
                            {if $row->published}<span aria-hidden="true">·</span><a href="/atividade/{$row->id}">Ver no site<span class="sr-only"> «{$row->title|escape}»</span></a>{/if}
                            <span aria-hidden="true">·</span><a href="{$content_url}/{$row->id}/apagar" class="admin-danger-link">Apagar<span class="sr-only"> «{$row->title|escape}»</span></a>
                        </span>
                    </td>
                    <td data-label="Categoria">{$row->categoryLabel()|escape}</td>
                    <td data-label="Dia">{Content->date value=$row->done_on}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {include file='shared/_pagination.tpl'}
    {else}
    <p class="mt-24 max-w-prose text-m-regular text-neutral-800">Ainda não há trabalho registado. Cada obra, limpeza, apoio ou evento que a junta faz pode ficar aqui, com uma fotografia, e aparece no site em «Atividade da junta».</p>
    {/if}
</div>
{/block}
