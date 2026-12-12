{* The notices of the next days at the top of the home page, above the tasks
   ($strip, NoticeStrip::strip()): how many there are, the nearest three by
   start and «Todos os avisos» (with the number when some are left out). A
   normal section, never role=alert. *}
<section aria-labelledby="home-notices" class="notice-strip">
    <div class="content notice-strip-inner">
        <div class="notice-strip-head">
            <h2 id="home-notices" class="notice-strip-title">{$strip.title|escape}</h2>
            <a href="/proximos-avisos" class="notice-strip-all">Todos os avisos{if $strip.total > count($strip.items)} ({$strip.total}){/if}</a>
        </div>
        {include file='Home/_notice_list.tpl' notices=$strip.items heading='h3'}
    </div>
</section>
