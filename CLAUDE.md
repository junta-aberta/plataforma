# Junta Aberta: regras de arquitetura

Plataforma para juntas de freguesia: uma instalação, uma ou muitas freguesias (tenants). NataPHP (usar a versão instalada tal como está; não a modernizar nem alterar o core), Tailwind CSS v4 (sem DaisyUI), HTMX, MySQL/MariaDB. Todo o texto de interface em português de Portugal.

## Língua do código

- **Em inglês:** código, schema (tabelas, colunas, nomes de índices e de constraints), docblocks e comentários, chaves de configuração, variáveis de ambiente, chaves de sessão e de cache, nomes das ações de auditoria, valores guardados (papéis, tipos, estados), nomes e opções dos comandos de consola, nomes de templates e variáveis de template, classes CSS e nomes de testes.
- **Exceção:** os termos institucionais e jurídicos portugueses sem equivalente inglês fiel ficam em português, sem acentos, mesmo dentro do código (identificadores mistos são normais: `junta_admin`, `DomainAtestados`). Estão listados no [GLOSSARY.md](GLOSSARY.md) e em `config/glossary.php`, e têm regras de inflexão em `config/inflections.php` (o `Inflector` do NataPHP só conhece inglês), verificadas pelo `tests/TestCase/GlossaryInflectorTest.php`. Hoje: `freguesia`, `junta`, `assembleia`, `executivo`, `orgao`, `fregues`, `atestado`, `edital`, `concelho`, `distrito`, `acao_social`.
- **Um termo português novo no código** precisa de uma entrada no glossário (`config/glossary.php` e `GLOSSARY.md`, com a explicação legal e prática) e da verificação da inflexão (o `GlossaryInflectorTest` cobre-o automaticamente). Todo o resto traduz-se (aviso → `notice`, ocorrência → `issue`, funcionário → `staff`, ...; a lista está no glossário). Um **edital** (publicitação com efeito jurídico) nunca é um **aviso** (`notice`).
- **Em português de Portugal:** o texto da interface, as mensagens mostradas ao utilizador (incluindo as exceções HTTP que chegam à página), os rótulos das features, os URLs, o README e a documentação para utilizadores. A saída e a ajuda dos comandos de consola também, porque quem as lê é o operador da instalação. As exceções para programadores (`LogicException`, `RuntimeException`, ...) são em inglês.
- **No código, uma freguesia é um tenant** (`tenants`, `Tenant`, `TenantContext`, `tenant_id`). «Freguesia» só aparece no que o utilizador lê.
- Os controladores seguem a convenção NataPHP dos outros projetos do autor: controladores em inglês, URLs em português e routing por prefixo (`/gestao` → prefixo `admin`, `Controller/Admin/*`; `/plataforma` → prefixo `platform`, `Controller/Platform/*`). Exemplos: `/entrar` → `Auth::login`, `/definir-palavra-passe/:token` → `Auth::setPassword`, `/ficheiros/:uuid` → `Files::serve`, `/noticias` → `Domain\News\Controller\News::index`.

## Estrutura por domínio

- Cada funcionalidade vive em `Domain/<Module>/`: `src/Controller`, `src/Model/Table`, `src/Model/Entity`, `templates/http/<Module>/`, `config/routes.inc.php`, `config/bootstrap.inc.php`, `config/schema/*.sql`. É um plugin local (namespace `Domain\<Module>`), carregado em `config/plugins.php`. Um módulo novo precisa da sua entrada psr-4 em `composer.json`. Módulos: `News`, `Notices`, `Events`, `Documents`, `Pages`, `Orgaos`, `Services` (catálogo de serviços e pedidos online), `Requests` (contacto), `Atestados`, `Issues`, `Directory`, `Highlights` (destaques da página inicial).
- Páginas públicas de um módulo: ações em `$this->Auth->allow([...])`, listas com `$this->_paginatePublic($query)` (10 por página, `?page=`, `shared/_pagination.tpl`) e o que é público num finder da tabela (`findPublished()`, `findCurrent()`, `findUpcoming()`), nunca repetido no controlador. **Depois de um finder, `andWhere()`**: desde o NataPHP 1.2.0 o `where()` também acrescenta, mas o `ArchitectureTest` continua a pedir `andWhere()` para a intenção se ler igual em todo o lado; o `clearWhere()` e o `clearHaving()` (que deitariam fora as condições do finder e tornariam público um rascunho) são proibidos em `Domain/`. O que não é público dá 404 (`NotFoundException` com a mensagem em pt-PT).
- A página inicial não conhece os módulos: cada módulo regista a sua secção no bootstrap (`HomeSections::register(nome, feature, posição, template, provider)`); o provider devolve as variáveis (`$section` no template) ou `null` para a esconder.
- A pesquisa (`/pesquisa`) também não conhece os módulos: cada módulo com conteúdo público regista no bootstrap `SearchProviders::register(tipo, rótulo, feature, fn (array $palavras, int $limite): array)`, que só procura no que é público (o seu finder, com `->andWhere(SearchProviders::conditions($palavras, [colunas]))`, que escapa os wildcards do LIKE) e devolve `{title, url, excerpt, date}`. Só correm os das features ativas.
- Datas e texto nas vistas: helper `Content` (`{Content->date value=… format='datetime'}`, `{Content->period start=… end=…}`, `{Content->isoDate value=…}` para o `<time datetime>`, `{Content->paragraphs text=…}`, que escapa, e `{Content->fileInfo name=… bytes=…}` → «PDF, 1,2 MB»). As datas guardam-se em UTC e mostram-se em `Config.displayTimezone`. O texto dos conteúdos é simples (parágrafos separados por uma linha em branco), sem HTML.
- Gestão de um módulo (`/gestao/<secção>`): controlador `Domain/<Module>/src/Controller/Admin/<Nome>.php` a estender `App\Controller\Admin\App`, rotas no `routes.inc.php` do módulo (`Router::scope('/gestao/…', ['prefix' => 'admin', 'plugin' => …, 'feature' => …])`, ações `/nova` ou `/novo`, `/:id/editar`, `/:id/apagar`) e o caminho no menu com `Configure::write('Features.adminUrls.<feature>', …)` no bootstrap. Conteúdos simples usam o trait `Admin\Traits\ManagesContent` (lista paginada, criar, editar, apagar com confirmação e POST com CSRF; ganchos `_contentErrors()`, `_beforeContentSave()`, `_afterContentSave()` e `_afterContentDelete()`; um conteúdo com ficheiro, como os documentos, trata-o nestes ganchos). Layout `templates/http/Admin/layout.tpl`; a mensagem depois de guardar ou apagar é `_putFlash()`/`_takeFlash()` (do `App` base, também nas páginas públicas; `shared/_flash.tpl`, `role="status"`). Listas com filtros: `_pagination()` e `$pagination['query']` com os outros parâmetros (ex.: `estado=resolvidas`).
- Slugs: `App\Core\Content\Slugs::unique()` **antes** de gravar (um título repetido dá `-2`, `-3`, … em vez de um INSERT recusado no 1.1.10, ou de substituir o outro registo com o `save()` do 1.1.9); um conteúdo que já existe mantém o slug (o endereço público não muda).
- Opções dos elementos de formulário (select, checkbox, radio) escrevem-se `valor => rótulo` (`OptionRegistry::valueAsKey(true)` no bootstrap, como no acertev).
- **Serviços** (`Domain/Services`): o catálogo é configuração de cada freguesia, feita na gestão (`/gestao/servicos`); um serviço nunca tem código próprio. Cada serviço diz como se pede (`request_mode`), a verificação de identidade (`identity_check`: `in_person`, a omissão, exige conta de freguês; `none` aceita um email confirmado por link, como o contacto; `strong` está reservado e nunca é oferecido), as testemunhas e os dados de cada uma, onde é tratado (`handled_in`: na plataforma ou noutro sistema) e se tem dados sensíveis (`restricted`: os pedidos exigem a permissão `services/restricted`). O formulário online é feito de perguntas (`service_fields`) com tipos fixos (`ServiceFields::TYPES`); o `ServiceRequest/Main` constrói-se a partir delas (`field_<chave>`, `witness<n>_<chave>`) e as respostas guardam-se com o rótulo da altura (`service_requests.answers`). As colunas JSON recebem arrays (o NataPHP codifica-os).
- As ruas da freguesia são do núcleo (`src/Core/Streets`, feature `streets`, `/ruas` e `/gestao/ruas`), porque outros módulos as usam: numa morada, `StreetList::inputAttributes()` nos `attrs` do campo, `street_suggestions` = `StreetList::suggestions()` na vista e `{include file='shared/_streets_datalist.tpl'}` (só sugestões: qualquer morada é aceite).
- O núcleo partilhado está em `src/Core/` (Tenancy, Features, Auth, Audit, Files, Cache, Theme). Um módulo pode usar o núcleo; o núcleo nunca depende de um módulo; um módulo não usa as classes de outro módulo diretamente.
- Migrações: `YYYY-MM-DD_NNN_description.sql`, aplicadas por ordem do nome com `php bin/nata.php schema_migrate`. Nunca alterar uma migração já aplicada: criar outra.

## Multi-tenancy: scoping obrigatório

- Toda a tabela de domínio tem `tenant_id INT UNSIGNED NOT NULL` com FK para `tenants`, um índice a começar por `tenant_id`, `UNIQUE (tenant_id, id)`, e todos os seus UNIQUE começam por `tenant_id`.
- FKs entre tabelas de domínio são compostas: `(tenant_id, x_id) REFERENCES x (tenant_id, id)`.
- Toda a tabela de domínio estende `App\Core\Tenancy\TenantScopedTable`. O scoping é imposto em `TenantScopedQuery::sql()` (SELECT, UPDATE, DELETE e INSERT). Sem tenant no `TenantContext`, nenhuma query corre (falha fechada). O schema é validado na primeira query.
- Desativar o scoping só em código de administração global, com `TenantContext::withoutScoping()` ou `runAs()` e uma `GlobalAuthorization`. Cada uso fica no `audit_log`. Nunca em `Domain/`.
- Nada de código especial para instalações com uma ou com muitas freguesias.
- Nada de SQL direto, `ConnectionManager`, `Nata\Database\Query` nem UPSERT em `Domain/`.
- `join()`, `innerJoin()`, `leftJoin()` e `rightJoin()` manuais são proibidos em `Domain/`, porque o tenant da tabela juntada não é filtrado. Usar associações. Se for mesmo preciso, a linha leva o comentário `// junta-aberta: join-justified: <reason>` e a condição de `tenant_id` da tabela juntada.
- Todo o código fora do pedido HTTP (comandos, cron, filas) define o tenant explicitamente com `TenantRunner::run()` / `forEachTenant()` (ou `_forTenant()` nos comandos), que limpam o contexto num `finally`. Nunca assumir um tenant herdado.
- Ficheiros privados (anexos, PDFs de atestados, fotos de ocorrências): só com `FileStorage::storePrivate()`, em `storage/tenants/{tenant_id}/`, com nomes UUID. São servidos só pelo controlador `Files` (`/ficheiros/<uuid>`), que confirma o tenant e a permissão (`FilePolicy::register()` no bootstrap do módulo). Nunca um URL direto. Os ficheiros públicos (brasão, imagens de notícias) vão para `public/tenants/{tenant_id}/` com `storePublic()`. Ficheiros enviados por um formulário (fotos, documentos): formulário não AJAX com `allowFiles(true)` e `ajax(false)` no `initialize()`, o `<input type="file" name="<campo>[]">` escrito no template e `App\Core\Files\Uploads` (tipo pelo conteúdo, número e tamanho máximos) antes de `store()`. Uma política que depende do utilizador lê-o com `FilePolicy::userId($request)`.
- Cache: só com `App\Core\Cache\TenantCache`, que prefixa as chaves com o tenant. Nunca `Nata\Cache\Cache` em `Domain/`. A cache de queries (`->cache()`, `get(..., ['cache' => ...])`) já é prefixada pela `TenantScopedQuery`.
- Sessões: o cookie é só do host (sem `cookieDomain`), Secure, HttpOnly e SameSite=Lax. No login, depois de `$this->Auth->setUser()`, chamar `TenantSession::bind()`. Uma sessão de outra freguesia (ou da plataforma, e vice-versa) é destruída.
- `tests/TestCase/ArchitectureTest.php` verifica estas regras e `GenericIsolationTest` cobre automaticamente qualquer tabela nova. Ambos têm de passar sempre.

## Bugs do NataPHP

Os bugs NATAPHP-1 a 7 encontrados aqui estão corrigidos no `nataphp/core` (1 a 6 no 1.1.9, 7 no 1.2.0) (documentação em `nataphp-bugs.md`, no repositório do core). Se um bug novo do core obrigar a um contorno: documentá-lo com reprodução no `nataphp-bugs.md` do core (`C:\wamp\www\nataphp\core\nataphp-bugs.md`; só esse ficheiro, o código do core nunca), marcar o código com `CONTORNO-NATAPHP-<n>` e acrescentar um teste-sentinela que falhe quando o core for corrigido, para o contorno ser retirado. Nunca alterar o core a partir daqui.

Contornos em vigor: nenhum.

- **IP do visitante:** `$this->request->clientIp()` (NataPHP >= 1.2.0: o `REMOTE_ADDR`; atrás da Cloudflare, com `HTTP_TRUST_CF_CONNECTING_IP=true`, o `CF-Connecting-IP` só nas ligações dos intervalos da Cloudflare, por `Http.trustedProxies` e `Http.clientIpHeader`).
- **`where()` acrescenta condições** (NataPHP >= 1.2.0); quem limpa é o `clearWhere()`, proibido em `Domain/`.

## Utilizadores e permissões

- **Contas dos fregueses:** `/criar-conta` (`App\Core\Auth\Registration`): um email novo vira uma conta `fregues` sem palavra-passe, que só entra depois do link enviado por email (`PasswordSetup`); um email com conta ativa recebe um link de recuperação; uma conta inativa não recebe nada. A resposta é sempre a mesma página. Limites: 10 pedidos por IP e 3 emails por endereço, por hora.
- Depois do login, a conta volta à página que o pediu (`Auth.redirect`, só caminhos locais); senão, gestão para os papéis de gestão e página inicial para um freguês.

- Contas por freguesia (`users`, com scoping): o mesmo email em duas freguesias são duas contas. O email é comparado normalizado (sem espaços nas pontas, em minúsculas).
- Papéis fixos por freguesia (`Roles`): `fregues`, `staff` (funcionário), `executivo`, `junta_admin` (administrador da junta).
- Administradores da plataforma numa tabela global separada (`platform_admins`), com 2FA obrigatório, só no host dedicado (`Tenancy.platformHost`). São os únicos que obtêm `GlobalAuthorization`. As rotas da plataforma têm o prefixo `platform` e só respondem nesse host (`CheckArea`); os hosts das freguesias nunca as servem.
- **Autenticação: componente Auth do NataPHP.** Na área das freguesias é configurado em `App\Controller\App::beforeFilter()` (sessão em `Auth.User`, login em `/entrar`); na plataforma em `Platform\App` (sessão em `Platform.Admin`, login em `/plataforma/entrar`). O Auth recusa tudo por omissão: **uma ação pública tem de estar em `$this->Auth->allow([...])`** no `beforeFilter()` do seu controlador, depois do `parent::beforeFilter()` (hoje: `Home::index`, `Files::serve` (quem decide é a `FilePolicy`), o `index` de cada módulo de `Domain/`, `Auth::login/logout/setPassword` e os passos do login da plataforma; o `Error` não usa o Auth). Sem sessão, uma ação protegida redireciona (302) para o login.
- O utilizador autenticado lê-se com `$this->getAuthUser()` (trait `Controller/Traits/AuthUser`), que aplica as regras das contas antes de o Auth verificar a ação: sessão associada à freguesia atual, sem ter expirado (`UserSession`: `Login.idleSeconds` e `Login.maxDurationSeconds`) e conta ativa; senão faz `$this->Auth->logout()`. A gestão (`Admin\App::beforeFilter()`, para todas as ações, também as dos módulos) recusa (403) quem tem sessão mas não tem um papel de gestão (um freguês).
- Login: `LoginService` (freguesias) e `PlatformLogin` verificam as credenciais e auditam; não escrevem na sessão. O controlador abre-a: `$this->Auth->setUser($user)` (renova o id da sessão), `UserSession::start()` e `TenantSession::bind()`; no logout, `$this->Auth->logout()` (renova o id). Na plataforma, o `Auth->setUser()` só acontece depois do segundo fator, seguido de `PlatformLogin::recordSecondFactor()`; `PlatformLogin::authenticated()` (e portanto a `GlobalAuthorization`) exige o utilizador do Auth **e** essa marca. Nunca revelar se um email tem conta (mesma mensagem e tempo semelhante em todas as falhas); contas sem palavra-passe nunca entram. Os limites (`LoginThrottle`) contam só tentativas FALHADAS (5 por email, 20 por IP, em 15 minutos): logins com sucesso atrás do mesmo IP nunca bloqueiam ninguém.
- Criar contas só com `Users::save()` de um registo novo: um email repetido é recusado (`DuplicateAccountException`), verificado antes de gravar (no NataPHP 1.1.9 o `save()` substituiria a outra conta). Todas as tabelas declaram `$_matchUnique = false` (`TenantScopedTable`, `Tenants`, `PlatformAdmins`): um registo novo é sempre um INSERT, só a chave primária identifica um registo existente.
- Auditoria de contas (`AuditLogger`): logins, logouts, falhas (o email só como HMAC), papéis e permissões. As falhas de login e de 2FA são apagadas ao fim de 90 dias (`Audit.retentionDays`, comando `audit_purge`, cron diário).
- **Administração da junta** (só `junta_admin`, `Admin\App::_requireJuntaAdmin()`): `/gestao/utilizadores` (contas de gestão com `StaffAccounts`: um papel de gestão por conta, permissões, ativa ou não; um email com conta de freguês mantém-na e ganha o papel; ninguém tira a si próprio o papel de administrador) e `/gestao/freguesia` (nome, contactos, horário, cores e brasão; o slug, o domínio, o concelho e o distrito são da plataforma). Cada módulo declara as suas permissões no bootstrap: `Configure::write('Permissions.available.<módulo>/<permissão>', rótulo)`. Um ficheiro público enviado por um utilizador nunca é SVG (correria scripts no site da freguesia): `Uploads::storePublic()` grava-o com a extensão do tipo detetado.
- **Dados sensíveis exigem permissão por módulo.** Ser `staff` não basta para ver os dados da ação social (nem de outros módulos com dados sensíveis): o acesso exige uma permissão explícita desse módulo (`Permissions::has($userId, 'acao_social', 'view')`), atribuída a cada utilizador e auditada (`user_permission`). Um módulo destes nunca verifica só o papel. Os atestados são um destes: `atestados`/`manage` na gestão e na `FilePolicy` dos PDF e dos documentos (o freguês só vê os seus).

## Feature toggles

- As features estão em `config/features.php` (chaves em inglês, rótulos em português) e o estado de cada freguesia em `tenant_features`. Sem linha, a feature está desativada.
- As rotas de um módulo indicam a feature (`'feature' => 'news'`). Com a feature desativada dão 404 (middleware `CheckFeature`).
- Nos controladores: `Features::enabled('x')`. Nas vistas: `{if $features.x}`.

## Nada de versões à medida

Tudo o que é específico de uma junta é configuração (tabela `tenants`) ou feature toggle. Nunca `if ($tenant->slug === ...)`, nunca ramos, templates ou ficheiros por junta. Se uma junta precisa de algo diferente, isso torna-se uma opção configurável para todas.

## Nada de dados reais no repositório

Nenhum nome, brasão, contacto ou dado real de freguesias, pessoas ou entidades no git: nem em seeds, nem em testes, nem em exemplos. Os dados de exemplo usam a freguesia fictícia Vale Exemplo, domínios `.localhost`/`.example`/`.test` e telefones fictícios. As demonstrações privadas ficam em `seeds/private/`, que é ignorado.

## Tema e acessibilidade

- Os tokens são do Ágora Design System (`tokens/agora.css`, MIT, AMA), sem as paletas primary/secondary do gov.pt nem a marca Ágora. O site nunca pode parecer um serviço da administração central: a identidade da freguesia (brasão e cores) está sempre visível.
- As cores da freguesia entram como CSS custom properties `--tenant-*`, calculadas por `TenantColors` com contraste AA garantido: texto sobre a cor ≥ 4,5:1; a cor como texto sobre branco ≥ 4,5:1 (`--tenant-*-text`); contornos e ícones ≥ 3:1 (`--tenant-*-ui`). Os tons de hover, ativo e subtil saem de `color-mix()`, nunca de valores fixos.
- Layouts: `lang="pt-PT"`, skip link, landmarks (header/nav/main/footer), viewport sem `maximum-scale` nem `user-scalable=no`, foco sempre visível (`--color-focus`), contraste AA.
- Recursos sempre locais: fontes (Noto Sans, só os pesos dos tokens, latin e latin-ext, woff2), scripts (htmx, os do Nata em `public/nata/` e as traduções em `public/i18n/`) e imagens são servidos pela instalação. Nenhum CDN, Google Fonts nem domínio de terceiros. `public/nata/` não vai para o git: o `composer install`/`update` copia-o do core (`sync-nata-assets.php`, nos `scripts` do `composer.json`).
- CSS: `npm run build:css` gera `public/css/app.css` a partir de `resources/css/app.css`.

## Formulários (form builder do Nata)

- Classes em `src/Form/<Entidade>/<Nome>.php` (`Auth/Login`, `Auth/SetPassword`, `Auth/Logout`, `Platform/Login`, `Platform/Code`), a estender `App\Form\App` (tema `junta`), com os campos reutilizáveis em `src/Form/Traits/`. No controlador: `$form = $this->Form->get('Auth/Login'); if (!$form->isValid()) { return null; }`. No template: `{Form->open form='Auth/Login'}`, `{Form->render field='email'}`, `{Form->close}` (o `close` emite os campos escondidos, incluindo o `_csrfToken`).
- Os formulários são AJAX por omissão: o `nata.form.min.js` envia-os por fetch (JSON + `X-CSRF-Token`) e o servidor responde com o estado do formulário em JSON ou, num redirect, com 201 e `Nata-Location`. **Têm de funcionar também sem JavaScript**, como POST normal: `App\Form\App` acrescenta o `_csrfToken` como campo escondido (só de leitura, para não se perder quando o formulário é mostrado de novo) e o trait `Controller/Traits/FormRendering` devolve HTML a um POST normal (o componente Form marca como JSON a resposta de qualquer formulário submetido) e deixa as variáveis da página fora do JSON. **Não passar `class=` ao `{Form->open}`**: substitui as classes `nata form-ajax` e o formulário deixa de ser AJAX. Pôr o espaçamento num `<div>` dentro ou à volta.
- Um formulário cuja resposta tem de ser uma página (ex.: os códigos de recuperação da configuração do 2FA) é um POST normal: `$form->ajax(false)` no controlador, antes de o mostrar.
- Erros que só aparecem depois do `isValid()`: `$form->fieldError('password', $mensagem)` no campo, ou `$form->formError($mensagem)` na região `role="alert"` do formulário (o campo `fieldFormError()`, renderizado com `{Form->render field='form_error'}`; é aí que aparece a mensagem única das falhas de login). `App\Form\App::toArray()` volta a aplicá-los ao JSON e nunca devolve uma palavra-passe escrita.
- Tema `templates/Form/junta/` (`default.tpl` e um template por tipo de elemento usado; um tipo novo precisa do seu template aqui): classes Ágora (`.field-label`, `.field`, `.field-error`), `label for`/`id`, marca de obrigatório, o elemento de erro com o id `<id>-error` referido pelo `aria-describedby` do campo, `aria-invalid` quando inválido (no AJAX, `public/js/junta-aberta.js` faz o mesmo), sem placeholder no lugar do rótulo. As palavras-passe nunca são mostradas de novo.
- Campos escondidos cujo valor não deve vir do pedido (o email como `username` da definição da palavra-passe, as marcas dos botões) são `readOnly`. Um formulário sem campos nunca é "submetido" (o Nata só vê dados com a chave do formulário): dar-lhe um campo `hidden` (ex.: `Auth/Logout`, o botão "Sair").
- Atributos HTML como `autocomplete`/`inputmode` só chegam ao campo dentro de `'attrs'`.
- Mensagens do core em pt-PT em `resources/locales/por/default.po` (copiadas do acertEV). As do JavaScript do Nata estão em `public/i18n/pt.js`, gerado do `.po` (`php bin/nata.php generate_i18n_js --locale pt --force`, versionado; regenerar depois de mudar o `.po`), ligado em `templates/http/shared/_scripts.tpl`.

## Testes

- `vendor/bin/phpunit`. O que toca em tabelas estende `TestCase\DatabaseTestCase` (cada teste corre numa transação desfeita no fim).
- O `redirect()` do NataPHP (também o do componente Auth) chama `exit()`, por isso os controladores testam-se com pedidos reais em `TestCase\HttpTestCase`: arranca o servidor do PHP com `tests/Http/router.php` (a aplicação na base de testes, com os mesmos ficheiros, hosts e chaves do `tests/bootstrap.php`: manter os dois iguais), grava (commit) o que o teste escreve e esvazia todas as tabelas no fim. O servidor recebe uma porta livre do sistema e tem de responder com o seu id em `/__test-server-id` (no Windows um segundo `php -S` numa porta ocupada arranca sem erro e responderia o servidor de outra execução).
- A freguesia de um pedido sai do host: cada pedido diz o host (`$this->get('vale.localhost', '/entrar')`); o host da plataforma é `self::PLATFORM_HOST`. Os formulários enviam-se com o nome do formulário (`['auth__login' => ['email' => …]]`), como POST normal (`post()`, com o token CSRF do cookie) ou como o `nata.form.js` (`postAjax()`).
- `configureServer(['Login.idleSeconds' => -1])` muda a configuração do servidor até ao fim do teste. A cache do servidor (limites de tentativas, features) é esvaziada antes de cada teste, porque os ids repetem-se.
- Só no `tests/Http/router.php` (nunca na aplicação): o cabeçalho `X-Test-Remote-Addr` muda o IP do cliente (limites por IP), `/__test/throw/<código>` lança uma exceção dentro da freguesia (páginas de erro) e a política de ficheiros `test-allowed`.
- Os testes de serviço que precisam de várias sessões usam `TestCase\MemorySession`.

## Estilo de código

- Sem alinhamento de colunas com espaços (atribuições, arrays, docblocks).
- Sem nomes de classe qualificados inline: declarar `use` no topo.
- Docblock em todas as classes e métodos (descrição, `@param`, `@return`, `@throws`), em inglês.
- Nomes de variáveis descritivos, sem abreviaturas.
- Chavetas em todas as estruturas de controlo.

## Emails

- Só com `App\Core\Mail\TenantMail::send($para, $assunto, $parágrafos, $botão)`: texto e HTML (tabelas e estilos inline, nome e cor da freguesia, sem imagens), remetente `Mail.fromAddress` com o nome da freguesia, respostas para o email da freguesia. Uma falha fica no log e nunca interrompe o pedido. Links absolutos com `TenantMail::url($caminho)`.
- Transporte `Log` em desenvolvimento e nos testes (`var/logs/email.log`; nos testes HTTP, `sentEmails()` e `linkInLastEmail()` do `HttpTestCase`), `Smtp` em produção.
- Formulários públicos sem conta: `App\Core\Http\SubmissionLimit` (por IP, por freguesia e ação). Números visíveis por freguesia (ocorrência n.º 12, atestado n.º 7/2026): `App\Core\Content\Sequence::next()` dentro de `Sequence::retry()`, com um UNIQUE `(tenant_id, …)`.

## Comandos

- `php bin/nata.php schema_migrate`: aplica as migrações em falta.
- `php bin/nata.php seed [file]`: cria a freguesia de um seed.json (por omissão, Vale Exemplo).
- `php bin/nata.php tenant_create --slug=… --name=… --domain=…`: cria uma freguesia.
- `php bin/nata.php user_create --tenant=… --email=… --name=… --role=…`: cria uma conta numa freguesia.
- `php bin/nata.php user_permission --tenant=… --email=… --module=… --permission=… [--revoke]`: dá ou retira uma permissão de um módulo.
- `php bin/nata.php platform_admin_create --email=… --name=…`: cria um administrador da plataforma.
- `php bin/nata.php audit_purge`: aplica os prazos de conservação do `audit_log` (cron diário).
- `php bin/nata.php retention_purge`: aplica os prazos de conservação dos módulos em todas as freguesias (cron diário). Cada módulo regista o seu no bootstrap com `RetentionJobs::register(nome, fn (): int)`, que só trabalha na freguesia atual (o comando define-a; o módulo nunca). Hoje: `issues.unconfirmed` (ocorrências por confirmar há mais de `Issues.unconfirmedDays`, 7 dias, com as fotografias) `requests.unconfirmed` (mensagens de contacto por confirmar há mais de `Requests.unconfirmedDays`, 7 dias) e `services.unconfirmed` (pedidos de serviços sem conta por confirmar há mais de `Services.unconfirmedDays`, 7 dias, com os documentos).
- `php bin/nata.php generate_i18n_js --locale pt --force`: gera `public/i18n/pt.js` a partir de `resources/locales/por/default.po`.
- `vendor/bin/phpunit`: testes (base `DB_TEST_NAME`, reconstruída em cada execução).
