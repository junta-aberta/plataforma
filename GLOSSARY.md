# Glossário

O código, o schema e a documentação técnica do Junta Aberta estão em inglês. A exceção são os termos institucionais e jurídicos portugueses que não têm um equivalente inglês fiel: esses ficam em português, sem acentos, mesmo dentro do código (`fregues`, `editais`, `AtestadosController`, `junta_admin`). Este glossário diz quais são, que formas tomam no código, e o que significam na lei e na prática. A segunda parte lista os termos do domínio que foram traduzidos.

Regras (ver também a secção «Língua do código» do [CLAUDE.md](CLAUDE.md)):

- Os termos desta lista estão em [`config/glossary.php`](config/glossary.php) (singular ⇒ plural). O [`config/inflections.php`](config/inflections.php) ensina-os ao `Inflector` do NataPHP, que só conhece inglês (sem isso, `edital` daria `editals` e `fregueses` daria `freguese`). O `tests/TestCase/GlossaryInflectorTest.php` verifica, para cada termo, plural e singular, nomes de tabela e de classe, a entidade por omissão, as chaves estrangeiras e as propriedades das associações, e verifica que a tabela abaixo tem exatamente os mesmos termos que `config/glossary.php`.
- Um termo português novo no código precisa de uma linha em `config/glossary.php`, uma linha na tabela abaixo e uma secção que o explique. O teste falha se faltar alguma delas.
- Na interface, os termos escrevem-se com acentos e por extenso («freguês», «ação social», «órgãos da freguesia»).

## Termos mantidos em português

A tabela é lida pelo `GlossaryInflectorTest`: cada linha começa pelo singular e pelo plural, entre acentos graves.

<!-- glossary-terms:start -->
| Singular | Plural | Classe / entidade | Tabela | Chave estrangeira | Onde aparece hoje |
|---|---|---|---|---|---|
| `freguesia` | `freguesias` | `Freguesia` | `freguesias` | `freguesia_id` | Só na interface e em documentação: no código, a freguesia é um `tenant` (tabela `tenants`, `tenant_id`). |
| `junta` | `juntas` | `Junta` | `juntas` | `junta_id` | Papel `junta_admin` (`Roles::JUNTA_ADMIN`). |
| `assembleia` | `assembleias` | `Assembleia` | `assembleias` | `assembleia_id` | Valor `assembleia` de `orgao_members.orgao` (módulo `Orgaos`) e de `meetings.orgao` (módulo `Meetings`). |
| `executivo` | `executivos` | `Executivo` | `executivos` | `executivo_id` | Papel `executivo` (`Roles::EXECUTIVO`); valor `executivo` de `orgao_members.orgao`. |
| `orgao` | `orgaos` | `Orgao` | `orgaos` | `orgao_id` | Módulo `plugins/Orgaos`, feature `orgaos`; tabela `orgao_members` (coluna `orgao`). Um mandato é `office_term` (traduzido). |
| `fregues` | `fregueses` | `Fregues` | `fregueses` | `fregues_id` | Papel `fregues` (`Roles::FREGUES`). |
| `atestado` | `atestados` | `Atestado` | `atestados` | `atestado_id` | Serviços do catálogo que emitem documento (`plugins/Services`). |
| `edital` | `editais` | `Edital` | `editais` | `edital_id` | Categoria `edital` do módulo `Documents` (`Documents.categories`). |
| `concelho` | `concelhos` | `Concelho` | `concelhos` | `concelho_id` | Coluna `tenants.concelho`, opção `--concelho`. |
| `distrito` | `distritos` | `Distrito` | `distritos` | `distrito_id` | Coluna `tenants.distrito`, opção `--distrito`. |
| `acao_social` | `acao_social` | `AcaoSocial` | `acao_social` | `acao_social_id` | Módulo de permissões `acao_social` (`user_permissions.module`). |
<!-- glossary-terms:end -->

As formas compostas seguem as mesmas regras: `JuntaEdital` ⇒ tabela `junta_editais`; `tenant_fregueses` ⇒ classe `TenantFregues`. `acao_social` não tem plural próprio (é uma área de competências, não uma coisa que se conte), por isso o plural é igual ao singular.

### freguesia

**Na lei:** a freguesia é uma autarquia local, a par do município (Constituição da República Portuguesa, art. 236.º). O regime jurídico das autarquias locais, incluindo as atribuições das freguesias e as competências dos seus órgãos, está na Lei n.º 75/2013, de 12 de setembro (Anexo I). O território das freguesias resulta da reorganização administrativa feita pela Lei n.º 11-A/2013 e das alterações posteriores.

**Na prática:** é a unidade de cada instalação do Junta Aberta para o cidadão: cada freguesia tem o seu domínio, o seu brasão, as suas cores e as suas features.

**No código:** a freguesia é um **tenant** (a primitiva de multi-tenancy: `tenants`, `Tenant`, `TenantContext`, `tenant_id`). «Freguesia» só aparece na interface, na documentação e, se um dia for preciso, em nomes compostos de instituições (por exemplo, uma assembleia de freguesia é `assembleia`, não `assembleia_freguesia`). As formas da tabela acima estão registadas para que o `Inflector` nunca produza `freguesium` (o singular de «freguesia» pelas regras inglesas).

### junta

**Na lei:** a junta de freguesia é o órgão executivo colegial da freguesia (CRP, art. 246.º; Lei n.º 75/2013, Anexo I, que fixa as suas competências). É composta pelo presidente e por vogais, um dos quais secretário e outro tesoureiro (composição e eleição dos vogais pela assembleia de freguesia: Lei n.º 169/99, de 18 de setembro, na parte ainda em vigor).

**Na prática:** «a junta» designa também os serviços e as instalações da freguesia («ir à junta»). Não tem tradução fiel: «parish council» confunde-se com instituições de outros países e não distingue a junta da assembleia.

**No código:** `junta_admin` é o papel de administração da junta (antes `administrador_junta`), com a constante `Roles::JUNTA_ADMIN`. O nome do projeto, Junta Aberta, também vem daqui.

### assembleia

**Na lei:** a assembleia de freguesia é o órgão deliberativo da freguesia, eleito por sufrágio universal pelos cidadãos recenseados na freguesia (CRP, art. 245.º). Fiscaliza a junta e aprova, entre outros, o orçamento e as opções do plano (Lei n.º 75/2013, Anexo I). Nas freguesias muito pequenas pode ser substituída pelo plenário dos cidadãos eleitores (CRP, art. 245.º; Lei n.º 169/99).

**Na prática:** reúne em sessões ordinárias e extraordinárias, cujas convocatórias e deliberações com eficácia externa são publicitadas por edital.

**No código:** o valor `assembleia` de `orgao_members.orgao` (módulo `Orgaos`: os membros da assembleia em cada mandato) e de `meetings.orgao` (módulo `Meetings`: as sessões da assembleia, em `/reunioes?orgao=assembleia`). Sem `_freguesia`: no contexto de um tenant, não há outra assembleia.

### executivo

**Na lei:** a lei fala de «órgão executivo» (a junta de freguesia) e dos seus membros: o presidente e os vogais. «O executivo» não é um termo jurídico próprio, mas é a forma corrente de designar a junta enquanto órgão e o conjunto dos seus membros.

**Na prática:** os membros do executivo são os eleitos que dirigem a freguesia e a quem são delegadas áreas (pelouros).

**No código:** `executivo` é o papel dos membros da junta (`Roles::EXECUTIVO`, valor guardado `executivo`). Não se traduz para `executive` porque em inglês não tem o sentido de «membro do órgão executivo de uma autarquia».

### orgao

**Na lei:** os órgãos representativos da freguesia são a assembleia de freguesia e a junta de freguesia (CRP, art. 244.º; Lei n.º 75/2013, Anexo I).

**Na prática:** a página «Órgãos da freguesia» apresenta a composição da assembleia e da junta, os eleitos e os mandatos.

**No código:** o módulo `plugins/Orgaos` e a feature `orgaos` (URL `/orgaos`). «Bodies» seria ambíguo e perderia o sentido jurídico de «órgão da autarquia».

### fregues

**Na lei e na prática:** freguês é o habitante de uma freguesia; para efeitos eleitorais, os cidadãos recenseados na freguesia elegem a assembleia de freguesia. Não há equivalente inglês (nem «parishioner», que tem sentido religioso, nem «resident», que é mais largo).

**No código:** `fregues` é o papel base de uma conta de cidadão (`Roles::FREGUES`, valor guardado `fregues`), sem acesso à gestão. Plural `fregueses`, singular registado explicitamente porque as regras inglesas dariam `freguese` e `fregue`.

### atestado

**Na lei:** a passagem de atestados é uma competência da junta de freguesia, nos termos da lei (Lei n.º 75/2013, Anexo I, competências da junta). Os atestados de residência, de vida e de situação económica dos cidadãos são regulados pelo Decreto-Lei n.º 135/99, de 22 de abril (modernização administrativa), que define em que condições a junta os pode passar (por exemplo, com base no conhecimento dos seus membros, em prova documental ou em prova testemunhal). Confirmar sempre o texto em vigor antes de implementar regras sobre atestados.

**Na prática:** o atestado de residência é o pedido mais frequente nas juntas. «Certificate» ou «attestation» não distinguem o atestado da junta de outras certidões e declarações.

**No código:** os atestados não têm módulo próprio: são serviços do catálogo (`plugins/Services`, URL `/servicos`) que emitem um documento numerado (`service_documents`), configurados por cada freguesia (título, texto e perguntas). Os PDFs são ficheiros privados (`FileStorage::storePrivate()`) e os pedidos exigem a permissão `services/restricted`. O termo fica no glossário porque aparece nos dados, nos textos e nos endereços (`atestado-de-residencia`).

### edital

**Na lei:** o edital é a forma legal de publicitação das deliberações dos órgãos das autarquias locais e das decisões dos seus titulares destinadas a ter eficácia externa: são afixadas em edital nos lugares de estilo e publicadas no sítio da autarquia na internet (Lei n.º 75/2013, Anexo I, publicidade das deliberações). O Código do Procedimento Administrativo (Decreto-Lei n.º 4/2015, de 7 de janeiro) também prevê o edital como forma de notificação, por exemplo quando os interessados são desconhecidos ou em número que torne inconveniente outra forma.

**Na prática:** editais de convocatória da assembleia, de deliberações, de consultas públicas, de concursos. A data de afixação conta: um edital tem efeitos jurídicos e tem de ficar registado o que foi publicado e quando.

**No código:** `edital` / `editais`: a categoria `edital` do módulo `Documents` (`Documents.categories`, em `/documentos?categoria=edital`), sem módulo próprio; a data da publicação fica em `documents.published_at`. Fica em português precisamente porque **não é um aviso** (ver abaixo).

### concelho

**Na lei:** o concelho é a circunscrição territorial do município (o município é a autarquia; o concelho é o seu território). A freguesia é uma divisão do concelho.

**Na prática:** usa-se para identificar a freguesia («Freguesia de X, concelho de Y»).

**No código:** a coluna `tenants.concelho` e a opção `--concelho` do comando `tenant_create`. «County» ou «municipality» não correspondem.

### distrito

**Na lei:** o distrito é uma divisão administrativa que a Constituição mantém enquanto as regiões administrativas não estiverem instituídas (CRP, art. 291.º). Os governos civis foram extintos, mas o distrito continua a ser usado como referência territorial (por exemplo, círculos eleitorais e organização de serviços do Estado).

**No código:** a coluna `tenants.distrito` e a opção `--distrito` do comando `tenant_create`. «District» seria um falso amigo com significados diferentes noutros países.

### acao_social

**Na lei:** a ação social é uma das atribuições das freguesias (Lei n.º 75/2013, Anexo I), concretizada em apoios a pessoas em situação de vulnerabilidade, muitas vezes em articulação com o município e a segurança social. Trata dados pessoais sensíveis (situação económica, saúde, agregado familiar).

**No código:** `acao_social` é o nome de módulo das permissões explícitas (`user_permissions.module = 'acao_social'`, com as permissões `view` e `edit`). Ser `staff` não basta: o acesso aos dados da ação social exige uma permissão deste módulo, atribuída a cada utilizador e auditada. «Social services» designaria outra coisa (os serviços da segurança social).

## Edital e aviso: porque um se traduz e o outro não

| | Edital | Aviso |
|---|---|---|
| O que é | Ato de publicitação com **efeito jurídico** (deliberações e decisões com eficácia externa, convocatórias, notificações por edital) | **Comunicação geral** aos fregueses (corte de água, mudança de horário, recolha de monos) |
| Base legal | Lei n.º 75/2013 (publicidade das deliberações); Código do Procedimento Administrativo | Nenhuma em especial |
| Consequências | A data e o conteúdo publicados têm de ficar registados e não podem ser alterados sem rasto | Pode ser editado, expirar ou ser apagado |
| No código | `edital` / `editais`, módulo `Editais` (previsto) | `notice` / `notices`, módulo `plugins/Notices` |
| URL | (a definir, em português) | `/avisos` |

«Aviso» traduz-se para `notice` porque é um conceito genérico com um equivalente inglês fiel. «Edital» não se traduz porque não tem equivalente: «public notice» ou «legal notice» confundir-se-iam com os avisos e apagariam a diferença jurídica que o código tem de respeitar. Manter `editais` no código impede que alguém publique um edital como se fosse um aviso.

## Termos traduzidos

Termos do domínio que, no código, estão em inglês. Na interface e nos URLs continuam em português.

| Português (interface) | Código | Notas |
|---|---|---|
| freguesia | `tenant` / `tenants` | `TenantContext`, `tenant_id`, `TenantCreator`. |
| notícia | `news item` / `news_items` (`NewsItems`, `NewsItem`) | Módulo `plugins/News`, feature `news`, URL `/noticias`. |
| aviso | `notice` / `notices` | Módulo `plugins/Notices`, feature `notices`, URL `/avisos`. Não confundir com edital. |
| evento, agenda | `event` / `events` | Módulo `plugins/Events`, feature `events`, URL `/agenda`. |
| página | `page` / `pages` | Módulo `plugins/Pages`, feature `pages`, URL `/paginas`. |
| documento | `document` / `documents` | Módulo `plugins/Documents`, feature `documents`, URL `/documentos`. |
| serviço | `service` / `services` | Módulo `plugins/Services`, feature `services`, URL `/servicos`. |
| contacto (mensagem) | `contact request` / `contact_requests` | Módulo `plugins/Requests`, feature `requests`, URL `/contacto`. |
| pedido (de um serviço) | `service request` / `service_requests` | Módulo `plugins/Services`, URL `/servicos/pedidos`. |
| caixa de pedidos | `inbox` / `inbox_items` | Núcleo `src/Core/Inbox`, URL `/gestao/pedidos`: todos os pedidos que chegaram à junta, com os estados comuns. |
| prazo (em dias úteis) | `due date` (`due_on`), `business days` | `App\Core\Calendar\BusinessDays`; feriados do Calendas ou calculados (`Holidays`). |
| feriado municipal | `municipal holiday` | `tenants.municipal_holiday`. |
| ocorrência | `issue` / `issues` | Módulo `plugins/Issues`, feature `issues`, URL `/ocorrencias`. |
| cemitério | `cemetery` / `cemeteries` | Módulo `plugins/Cemetery`, feature `cemetery`, URL `/cemiterio`. |
| feira, mercado | `market` / `markets` | Módulo `plugins/Markets`, feature `markets`, URL `/feiras`. |
| feirante | `vendor` | Quem vende numa feira (`VendorApplications`). |
| banca (de feira) | `stall` / `market_stalls` | O lugar de um feirante, com um código marcado no chão. |
| candidatura (de feirante) | `application` / `market_applications` | Pedido de banca, confirmado por email e tratado na caixa de pedidos. |
| horta comunitária | `garden` / `allotment_gardens` | Módulo `plugins/Allotments`, feature `allotments`, URL `/hortas`. |
| talhão (de horta) | `plot` / `allotment_plots` | Não confundir com o talhão do cemitério, que é a `section` de uma sepultura. |
| lista de espera | `waiting list` | `GardenApplications::waitingList()`. |
| tempo, aviso meteorológico, perigo de incêndio | `weather` / `warnings` / `fire` | Módulo `plugins/Weather`, feature `weather`, URL `/tempo`. Um aviso meteorológico do IPMA é um `warning`, nunca um `notice` (os avisos da junta). |
| inventário, bem, abate | `inventory` / `inventory_items` / `written_off` | Módulo `plugins/Inventory`, feature `inventory`, URL `/gestao/inventario`. Uma intervenção no bem (manutenção, inspeção, …) é um `inventory_event`. |
| corte (de luz, de água) | `outage` / `outages` | Módulo `plugins/Outages`, feature `outages`, URL `/cortes`. A inscrição nos avisos por email é uma `outage_subscription`. |
| farmácia de serviço, turno | `pharmacy` / `pharmacy_shifts` | Módulo `plugins/Pharmacies`, feature `pharmacies`, URL `/farmacias`. |
| dar e receber, anúncio | `giveaway` / `giveaway_items` | Módulo `plugins/Giveaways`, feature `giveaways`, URL `/dar-e-receber`. |
| galeria, álbum | `gallery` / `gallery_albums` | Módulo `plugins/Gallery`, feature `gallery`, URL `/galeria`. As fotografias são as do álbum (`Photos`, tabela `files`), como nos outros conteúdos. |
| sepultura, jazigo, ossário, gavetão | `plot` (`cemetery_plots`), tipos `grave`, `tomb`, `ossuary`, `niche` | «Sepultura» é também o nome genérico na interface. |
| concessão (de sepultura) | `concession` (`cemetery_concessions`), `perpetual` / `temporary` | O titular é `holder`. |
| inumação, exumação, trasladação | `burial` (`cemetery_burials`), `exhumation`, `transfer` | A exumação e a trasladação terminam a inumação (`removal_kind`). |
| utilizador, conta | `user` / `users` | `Auth.Users`, `user_id`, `UserSession`, `user_create`. |
| papel | `role` / `roles` | `user_roles.role`, `Roles`. |
| permissão | `permission` / `permissions` | `user_permissions`, `Permissions`. |
| módulo (de permissões) | `module` | `user_permissions.module`. |
| ficheiro | `file` / `files` | `Files.Files`, `FileStorage`, `FilePolicy`, URL `/ficheiros/<uuid>`. |
| brasão | `coat of arms` | `tenants.coat_of_arms_path`, `TenantCreator::setCoatOfArms()`, `coat-of-arms.png` (do `coat-of-arms.svg`). |
| funcionário | `staff` | Papel `staff` (`Roles::STAFF`). |
| administrador da junta | `junta_admin` | Papel `junta_admin` (`Roles::JUNTA_ADMIN`): mantém `junta`. |
| administrador da plataforma | `platform admin` | `platform_admins`, `PlatformAdmins`, `platform_admin_create`. |
| gestão | `admin` (prefixo) | URL `/gestao`, prefixo de rotas `admin`. |
| plataforma | `platform` | URL `/plataforma`, prefixo de rotas `platform`, `Tenancy.platformHost`. |
| auditoria | `audit` | `audit_log`, `AuditLogger`, `audit_purge`. |
| horário (de atendimento) | `opening hours` | `tenants.opening_hours` (`days`, `hours`). |
| cor primária / secundária | `primary color` / `secondary color` | `tenants.primary_color`, `tenants.secondary_color`, `TenantColors`. |
| morada | `address` | `tenants.address`. |
| telefone | `phone` | `tenants.phone`. |
| domínio | `domain` | `tenants.domain`. |
| palavra-passe | `password` | `PasswordPolicy`, `PasswordSetup`, URL `/definir-palavra-passe/<token>`. |
| entrar / sair | `login` / `logout` | URLs `/entrar` e `/sair`. |
| tema | `theme` | `App\Core\Theme`. |
