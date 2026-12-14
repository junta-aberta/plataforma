{* Terms of use of the tenant's site («Termos e condições» in the footer),
   generated from its data and the enabled features, like the privacy policy. *}
{block name='content'}
<article class="content py-48 legal-page">
    <h1 class="text-2xl-bold md:text-3xl-bold text-neutral-900">Termos e condições</h1>
    <p class="mt-24">Estes termos explicam como pode usar o site da {$tenant->name|escape}: o que pode fazer aqui, o que a junta espera de quem envia pedidos ou conteúdos e o que a junta assegura.</p>

    <h2>Quem mantém o site</h2>
    <p>{$tenant->name|escape}{if $tenant->address}, {$tenant->address|escape}{/if}.</p>
    <ul class="legal-list">
        {if $tenant->email}<li>Email: <a href="mailto:{$tenant->email|escape}">{$tenant->email|escape}</a></li>{/if}
        {if $tenant->phone}<li>Telefone: <a href="tel:{$tenant->phone|replace:' ':''|escape}">{$tenant->phone|escape}</a> {Content->phoneNote number=$tenant->phone}</li>{/if}
    </ul>

    <h2>Utilização do site</h2>
    <p>O site é gratuito e pode ser consultado sem conta. Alguns pedidos precisam de uma conta no balcão digital ou de uma confirmação pelo email; cada página diz o que é preciso.</p>
    <p>Os pedidos feitos aqui são tratados pela junta nos prazos que cada serviço indica. O site não muda as regras, os prazos nem as formas que a lei fixa para cada assunto.</p>

    <h2>A sua conta</h2>
    <p>A conta do balcão digital é pessoal. Guarde a palavra-passe só para si e avise a junta se alguém a usar sem a sua autorização. A junta pode desativar uma conta usada para enganar, ofender ou prejudicar outras pessoas.</p>

    <h2>O que envia à junta</h2>
    <p>Escreva informação verdadeira e só envie dados de outras pessoas quando for preciso para o pedido e elas o souberem. Não envie textos ofensivos nem fotografias de pessoas que não o autorizaram. A junta pode recusar ou retirar o que não cumpra estas regras.</p>
    {if $features.giveaways}
    <p>No «Dar e receber», os anúncios são de fregueses para fregueses: a junta não participa nas trocas nem responde pelos objetos, e pode retirar um anúncio que não cumpra estas regras.</p>
    {/if}

    <h2>Conteúdos do site</h2>
    <p>Os textos, as fotografias e os documentos são da {$tenant->name|escape} ou de quem os cedeu. Pode citá-los e partilhá-los indicando a fonte. Quando a junta publica um documento oficial (um edital, uma ata, um regulamento), vale o documento, mesmo que um resumo no site diga outra coisa.</p>
    {if $features.weather || $features.outages || $features.transit || $features.census}
    <p>Alguma informação vem de outras entidades e é mostrada com a fonte{if $features.weather} (o tempo, do IPMA){/if}{if $features.outages} (os cortes de eletricidade, da E-REDES){/if}{if $features.transit} (os horários dos transportes, dos operadores){/if}{if $features.census} (os censos, do INE){/if}. Pode ter atrasos ou erros: em caso de dúvida, confirme na fonte.</p>
    {/if}

    <h2>Ligações para outros sites</h2>
    <p>O site tem ligações para sites de outras entidades. A junta não é responsável pelo que esses sites publicam nem pela forma como tratam os seus dados.</p>

    <h2>Disponibilidade</h2>
    <p>A junta procura manter o site sempre a funcionar, mas ele pode estar parado por manutenção ou por uma falha. Se um prazo terminar enquanto o site não funciona, contacte a junta pelos meios indicados acima.</p>

    <h2>Dados pessoais e cookies</h2>
    <p>O que a junta faz com os seus dados, e os cookies que o site usa, está na <a href="/privacidade">Política de privacidade</a>.</p>

    <h2>Alterações e lei aplicável</h2>
    <p>Estes termos podem mudar; os que valem são os desta página. Aplica-se a lei portuguesa.</p>

    <p class="mt-32 text-s-regular text-neutral-700">Estes termos são gerados pela plataforma Junta Aberta a partir dos dados da {$tenant->name|escape} e dos serviços ativos no site, e mudam quando estes mudam.</p>
</article>
{/block}
