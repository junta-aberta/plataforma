{*
 * The pages of the freguesia on social networks (Tenant::socialLinks()): the
 * logo and the name of each network, as plain links (no widgets of the
 * networks). The footer and the contact page.
 *
 * Parameters:
 *   links  Tenant::socialLinks()
 *   class  extra classes of the list (optional)
 *}
<ul class="social-links{if isset($class)} {$class}{/if}">
    {foreach $links as $link}
    <li><a href="{$link.url|escape}" class="social-link" rel="me noopener">{include file='shared/_social_icon.tpl' name=$link.network}<span>{$link.label|escape}</span><span class="sr-only"> (página da freguesia)</span></a></li>
    {/foreach}
</ul>
