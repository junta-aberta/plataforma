{block name='content'}
<div class="content">
    <div class="admin-page-head">
        <h1 class="admin-page-title">Utilizadores</h1>
        <a href="/gestao/utilizadores/nova" class="button">{include file='shared/_icon.tpl' name='plus' size=18}Nova conta de gestão</a>
    </div>
    <p class="mt-8 max-w-prose text-m-regular text-neutral-800">Quem trabalha na gestão do site. As contas dos fregueses não aparecem aqui: cada pessoa cria a sua em «Criar conta».</p>
    {include file='shared/_flash.tpl'}
    {if $rows}
    <div class="mt-16 overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Email</th>
                    <th scope="col">Papel</th>
                    <th scope="col">Permissões</th>
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                {foreach $rows as $row}
                <tr>
                    <td><a href="/gestao/utilizadores/{$row.user->id}/editar" class="text-m-semibold">{$row.user->name|escape}</a></td>
                    <td>{$row.user->email|escape}</td>
                    <td>{$row.role|escape}</td>
                    <td>{if $row.permissions}{$row.permissions|escape}{else}—{/if}</td>
                    <td>{if $row.user->active}Ativa{else}Desativada{/if}</td>
                </tr>
                {/foreach}
            </tbody>
        </table>
    </div>
    {else}
    <p class="mt-24 text-m-regular text-neutral-800">Ainda não há contas de gestão.</p>
    {/if}
</div>
{/block}
