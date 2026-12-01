{* Message of the last action (Admin\App::_putFlash()), announced by screen readers. *}
<div role="status">
    {if isset($flash) && $flash}<p class="flash mt-24">{$flash|escape}</p>{/if}
</div>
