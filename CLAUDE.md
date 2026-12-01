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

- Cada funcionalidade vive em `Domain/<Module>/`: `src/Controller`, `src/Model/Table`, `src/Model/Entity`, `templates/http/<Module>/`, `config/routes.inc.php`, `config/bootstrap.inc.php`, `config/schema/*.sql`. É um plugin local (namespace `Domain\<Module>`), carregado em `config/plugins.php`. Um módulo novo precisa da sua entrada psr-4 em `composer.json`. Módulos: `News`, `Notices`, `Events`, `Documents`, `Pages`, `Orgaos`, `Services`, `Requests`, `Atestados`, `Issues`.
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
- Ficheiros privados (anexos, PDFs de atestados, fotos de ocorrências): só com `FileStorage::storePrivate()`, em `storage/tenants/{tenant_id}/`, com nomes UUID. São servidos só pelo controlador `Files` (`/ficheiros/<uuid>`), que confirma o tenant e a permissão (`FilePolicy::register()` no bootstrap do módulo). Nunca um URL direto. Os ficheiros públicos (brasão, imagens de notícias) vão para `public/tenants/{tenant_id}/` com `storePublic()`.
- Cache: só com `App\Core\Cache\TenantCache`, que prefixa as chaves com o tenant. Nunca `Nata\Cache\Cache` em `Domain/`. A cache de queries (`->cache()`, `get(..., ['cache' => ...])`) já é prefixada pela `TenantScopedQuery`.
- Sessões: o cookie é só do host (sem `cookieDomain`), Secure, HttpOnly e SameSite=Lax. No login, chamar `TenantSession::bind()`. Uma sessão de outra freguesia é destruída.
- `tests/TestCase/ArchitectureTest.php` verifica estas regras e `GenericIsolationTest` cobre automaticamente qualquer tabela nova. Ambos têm de passar sempre.

## Bugs do NataPHP

Os bugs NATAPHP-1 a 6 encontrados aqui estão corrigidos no `nataphp/core` 1.1.9 (documentação em `nataphp-bugs.md`, no repositório do core) e já não há contornos no projeto. Se um bug novo do core obrigar a um contorno: documentá-lo com reprodução para o core, marcar o código com `CONTORNO-NATAPHP-<n>` e acrescentar um teste-sentinela que falhe quando o core for corrigido, para o contorno ser retirado. Nunca alterar o core a partir daqui.

## Utilizadores e permissões

- Contas por freguesia (`users`, com scoping): o mesmo email em duas freguesias são duas contas. O email é comparado normalizado (sem espaços nas pontas, em minúsculas).
- Papéis fixos por freguesia (`Roles`): `fregues`, `staff` (funcionário), `executivo`, `junta_admin` (administrador da junta).
- Administradores da plataforma numa tabela global separada (`platform_admins`), com 2FA obrigatório, só no host dedicado (`Tenancy.platformHost`). São os únicos que obtêm `GlobalAuthorization`. As rotas da plataforma têm o prefixo `platform` e só respondem nesse host (`CheckArea`); os hosts das freguesias nunca as servem.
- Login: `LoginService` (freguesias) e `PlatformLogin`. Nunca revelar se um email tem conta (mesma mensagem e tempo semelhante em todas as falhas); contas sem palavra-passe nunca entram; o id da sessão é renovado no login. Os limites (`LoginThrottle`) contam só tentativas FALHADAS (5 por email, 20 por IP, em 15 minutos): logins com sucesso atrás do mesmo IP nunca bloqueiam ninguém.
- Criar contas só com `Users::save()` de um registo novo: um email repetido é recusado (`DuplicateAccountException`), porque o `save()` do NataPHP trataria o registo como existente e substituiria a outra conta.
- Auditoria de contas (`AuditLogger`): logins, logouts, falhas (o email só como HMAC), papéis e permissões. As falhas de login e de 2FA são apagadas ao fim de 90 dias (`Audit.retentionDays`, comando `audit_purge`, cron diário).
- **Dados sensíveis exigem permissão por módulo.** Ser `staff` não basta para ver os dados da ação social (nem de outros módulos com dados sensíveis): o acesso exige uma permissão explícita desse módulo (`Permissions::has($userId, 'acao_social', 'view')`), atribuída a cada utilizador e auditada. Um módulo destes nunca verifica só o papel.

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
- Recursos sempre locais: fontes (Noto Sans, só os pesos dos tokens, latin e latin-ext, woff2), scripts (htmx) e imagens são servidos pela instalação. Nenhum CDN, Google Fonts nem domínio de terceiros.
- CSS: `npm run build:css` gera `public/css/app.css` a partir de `resources/css/app.css`.

## Estilo de código

- Sem alinhamento de colunas com espaços (atribuições, arrays, docblocks).
- Sem nomes de classe qualificados inline: declarar `use` no topo.
- Docblock em todas as classes e métodos (descrição, `@param`, `@return`, `@throws`), em inglês.
- Nomes de variáveis descritivos, sem abreviaturas.
- Chavetas em todas as estruturas de controlo.

## Comandos

- `php bin/nata.php schema_migrate`: aplica as migrações em falta.
- `php bin/nata.php seed [file]`: cria a freguesia de um seed.json (por omissão, Vale Exemplo).
- `php bin/nata.php tenant_create --slug=… --name=… --domain=…`: cria uma freguesia.
- `php bin/nata.php user_create --tenant=… --email=… --name=… --role=…`: cria uma conta numa freguesia.
- `php bin/nata.php platform_admin_create --email=… --name=…`: cria um administrador da plataforma.
- `php bin/nata.php audit_purge`: aplica os prazos de conservação do `audit_log` (cron diário).
- `vendor/bin/phpunit`: testes (base `DB_TEST_NAME`, reconstruída em cada execução).
