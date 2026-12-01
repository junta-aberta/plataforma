# Junta Aberta: regras de arquitetura

Plataforma para juntas de freguesia: uma instalação, uma ou muitas freguesias (tenants). NataPHP (usar a versão instalada tal como está; não a modernizar nem alterar o core), Tailwind CSS v4 (sem DaisyUI), HTMX, MySQL/MariaDB. Todo o texto de interface em português de Portugal.

## Estrutura por domínio

- Cada funcionalidade vive em `Domain/<Módulo>/`: `src/Controller`, `src/Model/Table`, `src/Model/Entity`, `templates/http/<Módulo>/`, `config/routes.inc.php`, `config/bootstrap.inc.php`, `config/schema/*.sql`. É um plugin local (namespace `Domain\<Módulo>`), carregado em `config/plugins.php`. Um módulo novo precisa da sua entrada psr-4 em `composer.json`.
- O núcleo partilhado está em `src/Core/` (Tenancy, Features, Auth, Audit, Ficheiros, Cache, Tema). Um módulo pode usar o núcleo; o núcleo nunca depende de um módulo; um módulo não usa as classes de outro módulo diretamente.
- Migrações: `AAAA-MM-DD_NNN_descricao.sql`, aplicadas por ordem do nome com `php bin/nata.php schema_migrate`. Nunca alterar uma migração já aplicada: criar outra.

## Multi-tenancy: scoping obrigatório

- Toda a tabela de domínio tem `tenant_id INT UNSIGNED NOT NULL` com FK para `tenants`, um índice a começar por `tenant_id`, `UNIQUE (tenant_id, id)`, e todos os seus UNIQUE começam por `tenant_id`.
- FKs entre tabelas de domínio são compostas: `(tenant_id, x_id) REFERENCES x (tenant_id, id)`.
- Toda a tabela de domínio estende `App\Core\Tenancy\TenantScopedTable`. O scoping é imposto em `TenantScopedQuery::sql()` (SELECT, UPDATE, DELETE e INSERT). Sem tenant no `TenantContext`, nenhuma query corre (falha fechada). O schema é validado na primeira query.
- Desativar o scoping só em código de administração global, com `TenantContext::semScoping()` ou `executarComo()` e uma `AutorizacaoGlobal`. Cada uso fica no `audit_log`. Nunca em `Domain/`.
- Nada de código especial para instalações com uma ou com muitas freguesias.
- Nada de SQL direto, `ConnectionManager`, `Nata\Database\Query` nem UPSERT em `Domain/`.
- `join()`, `innerJoin()`, `leftJoin()` e `rightJoin()` manuais são proibidos em `Domain/`, porque o tenant da tabela juntada não é filtrado. Usar associações. Se for mesmo preciso, a linha leva o comentário `// junta-aberta: join-justificado: <motivo>` e a condição de `tenant_id` da tabela juntada.
- Todo o código fora do pedido HTTP (comandos, cron, filas) define o tenant explicitamente com `ExecutorTenant::executar()` / `paraCadaTenant()` (ou `_paraTenant()` nos comandos), que limpam o contexto num `finally`. Nunca assumir um tenant herdado.
- Ficheiros privados (anexos, PDFs de atestados, fotos de ocorrências): só com `ArmazenamentoFicheiros::guardarPrivado()`, em `storage/tenants/{tenant_id}/`, com nomes UUID. São servidos só pelo controlador `Ficheiros` (`/ficheiros/<uuid>`), que confirma o tenant e a permissão (`PoliticaFicheiros::registar()` no bootstrap do módulo). Nunca um URL direto. Os ficheiros públicos (brasão, imagens de notícias) vão para `public/tenants/{tenant_id}/` com `guardarPublico()`.
- Cache: só com `App\Core\Cache\CacheTenant`, que prefixa as chaves com o tenant. Nunca `Nata\Cache\Cache` em `Domain/`. A cache de queries (`->cache()`, `get(..., ['cache' => ...])`) já é prefixada pela `TenantScopedQuery`.
- Sessões: o cookie é só do host (sem `cookieDomain`), Secure, HttpOnly e SameSite=Lax. No login, chamar `SessaoTenant::associar()`. Uma sessão de outra freguesia é destruída.
- `tests/TestCase/ArquiteturaTest.php` verifica estas regras e `IsolamentoGenericoTest` cobre automaticamente qualquer tabela nova. Ambos têm de passar sempre.

## Bugs do NataPHP

Os bugs NATAPHP-1 a 6 encontrados aqui estão corrigidos no `nataphp/core` 1.1.9 (documentação em `nataphp-bugs.md`, no repositório do core) e já não há contornos no projeto. Se um bug novo do core obrigar a um contorno: documentá-lo com reprodução para o core, marcar o código com `CONTORNO-NATAPHP-<n>` e acrescentar um teste-sentinela que falhe quando o core for corrigido, para o contorno ser retirado. Nunca alterar o core a partir daqui.

## Utilizadores e permissões

- Contas por freguesia (`utilizadores`, com scoping): o mesmo email em duas freguesias são duas contas. O email é comparado normalizado (sem espaços nas pontas, em minúsculas).
- Papéis fixos por freguesia: `fregues`, `funcionario`, `executivo`, `administrador_junta`.
- Administradores da plataforma numa tabela global separada, com 2FA obrigatório, só no host dedicado (`Tenancy.hostPlataforma`). São os únicos que obtêm `AutorizacaoGlobal`. As rotas da plataforma têm `'plataforma' => true` e só respondem nesse host (`VerificarArea`).
- Login: `ServicoLogin` (freguesias) e `LoginPlataforma`. Nunca revelar se um email tem conta (mesma mensagem e tempo semelhante em todas as falhas); contas sem palavra-passe nunca entram; o id da sessão é renovado no login. Os limites contam só tentativas FALHADAS (5 por email, 20 por IP, em 15 minutos): logins com sucesso atrás do mesmo IP nunca bloqueiam ninguém.
- Criar contas só com `Utilizadores::save()` de um registo novo: um email repetido é recusado (`ContaDuplicadaException`), porque o `save()` do NataPHP trataria o registo como existente e substituiria a outra conta.
- Auditoria de contas: logins, logouts, falhas (o email só como HMAC), papéis e permissões. As falhas de login e de 2FA são apagadas ao fim de 90 dias (`auditoria_limpar`, cron diário).
- **Dados sensíveis exigem permissão por módulo.** Ser funcionário não basta para ver os dados da ação social (nem de outros módulos com dados sensíveis): o acesso exige uma permissão explícita desse módulo, atribuída a cada utilizador e auditada. Um módulo destes nunca verifica só o papel.

## Feature toggles

- As features estão em `config/features.php` e o estado de cada freguesia em `tenant_features`. Sem linha, a feature está desativada.
- As rotas de um módulo indicam a feature (`'feature' => 'noticias'`). Com a feature desativada dão 404 (middleware `VerificarFeature`).
- Nos controladores: `Features::ativa('x')`. Nas vistas: `{if $features.x}`.

## Nada de versões à medida

Tudo o que é específico de uma junta é configuração (tabela `tenants`) ou feature toggle. Nunca `if ($tenant->slug === ...)`, nunca ramos, templates ou ficheiros por junta. Se uma junta precisa de algo diferente, isso torna-se uma opção configurável para todas.

## Nada de dados reais no repositório

Nenhum nome, brasão, contacto ou dado real de freguesias, pessoas ou entidades no git: nem em seeds, nem em testes, nem em exemplos. Os dados de exemplo usam a freguesia fictícia Vale Exemplo, domínios `.localhost`/`.example`/`.test` e telefones fictícios. As demonstrações privadas ficam em `seeds/private/`, que é ignorado.

## Tema e acessibilidade

- Os tokens são do Ágora Design System (`tokens/agora.css`, MIT, AMA), sem as paletas primary/secondary do gov.pt nem a marca Ágora. O site nunca pode parecer um serviço da administração central: a identidade da freguesia (brasão e cores) está sempre visível.
- As cores da freguesia entram como CSS custom properties `--tenant-*`, calculadas por `CoresTenant` com contraste AA garantido: texto sobre a cor ≥ 4,5:1; a cor como texto sobre branco ≥ 4,5:1 (`--tenant-*-text`); contornos e ícones ≥ 3:1 (`--tenant-*-ui`). Os tons de hover, ativo e subtil saem de `color-mix()`, nunca de valores fixos.
- Layouts: `lang="pt-PT"`, skip link, landmarks (header/nav/main/footer), viewport sem `maximum-scale` nem `user-scalable=no`, foco sempre visível (`--color-focus`), contraste AA.
- Recursos sempre locais: fontes (Noto Sans, só os pesos dos tokens, latin e latin-ext, woff2), scripts (htmx) e imagens são servidos pela instalação. Nenhum CDN, Google Fonts nem domínio de terceiros.
- CSS: `npm run build:css` gera `public/css/app.css` a partir de `resources/css/app.css`.

## Estilo de código

- Sem alinhamento de colunas com espaços (atribuições, arrays, docblocks).
- Sem nomes de classe qualificados inline: declarar `use` no topo.
- Docblock em todas as classes e métodos (descrição, `@param`, `@return`, `@throws`), em português de Portugal.
- Nomes de variáveis descritivos, sem abreviaturas.
- Chavetas em todas as estruturas de controlo.

## Comandos

- `php bin/nata.php schema_migrate`: aplica as migrações em falta.
- `php bin/nata.php seed [ficheiro]`: cria a freguesia de um seed.json (por omissão, Vale Exemplo).
- `php bin/nata.php tenant_criar --slug=… --nome=… --dominio=…`: cria uma freguesia.
- `vendor/bin/phpunit`: testes (base `DB_TEST_NAME`, reconstruída em cada execução).
