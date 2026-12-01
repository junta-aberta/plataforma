{* Confirmation of a delete: a plain POST with the CSRF token (Csrf component). *}
<form method="post" action="" class="mt-32 flex flex-wrap gap-16">
    <input type="hidden" name="_csrfToken" value="{$csrf_token|escape}">
    <button type="submit" class="button button-danger">Apagar</button>
    <a href="{$content_url}" class="button button-secondary">Cancelar</a>
</form>
