{* The page of a section of the main menu without a page of its own
   (Home::section(), /seccao/<slug>): every entry of the section. *}
{block name='content'}
<div class="content py-48">
    {include file='shared/_breadcrumb.tpl' current=$section.label}
    <h1 class="mt-16 text-2xl-bold md:text-3xl-bold text-neutral-900">{$section.label|escape}</h1>
    {include file='shared/_section_links.tpl' entries=$section.entries heading=false}
</div>
{/block}
