# Componentes das páginas públicas

As caixas, os cartões, as etiquetas e as listas que as páginas públicas do tema Ágora já têm, e quando usar cada um. Antes de desenhar um bloco num módulo, procura aqui: se já existe, usa a classe que existe; se é quase igual, acrescenta uma variante à classe que existe em vez de criar uma família nova do módulo.

O CSS está em `resources/css/app.css` (compilado para `public/css/app.css` com `npm run build:css`). As cores, os espaços e os cantos vêm dos tokens (`tokens/agora.css`): `--color-*`, `--spacing-*`, `--radius-*`. Breakpoints: só `xs` (360), `md` (768) e `xl` (1280).

Levantamento feito a 2026-12-13, nos 120 templates públicos (sem a gestão nem a plataforma). Já juntados: as caixas (`.callout`), as etiquetas de estado (`.status-badge`), os cartões que são ligações (`.link-card`), os cartões de conteúdo e as grelhas (`.content-card`, `.card-grid`) as listas de itens (`.item-list`), os filtros (`.filter-chip`) e as linhas separadas (`.divided-list`). A 2026-12-14 não ficou nenhuma repetição conhecida: as últimas («Sem avisos meteorológicos» e as alterações de horário) passaram a `.callout`, e nenhum template público desenha uma caixa com utilitários (contorno, cantos ou fundo).

## Regras para um módulo novo

- Uma caixa de informação é um `.panel`. Um aviso, um erro ou uma confirmação dentro da página é uma `.callout`. Um cartão que leva a outra página é um `.link-card`.
- Os cartões de uma lista são `.content-card` numa `.card-grid` (1 coluna, 2 a partir de `md`, 3 a partir de `xl`). Não inventes outra grelha para o mesmo efeito.
- Um estado (aberto, cancelado, hoje) é uma etiqueta `.status-badge`, sempre com o texto escrito; a cor só reforça.
- Os ícones são de `shared/_icon.tpl` (os ícones de linha do Ágora, `currentColor`, sempre decorativos). Um ícone novo vem da biblioteca do Ágora (o desenho do módulo `line-*` do pacote) e acrescenta-se lá, com o nome na lista do comentário; só o que o Ágora não tem (o tempo, o comboio) é desenhado com um traço de 2 px.
- As ligações são as do Ágora (`a` no `app.css`): uma ligação no meio do texto (num parágrafo, numa célula, no texto de uma notícia) está sublinhada e o sublinhado sai com o rato por cima; uma ligação isolada (numa lista, num cartão) não está sublinhada e o sublinhado aparece com o rato por cima. Uma ligação sozinha num `<p>` («← Notícias», «Ver todas as notícias») leva `class="link-standalone"`. Com o botão do rato carregado, o sublinhado fica tracejado.
- Classes novas em inglês, com o nome do papel e não do módulo quando servem a mais de um (`.callout`, não `.census-headline`).
- Cores fixas (`#…`) só onde a cor tem significado próprio fora da marca da freguesia: os níveis de aviso do IPMA e do perigo de incêndio. O resto usa tokens.
- Um tom mais claro ou mais escuro da cor da freguesia é um tom da escala (`--color-primary-50` … `-900`, `--color-secondary-*`), como no Ágora: fundos suaves de 50 a 200, linhas de 200 a 300, texto e contornos de 600 para cima, o rodapé em 900. Nunca uma mistura nova com `color-mix()`; o texto escuro sobre 50 a 300 e o branco sobre 600 a 900 têm sempre 7:1 ou mais.

## Parciais partilhados

| Parcial | Para quê |
|---|---|
| `shared/_icon.tpl` | Todos os ícones (`name`, `size`). |
| `shared/_breadcrumb.tpl` | O caminho da página («Início › A Freguesia › Tempo e avisos»), a partir do menu. Parâmetro `current`. |
| `shared/_section_head.tpl` | O título de um bloco com a ligação «Todas as …» à direita (`id`, `title`, `url`, `link`). |
| `shared/_pagination.tpl` | A paginação das listas públicas. |
| `shared/_flash.tpl` | A mensagem depois de gravar (`callout is-success`, `role="status"`). |
| `shared/_opening_hours.tpl` | Um horário (a junta, um cemitério), com o estado de agora e as alterações. |
| `shared/_gallery.tpl` | As fotografias de um conteúdo, com a lightbox. |
| `shared/_now_bar.tpl` | A barra «agora» (só o layout a usa). |

## 1. Caixa de informação: `.panel`

O «card general» do Ágora na variante `neutral-100`: fundo `neutral-100`, sem contorno, cantos de 4 px, 24 px de margem interior (32 px a partir de `md`). Não é uma ligação (sem efeito ao passar o rato).

É a caixa mais usada: mais de 30 vezes em 25 templates (documentos, ocorrências, serviços, mercados, hortas, farmácias, autocarros, indicadores, tempo, canal de denúncia, …). O espaço por dentro faz-se com utilitários: `panel flex flex-col gap-12`.

```html
<section aria-labelledby="x" class="mt-24 panel flex flex-col gap-12">
    <h2 id="x" class="text-l-bold">Título</h2>
    <p>…</p>
</section>
```

## 2. Caixas de estado (aviso, erro, confirmação, informação)

O «status card» do Ágora, na versão clara: **`.callout`**, uma só classe para o site, a gestão e a plataforma. Fundo `-50` do tom, cantos de 4 px, 16 px de margem interior, texto `neutral-900` e, à esquerda, o ícone cheio do tom em `-600` (24 px; 16 px na `is-compact`): `info-mark` (informação), `check-circle` (feito), `alert-circle` (aviso) e `alert-triangle` (erro). O ícone é desenhado pelo CSS (uma máscara no `::before`), por isso nenhum template o escreve. O texto diz o que é; a cor e o ícone só reforçam. Sem tom, e na `is-brand` (fundo `primary-100`), não há ícone. Como o Ágora pede, de preferência uma só por página.

| Tom | Para quê | Exemplos |
|---|---|---|
| `callout is-info` | O que ter à mão, uma explicação | os documentos antes de um pedido (Services) |
| `callout is-warning` | Falta alguma coisa, uma consequência antes de confirmar, uma exceção ao habitual | Facebook, destaques por rever, desativar uma freguesia, as alterações de horário (`shared/_opening_hours.tpl`, com `.opening-exceptions` só para o título e a lista; no rodapé, num âmbar escuro) |
| `callout is-danger` | Um erro, um aviso urgente | «Não encontrámos nenhum pedido…», avisos urgentes (Notices) |
| `callout is-success` | Feito, ou tudo bem | a mensagem depois de guardar (`shared/_flash.tpl`), «A palavra-passe ficou definida», «Sem avisos meteorológicos» (Weather) |
| `callout is-brand` | Em destaque, na cor principal da freguesia, sem sentido de estado | sair de uma lista (Newsletter) |
| `callout is-warning is-compact` | O aviso pequeno (menos margem, ícone de 16 px) por baixo de um campo da gestão | imagem pequena, notícia publicada |

```html
<p role="alert" class="mt-24 callout is-danger">Este link já não é válido. <a href="/criar-conta">Peça um novo</a>.</p>
```

As margens de fora são utilitários (`mt-24`). Um erro que aparece ao enviar leva `role="alert"`; uma confirmação, `role="status"`. O erro do formulário inteiro é a caixa do NataPHP (`.form-error-box`, ver o CLAUDE.md), com o mesmo aspeto do `is-danger`.

**Fora da `.callout`, de propósito:** o `.weather-warning.is-*` (as cores são as do IPMA), e o `.census-headline` (um número grande, não uma mensagem). Um cartão de ligação que pede atenção é um `link-card is-warning` (ver 3).

**Classes antigas, que já não existem:** `.notice-box`, `.notice-urgent`, `.flash`, `.form-alert`, `.form-status`, `.request-needs`, `.field-warning`, `.newsletter-leave` e `.weather-no-warnings`.

## 3. Cartão que é uma ligação: `.link-card`

O «card general» do Ágora com a ligação no cartão todo: o cartão inteiro é o `<a>`, fundo `neutral-100` (branco nos blocos com fundo da página inicial: as tarefas e «Encontre também»), cantos de 4 px e um contorno de 2 px transparente que fica `primary-900` ao passar o rato, com o título sublinhado; ao carregar, encolhe um pouco (`scale(.95)`, sem movimento com `prefers-reduced-motion`). Ocupa a altura toda da célula da grelha.

| Parte | Para quê |
|---|---|
| `.link-card-icon` | O ícone num quadrado da cor principal clara (decorativo, `aria-hidden`) |
| `.link-card-text` | Junta o título e a descrição ao lado do ícone |
| `.link-card-title` | O que a ligação faz (na cor principal, negrito) |
| `.link-card-description` | Uma frase sobre isso |
| `.link-card-value` | Um número grande (os painéis da plataforma) |

| Variante | Para quê | Onde |
|---|---|---|
| (nenhuma) | Ícone ao lado do texto | tarefas da página inicial, balcão digital |
| `is-compact` | Uma linha com a seta → | «Encontre também» |
| `is-stacked` | As partes umas por baixo das outras | «Conheça a junta», painel da plataforma |
| `is-warning` | O fundo `warning-50` do aviso (há alguma coisa a fazer; o texto di-lo) | painel da plataforma |

```html
<a href="/servicos/atestado" class="link-card">
    <span class="link-card-icon" aria-hidden="true">{include file='shared/_icon.tpl' name='document' size=22}</span>
    <span class="link-card-text">
        <span class="link-card-title">Pedir um atestado</span>
        <span class="link-card-description">Residência, agregado familiar, …</span>
    </span>
</a>
```

O tamanho num sítio próprio (as tarefas um pouco maiores a partir de `md`, «Conheça a junta» com o título maior) vem do contentor (`.task-grid .link-card`, `.home-links.is-large .link-card`), nunca de uma classe nova de cartão. As antigas `.task-card`, `.home-link` e `.stat-tile` já não existem.

## 4. Cartões de conteúdo numa grelha: `.content-card` e `.card-grid`

**A grelha** (`<ul class="mt-32 card-grid">`): 1 coluna, 2 a partir de `md`, 3 a partir de `xl`, 32 px entre linhas e entre colunas (o intervalo da grelha do Ágora: as 3 colunas ocupam 4 das 12 colunas do Ágora, as 2 ocupam 4 das 8), sem marcas de lista. Com retratos, `card-grid is-portrait` (2, 3 e 4 colunas). A margem de cima é um utilitário. Hoje: locais, associações, galeria, personalidades, contactos úteis, «Dar e receber» e órgãos.

**O cartão** (`<li class="content-card">`), um por registo:

| Parte | Para quê |
|---|---|
| `.content-card-media` | A capa (4:3, cortada, cantos de 4 px); `is-portrait` para 3:4. Decorativa ao lado do título |
| `.content-card-title` | O nome, com a ligação para a página (1.25rem, negrito) |
| `.content-card-meta` | Uma linha de pormenores (o dia, o número de fotografias, os anos) |
| `.content-card-text` | O resumo |

```html
<ul class="mt-32 card-grid">
    <li class="content-card" id="local-moinho">
        {Images->img of=$place sizes='(min-width: 1280px) 400px, (min-width: 768px) 50vw, 100vw' class='content-card-media' decorative=true}
        <p class="kicker">Património</p>
        <h2 class="content-card-title"><a href="/locais/moinho">Moinho do Rio</a></h2>
        <p class="content-card-text">…</p>
    </li>
</ul>
```

`content-card is-framed` é o «card general» do Ágora com a imagem em cima: uma caixa `neutral-100` sem contorno, com cantos de 4 px; a capa encosta aos cantos de cima e o resto vai num `.content-card-body` (a margem interior). Hoje: «Dar e receber», serviços, feiras e associações (onde o logótipo inteiro num quadro, os contactos e a sede são partes do módulo, `.association-card-*`). Uma âncora para o cartão (`#personalidade-x`) marca-o com um contorno na cor principal.

```html
<ul class="mt-32 card-grid is-wide">
    <li class="content-card is-framed">
        <div class="content-card-body">
            <h2 class="content-card-title"><a href="/feiras/feira-mensal">Feira mensal</a></h2>
            <p class="content-card-text">…</p>
            <p><span class="status-badge is-success">Candidaturas abertas</span></p>
        </div>
    </li>
</ul>
```

`card-grid is-wide` fica em duas colunas também a partir de `xl`, para cartões com mais texto (serviços, feiras). As ruas em lista continuam com utilitários. As antigas `.places-grid`, `.associations-grid`, `.gallery-albums`, `.personalities-grid`, `.place-card`, `.personality-card` e `.gallery-album` já não existem.

## 5. Listas de itens: `.item-list`

Uma lista vertical, um item por registo, com 24 px entre itens e sem marcas de lista. A margem de cima é um utilitário.

| Variante | Para quê | Onde |
|---|---|---|
| (nenhuma) | Cada item já é uma caixa (`.panel`) | documentos, cortes, «Os meus objetos» |
| `is-divided` | Uma linha de 2 px `neutral-200` por baixo de cada item (não por baixo de um `.panel` nem de uma `.callout`, que têm a sua caixa) | agenda, reuniões, recrutamento, avisos (os urgentes são `callout is-danger`) |
| `is-loose` | 32 px entre itens, para os itens com fotografia | notícias, atividade da junta |

```html
<ul class="mt-32 item-list is-divided">
    {foreach $events as $event}
    <li>{include file="file:`$smarty.current_dir`/_item.tpl" event=$event heading='h2'}</li>
    {/foreach}
</ul>
```

O conteúdo de cada item continua no `_item.tpl` do módulo; a lista só dá a moldura. Um item com a data em destaque é um `.event-item` com o `.date-badge` (o dia e o mês num quadrado da cor principal), como na agenda e nas reuniões. A antiga lista com utilitários (`flex flex-col gap-24 list-none` e `border-b-2 border-neutral-200 pb-24` em cada item) já não se usa nas páginas públicas.

## 6. Etiquetas

| Classe | Para quê | Onde |
|---|---|---|
| `.status-badge` | O estado de um registo (texto curto). Sem tom, neutra; com tom, `is-info`, `is-warning`, `is-success` ou `is-danger`. O tom vem do código, nunca do template: `InboxItem::statusTone()` (`InboxItems::TONES`), o `tone` de `Meeting::status()` e de `RecruitmentProcedure::status()` | pedidos, ocorrências, hortas, feiras, reuniões, recrutamento, gestão, plataforma |
| `.state-pill` (com `.state-pill-dot`) | O estado de um sítio agora, numa frase com um ponto: «**De serviço agora** · até domingo às 9h00» (`is-duty`), «**Aberta** · fecha às 19h30» (`is-open`), «**Fechada** · abre amanhã às 9h00» (sem tom). As palavras são as do estado da junta (`OpeningHours::now()`, `OpeningHours::momentWords()`); o ponto tem as cores do da barra «agora» e do rodapé | farmácias |
| `.filter-chip` numa `.filter-list` | Um filtro da lista (é uma ligação; `aria-current="page"` no escolhido), dentro de um `<nav aria-label="Categorias de …">` | notícias, atividade, associações, indicadores, reuniões, personalidades, locais, contactos úteis, «Dar e receber» |
| `.tag-list li` | Palavras associadas, fundo `primary-subtle` | só a plataforma (`Platform/Tenants/view.tpl`) |
| `.ipma-badge.is-yellow/orange/red` | O nível de um aviso do IPMA, com as cores do IPMA (as mesmas da barra «agora») | Weather |
| `.opening-today`, `.calendar-today` | «Hoje» ao lado de um dia | horários, agenda |
| `.date-badge` | A data em destaque de um item (ver 5) | Events, Meetings |

```html
<span class="status-badge is-{$inbox_item->statusTone()}">{$inbox_item->publicStatusLabel()|escape}</span>
<span class="status-badge is-{$status.tone}">{$status.label|escape}</span>
```

Um módulo com estados novos diz o tom de cada um no código (como o `tone` do `status()` das reuniões); não cria uma classe de etiqueta. As antigas `.meeting-status`, `.recruitment-status` e `.status-new`, `.status-done`, … já não existem.

```html
<nav aria-label="Categorias das notícias" class="mt-24">
    <ul class="filter-list">
        <li><a href="/noticias" class="filter-chip"{if !$current_category} aria-current="page"{/if}>Todas</a></li>
        …
    </ul>
</nav>
```

As antigas `.news-categories` e `.news-category-chip`, as ligações a negrito dos contactos úteis e as do «Dar e receber» (`class="tag"`, uma classe que nem existia no CSS) passaram todas a `.filter-chip`.

O desenho é o da «Tag» do Ágora (versão Light): linha de 2 px `neutral-900`, cantos de 4 px, fundo branco, 48 px de altura; com o rato por cima, a linha e o texto em `primary-600`; carregado, e o escolhido, cheio em `primary-600` com texto branco (7:1). Não tem a cruz de fechar: no Ágora a tag mostra um filtro já aplicado e a cruz retira-o, e aqui cada uma escolhe um filtro. O texto nunca é cortado com reticências (a lista passa a outra linha). Se um dia houver filtros aplicados que se retiram (uma pesquisa com vários filtros), é a mesma tag com a cruz, e a ligação de retirar diz o filtro no nome acessível («Retirar o filtro Património»).

## 7. Linhas separadas, sem moldura: `.divided-list`

Para listas curtas dentro de um bloco: cada linha com um traço de 1 px `neutral-200` por cima, sem caixa e sem espaço entre linhas além da margem interior (16 px). É uma grelha de uma coluna, que um bloco pode partir em mais (os documentos da página inicial, sozinhos, em duas).

| Variante | Margem de cada linha | Onde |
|---|---|---|
| (nenhuma) | 16 px | as notícias ao lado do «Destaque» |
| `is-compact` | 12 px | a atividade e os documentos da página inicial, a faixa dos avisos |
| `is-loose` | 24 px | os destaques (`/destaques`) |

Num fundo com cor, o bloco escolhe a cor do traço com `--divided-list-color` (a faixa dos avisos, `#e9c4c4`). O que está dentro de cada linha (a fotografia ao lado do texto, o ícone) continua a ser do módulo: `.home-news-item`, `.home-row`, `.notice-strip-item`, `.highlight-list-item`.

```html
<ul class="divided-list is-compact home-rows">
    <li class="home-row">…</li>
</ul>
```

Ficam fora, de propósito: o resumo do horário na gestão (`.hours-summary`, traço por baixo e não por cima) e o `.forecast-day` no telemóvel (é um cartão no computador).

## 7a. Secções que abrem e fecham: `.accordion`

O Accordion do Ágora, para uma lista longa de grupos semelhantes, em que a pessoa procura um (as áreas do Espaço Cidadão). Nunca para o que é essencial. O título de cada secção é um cabeçalho do nível certo na página. O `junta-aberta.js` faz o resto:

- põe no título um botão com `aria-expanded`, `aria-controls` e o chevron (para baixo fecha, para cima abre);
- fecha cada painel com `hidden="until-found"`, por isso a pesquisa do browser e uma ligação para algo lá dentro abrem-no;
- acrescenta por cima o botão para abrir ou fechar todas, com os textos de `data-accordion-open-all` e `data-accordion-close-all`.

Com `data-accordion-open` começam todas abertas (o resultado de uma pesquisa). Sem JavaScript, estão todas abertas e o título é um cabeçalho normal. A partir de `md`, o conteúdo de cada painel tem o traço de 2 px da cor à esquerda.

Também serve na gestão, para um formulário com muitos grupos de caixas (os serviços do Espaço Cidadão, por entidade): o campo vai dentro do painel, num `<div>`, com a `legend` só para os leitores de ecrã (`'label.hidden' => true`), e o título leva `<span class="accordion-count"><span data-accordion-checked>N</span> de M marcados</span>`, que o `junta-aberta.js` atualiza quando se marca uma caixa.

```html
<div class="accordion-group" data-accordion-group data-accordion-open-all="Abrir todas as áreas" data-accordion-close-all="Fechar todas as áreas">
    <section class="accordion" aria-labelledby="area-x">
        <h3 id="area-x" class="accordion-heading">Título</h3>
        <div id="area-x-painel" class="accordion-panel">…</div>
    </section>
</div>
```

## 8. Página «Tempo e avisos» (referência)

Foi a primeira página refeita com estas regras: o `.panel` para «Agora», «Hoje» e o perigo de incêndio, o `.section-head` com `.section-head-link` em «Próximos dias», a `.ipma-badge` partilhada com a barra «agora» e o `shared/_breadcrumb.tpl`. As classes próprias (`.weather-*`, `.forecast-day`, `.fire-scale`) são só as que não existem noutro lado: o cartão de aviso nas cores do IPMA, os cinco dias e a escala de cinco níveis.
