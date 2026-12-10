{* Privacy policy of the tenant, generated from its data and the treatments of
   the core and of the enabled modules ($privacy_notices, PrivacyNotices). *}
{block name='content'}
<article class="content py-48 legal-page">
    <h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">Política de privacidade</h1>
    <p class="mt-24">Esta página explica que dados pessoais o site da {$tenant->name|escape} recolhe, para quê, durante quanto tempo os guarda e como pode exercer os seus direitos, nos termos do Regulamento Geral sobre a Proteção de Dados (RGPD).</p>

    <h2>Responsável pelo tratamento</h2>
    <p>{$tenant->name|escape}{if $tenant->address}, {$tenant->address|escape}{/if}.</p>
    <ul class="legal-list">
        {if $tenant->email}<li>Email: <a href="mailto:{$tenant->email|escape}">{$tenant->email|escape}</a></li>{/if}
        {if $tenant->phone}<li>Telefone: <a href="tel:{$tenant->phone|replace:' ':''|escape}">{$tenant->phone|escape}</a> {Content->phoneNote number=$tenant->phone}</li>{/if}
    </ul>

    <h2>Encarregado de proteção de dados</h2>
    {if $tenant->privacy_dpo_name || $tenant->privacy_dpo_email}
    <p>{if $tenant->privacy_dpo_name}{$tenant->privacy_dpo_name|escape}{/if}{if $tenant->privacy_dpo_name && $tenant->privacy_dpo_email}, {/if}{if $tenant->privacy_dpo_email}<a href="mailto:{$tenant->privacy_dpo_email|escape}">{$tenant->privacy_dpo_email|escape}</a>{/if}.</p>
    {else}
    <p>Para questões sobre os seus dados, contacte a junta pelos meios indicados acima.</p>
    {/if}

    <h2>Que dados recolhemos e porquê</h2>
    {foreach $privacy_notices as $notice}
    <section class="legal-notice" aria-labelledby="privacy-{$notice@iteration}">
        <h3 id="privacy-{$notice@iteration}">{$notice.title|escape}</h3>
        <dl>
            <dt>Dados</dt>
            <dd>{$notice.data|escape}</dd>
            <dt>Para quê</dt>
            <dd>{$notice.purpose|escape}</dd>
            <dt>Fundamento</dt>
            <dd>{$notice.basis|escape}</dd>
            <dt>Durante quanto tempo</dt>
            <dd>{$notice.retention|escape}</dd>
        </dl>
    </section>
    {/foreach}

    <h2>Cookies</h2>
    <p>O site só usa os cookies necessários para funcionar: o da sessão de quem entra no balcão digital ou na gestão, e o que protege os formulários contra envios forjados. Não usa cookies de publicidade nem de estatísticas, e não carrega recursos de outros sites (tipos de letra, scripts ou imagens).</p>
    <p>Para o site poder ser instalado como uma aplicação no telemóvel, o browser guarda no seu dispositivo uma cópia da página «Sem ligação à internet» e do aspeto do site, que mostra quando não há ligação. Essa cópia não tem dados pessoais e pode ser apagada nas definições do browser.</p>

    <h2>Partilha dos dados</h2>
    <p>Os dados não são vendidos nem cedidos para fins comerciais. Só são comunicados a outras entidades quando a lei o exige ou quando é preciso para tratar o seu pedido (por exemplo, encaminhar uma ocorrência para a câmara municipal); nesse caso, é informado.</p>

    <h2>Os seus direitos</h2>
    <p>Pode pedir o acesso aos seus dados, a sua retificação, o apagamento, a limitação do tratamento ou opor-se ao tratamento (artigos 15.º a 21.º do RGPD), pelos contactos acima. Os dados que a lei obriga a junta a guardar não podem ser apagados antes do prazo. Se considerar que os seus direitos não foram respeitados, pode apresentar queixa à Comissão Nacional de Proteção de Dados (<a href="https://www.cnpd.pt" rel="noopener noreferrer">CNPD</a>).</p>

    {if $tenant->privacy_notes}
    <h2>Outras informações</h2>
    {Content->paragraphs text=$tenant->privacy_notes}
    {/if}

    <p class="mt-32 text-s-regular text-neutral-700">Esta política é gerada pela plataforma Junta Aberta a partir dos dados da {$tenant->name|escape} e dos serviços ativos no site, e muda quando estes mudam.</p>
</article>
{/block}
