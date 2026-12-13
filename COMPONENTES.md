# Componentes das páginas públicas

As caixas, os cartões, as etiquetas e as listas que as páginas públicas do tema Ágora já têm, e quando usar cada um. Antes de desenhar um bloco num módulo, procura aqui: se já existe, usa a classe que existe; se é quase igual, acrescenta uma variante à classe que existe em vez de criar uma família nova do módulo.

O CSS está em `resources/css/app.css` (compilado para `public/css/app.css` com `npm run build:css`). As cores, os espaços e os cantos vêm dos tokens (`tokens/agora.css`): `--color-*`, `--spacing-*`, `--radius-*`. Breakpoints: só `xs` (360), `md` (768) e `xl` (1280).

Levantamento feito a 2026-12-13, nos 120 templates públicos (sem a gestão nem a plataforma). A secção «Repetições a juntar» de cada família diz o que está duplicado hoje; ainda não foi juntado.

## Regras para um módulo novo

- Uma caixa de informação é um `.panel`. Um aviso, um erro ou uma confirmação dentro da página é uma caixa de borda esquerda (ver abaixo). Um cartão que leva a outra página é uma ligação inteira, com o contorno a mudar para a cor principal ao passar o rato.
- Os cartões de uma lista ficam numa grelha que passa de 1 coluna a 2 a partir de `md` e a 3 a partir de `xl`. Não inventes outra grelha para o mesmo efeito.
- Um estado (aberto, cancelado, hoje) é uma etiqueta `.status-badge`, sempre com o texto escrito; a cor só reforça.
- Os ícones são de `shared/_icon.tpl` (traço, `currentColor`, sempre decorativos). Um ícone novo acrescenta-se lá, com o nome na lista do comentário.
- Classes novas em inglês, com o nome do papel e não do módulo quando servem a mais de um (`.callout`, não `.census-headline`).
- Cores fixas (`#…`) só onde a cor tem significado próprio fora da marca da freguesia: os níveis de aviso do IPMA e do perigo de incêndio. O resto usa tokens.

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

Contorno de 2 px `neutral-200`, cantos de 8 px, fundo branco, 24 px de margem interior. Não é uma ligação (sem efeito ao passar o rato).

É a caixa mais usada: mais de 30 vezes em 25 templates (documentos, ocorrências, serviços, mercados, hortas, farmácias, autocarros, indicadores, tempo, canal de denúncia, …). O espaço por dentro faz-se com utilitários: `panel flex flex-col gap-12`.

```html
<section aria-labelledby="x" class="mt-24 panel flex flex-col gap-12">
    <h2 id="x" class="text-l-bold">Título</h2>
    <p>…</p>
</section>
```

**Repetições a juntar**
- `.stat-tile` (plataforma) é um `.panel` com efeito de ligação: passa a `.panel` + a variante de ligação (ver 3).
- `.weather-no-warnings` e `.opening-exceptions` são caixas de 1 px com fundo claro: uma variante `.panel.is-subtle` (contorno 1 px, fundo `neutral-50`) serve às duas.

## 2. Caixas de borda esquerda (aviso, erro, confirmação, informação)

Uma faixa de 8 px à esquerda na cor do tom e um fundo claro do mesmo tom: **`.callout`**, uma só classe para o site, a gestão e a plataforma. O texto diz o que é; a cor só reforça.

| Tom | Para quê | Exemplos |
|---|---|---|
| `callout is-info` | O que ter à mão, uma explicação | os documentos antes de um pedido (Services) |
| `callout is-warning` | Falta alguma coisa, uma consequência antes de confirmar | Facebook, destaques por rever, desativar uma freguesia |
| `callout is-danger` | Um erro, um aviso urgente | «Não encontrámos nenhum pedido…», avisos urgentes (Notices) |
| `callout is-success` | Feito | a mensagem depois de guardar (`shared/_flash.tpl`), «A palavra-passe ficou definida» |
| `callout is-brand` | Em destaque, na cor principal da freguesia, sem sentido de estado | sair de uma lista (Newsletter) |
| `callout is-warning is-compact` | O aviso pequeno (4 px) por baixo de um campo da gestão | imagem pequena, notícia publicada |

```html
<p role="alert" class="mt-24 callout is-danger">Este link já não é válido. <a href="/criar-conta">Peça um novo</a>.</p>
```

As margens de fora são utilitários (`mt-24`). Um erro que aparece ao enviar leva `role="alert"`; uma confirmação, `role="status"`. O erro do formulário inteiro é a caixa do NataPHP (`.form-error-box`, ver o CLAUDE.md), com o mesmo aspeto do `is-danger`.

**Fora da `.callout`, de propósito:** o `.weather-warning.is-*` (as cores são as do IPMA), o `.census-headline` (um número grande, não uma mensagem) e o `.stat-tile-attention` (um cartão de ligação da plataforma, ver 3).

**Classes antigas, que já não existem:** `.notice-box`, `.notice-urgent`, `.flash`, `.form-alert`, `.form-status`, `.request-needs`, `.field-warning` e `.newsletter-leave`.

## 3. Cartão que é uma ligação

O cartão inteiro é o `<a>`: o título a sublinhar e o contorno na cor principal ao passar o rato. Exemplos:

| Classe | Contorno | Hover | Onde |
|---|---|---|---|
| `.task-card` | 1 px `neutral-300` | contorno + `box-shadow` 1 px na cor principal, título sublinhado | Página inicial (tarefas) |
| `.home-link` | 1 px `neutral-300` | contorno na cor principal, sublinhado | «Encontre também» |
| `.stat-tile` | 2 px `neutral-200` | contorno na cor principal | plataforma |

```html
<a href="/servicos/atestado" class="task-card">
    <span class="task-card-icon">{include file='shared/_icon.tpl' name='document'}</span>
    <span class="task-card-text">
        <span class="task-card-title">Pedir um atestado</span>
        <span class="task-card-description">Residência, agregado familiar, …</span>
    </span>
</a>
```

**Repetições a juntar:** uma classe `.link-card` (contorno 1 px `neutral-300`, cantos 8 px, o hover do `.task-card`) com os elementos `-icon`, `-title` e `-description`. O `.task-card` e o `.home-link` passam a ser variantes dela.

## 4. Cartões de conteúdo numa grelha

Um por registo, com a imagem em cima (opcional), o título como ligação e o texto. Dois estilos:

- **Sem moldura** (a imagem e o texto soltos): `.place-card` (Places), `.personality-card` (Personalities, retrato 3:4), `.gallery-album` (Gallery). A imagem tem cantos de 4 px e proporção fixa (`aspect-ratio`).
- **Com moldura** (contorno 1 px `neutral-300`, cantos 8 px, `overflow: hidden`): `.association-card` (Associations, logótipo num quadro branco de 10rem).

As grelhas são quatro cópias da mesma regra (`display: grid; gap: 24px; margin-top: 32px; list-style: none`, 2 colunas a partir de `md`, 3 a partir de `xl`): `.places-grid`, `.associations-grid`, `.gallery-albums` e `.personalities-grid` (esta com 2, 3 e 4 colunas). Outros módulos fazem a mesma grelha com utilitários: `grid gap-24 md:grid-cols-2 xl:grid-cols-3 list-none` (Directory, Giveaways, Orgaos, Streets) ou só `md:grid-cols-2` (Markets, Services).

**Usar hoje:** para uma lista nova de cartões, os utilitários `mt-32 grid gap-24 md:grid-cols-2 xl:grid-cols-3 list-none`.

**Repetições a juntar:**
- Uma classe `.card-grid` (a regra acima) com `is-portrait` (2, 3 e 4 colunas, para retratos); as quatro grelhas e os utilitários passam a ela.
- Um `.content-card` (sem moldura) com `-media`, `-title` e `-text`, e `.content-card.is-framed` para o das associações. `place-card`, `personality-card` e `gallery-album` têm as mesmas regras (título 1.25rem negrito, texto `neutral-800`, imagem com cantos de 4 px).

## 5. Listas de itens com data

Notícias, agenda, reuniões, avisos, recrutamento, documentos e cortes: uma lista vertical, um item por registo.

- **Com a data em destaque:** `.event-item` com `.date-badge` (o dia e o mês num quadrado da cor principal) em Events e Meetings, cada um no seu `_item.tpl`.
- **Com uma linha entre itens:** `<ul class="mt-24 flex flex-col gap-24 list-none">` com `<li class="border-b-2 border-neutral-200 pb-24">`, repetido em Meetings, Notices, Recruitment, Documents, Events, Outages e Giveaways.

**Repetições a juntar:** uma classe `.item-list` (a lista e a linha entre itens) e o `.event-item` como item com data. O `_item.tpl` de cada módulo continua a ser dele; só muda a moldura.

## 6. Etiquetas

| Classe | Para quê | Onde |
|---|---|---|
| `.status-badge` | O estado de um registo (texto curto). Sem tom, neutra; com tom, `is-info`, `is-warning`, `is-success` ou `is-danger`. O tom vem do código, nunca do template: `InboxItem::statusTone()` (`InboxItems::TONES`), o `tone` de `Meeting::status()` e de `RecruitmentProcedure::status()` | pedidos, ocorrências, hortas, feiras, reuniões, recrutamento, gestão, plataforma |
| `.news-category-chip` | Um filtro da lista (é uma ligação; `aria-current="page"` no ativo). Apesar do nome, é o filtro de todos os módulos | News, Activity, Associations, Indicators, Meetings, Personalities, Places |
| `.tag-list li` | Palavras associadas, fundo `primary-subtle` | só a plataforma (`Platform/Tenants/view.tpl`) |
| `.ipma-badge.is-yellow/orange/red` | O nível de um aviso do IPMA, com as cores do IPMA (as mesmas da barra «agora») | Weather |
| `.opening-today`, `.calendar-today` | «Hoje» ao lado de um dia | horários, agenda |
| `.date-badge` | A data em destaque de um item (ver 5) | Events, Meetings |

```html
<span class="status-badge is-{$inbox_item->statusTone()}">{$inbox_item->publicStatusLabel()|escape}</span>
<span class="status-badge is-{$status.tone}">{$status.label|escape}</span>
```

Um módulo com estados novos diz o tom de cada um no código (como o `tone` do `status()` das reuniões); não cria uma classe de etiqueta. As antigas `.meeting-status`, `.recruitment-status` e `.status-new`, `.status-done`, … já não existem.

**Repetições a juntar:**
- `.news-category-chip` passa a `.filter-chip` (o nome do papel), já que serve sete módulos.

## 7. Linhas separadas, sem moldura

Para listas curtas dentro de um bloco (página inicial, coluna lateral): cada linha com um traço de 1 px `neutral-200` por cima, sem caixa. `.home-news-item`, `.highlight-list-item` (Highlights), `.notice-strip-item` (traço vermelho claro), `.hours-summary li` e o `.forecast-day` no telemóvel. São todas a mesma regra com espaços diferentes (12 a 24 px); quando se juntarem, `.divided-list` com `is-compact`. (O `.home-row` do CSS não tem uso nos templates: a apagar.)

## 8. Página «Tempo e avisos» (referência)

Foi a primeira página refeita com estas regras: o `.panel` para «Agora», «Hoje» e o perigo de incêndio, o `.section-head` com `.section-head-link` em «Próximos dias», a `.ipma-badge` partilhada com a barra «agora» e o `shared/_breadcrumb.tpl`. As classes próprias (`.weather-*`, `.forecast-day`, `.fire-scale`) são só as que não existem noutro lado: o cartão de aviso nas cores do IPMA, os cinco dias e a escala de cinco níveis.
