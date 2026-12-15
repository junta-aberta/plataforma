<p><img src="resources/junta-aberta-logo/logotipo-horizontal.svg" alt="Junta Aberta" width="317" height="58"></p>

# Junta Aberta

Plataforma open source para juntas de freguesia: site público, back-office e, mais tarde, uma API pública. Uma só instalação serve uma ou muitas freguesias. Cada freguesia tem o seu domínio, o seu brasão, as suas cores e os módulos que quiser ativar (notícias, avisos, agenda, documentos, atestados, ocorrências…).

Licença: [EUPL-1.2](LICENSE). Avisos de terceiros: [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md). O nome e o logótipo não fazem parte da licença: ver [MARCA.md](MARCA.md).

> Estado: em validação com as primeiras juntas. Os módulos (em `plugins/`) estão feitos e testados, e a demonstração está em [demo.junta-aberta.pt](https://demo.junta-aberta.pt). Ainda não está em produção em nenhuma junta.

## Tecnologia

PHP 8.2+ com [NataPHP](https://github.com/nataphp/core), MySQL 8 ou MariaDB 10.11+, Tailwind CSS v4 e HTMX. Todos os recursos (fontes, scripts, imagens) são servidos pela própria instalação.

## Instalação local

A instalação em produção (servidor, `.env`, Apache, Cloudflare, email, deploy e cron) está no [INSTALACAO.md](INSTALACAO.md).

1. Dependências:

   ```sh
   composer install
   npm install
   npm run build:css
   ```

   O `composer install` (e o `composer update`) também copia para `public/nata/` os scripts e estilos do NataPHP (formulários), que não vão para o repositório. As traduções desses scripts estão em `public/i18n/pt.js`, gerado de `resources/locales/por/default.po` com `php bin/nata.php generate_i18n_js --locale pt --force`.

2. Configuração: copiar `.env.example` para `.env` e preencher a base de dados local (`DB_DEV_*`) e a de testes (`DB_TEST_NAME`, tem de acabar em `_test`). Copiar `config/local.inc.php.example` para `config/local.inc.php`.

3. Criar as bases de dados (utf8mb4) e aplicar as migrações:

   ```sh
   php bin/nata.php schema_migrate
   ```

4. Criar a freguesia de exemplo (fictícia), com brasão genérico, todas as features e algum conteúdo:

   ```sh
   php bin/nata.php seed
   ```

5. Servir a pasta `public/` e abrir `http://vale-exemplo.localhost`. Com o servidor do PHP:

   ```sh
   php -S 127.0.0.1:8080 -t public bin/dev-server.php
   ```

   e abrir `http://vale-exemplo.localhost:8080` (os browsers resolvem `*.localhost` para a própria máquina).

   Para ver as páginas com sessão iniciada num browser sem interface (capturas de ecrã): pôr no `.env` uma `DEV_PASSWORD` (pelo menos 12 caracteres) antes do `seed`, que a dá às contas de exemplo, e abrir `http://vale-exemplo.localhost:8080/__dev/entrar?email=ana.fregues@exemplo.example&next=/balcao` (ou `balcao@vale-exemplo.example` para um funcionário). Só funciona com `APP_ENV=local`, a partir da própria máquina e com este servidor.

6. Testes (usam só a base `_test`, que é reconstruída em cada execução):

   ```sh
   vendor/bin/phpunit
   ```

   Os testes das páginas arrancam o servidor do PHP (`php -S`, numa porta livre) com `tests/Http/router.php` e fazem pedidos reais com o host de cada freguesia; os ficheiros, sessões e cache desses testes ficam em `var/tests/`. Mais pormenores na secção «Testes» do [CLAUDE.md](CLAUDE.md).

## Criar uma freguesia

```sh
php bin/nata.php tenant_create --slug=vale-exemplo --name="Freguesia de Vale Exemplo" \
  --domain=junta.vale-exemplo.pt --concelho="Vale Exemplo" \
  --primary-color=#1d5c4a --secondary-color=#b4632a --all-features
```

- A freguesia responde no domínio indicado e também em `<slug>.<TENANCY_BASE_DOMAIN>` (por omissão `vale-exemplo.junta-aberta.pt`).
- `--features=news,notices,events` ativa só algumas. As features existentes (chave em inglês e nome em português) estão em `config/features.php`.
- Outras opções: `--distrito`, `--email`, `--phone`.
- Se as cores não tiverem contraste suficiente (AA), o comando avisa e diz que tom é usado em vez delas.

## Contas

- **Chaves:** o `.env` precisa de `SECRETS_HMAC_KEY` e `SECRETS_ENCRYPTION_KEY` (32 bytes em base64, ver `.env.example`). Sem elas, o login recusa funcionar.
- **Conta numa freguesia:** `php bin/nata.php user_create --tenant=vale-exemplo --email=nome@exemplo.pt --name="Nome" --role=staff`. A conta é criada sem palavra-passe e o comando mostra um link de uso único (válido 24 h) para o titular a definir. Papéis: `fregues`, `staff` (funcionário), `executivo`, `junta_admin` (administrador da junta); vários separados por vírgulas. O login está em `/entrar` e a gestão em `/gestao`.
- **Link novo para a palavra-passe:** `php bin/nata.php user_password_link --tenant=vale-exemplo --email=nome@exemplo.pt` mostra um link de uso único (válido 24 h) para uma conta ativa definir a palavra-passe (quem perdeu o link ou a esqueceu). A palavra-passe atual continua a valer até o link ser usado. Fica registado na auditoria.
- **Administrador da plataforma:** `php bin/nata.php platform_admin_create --email=… --name=…` mostra uma palavra-passe inicial uma única vez. O login é só no host `TENANCY_PLATFORM_HOST` (localmente `plataforma.junta-aberta.local`), em `/entrar` (a administração está na raiz desse host), e no primeiro acesso é obrigatório configurar a verificação em dois passos (TOTP). Na administração da plataforma criam-se as freguesias (com os módulos e o convite ao primeiro administrador da junta), mudam-se a identificação, os módulos e o estado de cada uma, convidam-se contas de gestão e consulta-se a auditoria.
- **Contas dos fregueses:** qualquer pessoa cria a sua em `/criar-conta` (nome e email; recebe um link para escolher a palavra-passe). A mesma página serve para recuperar o acesso de qualquer conta. A página nunca diz se um email já tem conta.
- **Serviços:** o catálogo faz-se em `/gestao/servicos`, sem código (os atestados e as declarações são serviços que emitem um documento numerado, assinado e com código de verificação em `/servicos/verificar`): o que é cada serviço, os documentos necessários, a taxa, o prazo, como se pede, a verificação de identidade (com conta de freguês e identificação presencial, ou só com um email confirmado), as testemunhas e as perguntas do formulário online. Os pedidos dos serviços marcados com dados sensíveis só são vistos por quem tem a permissão `services/restricted`.
- **Permissões por módulo:** os pedidos dos serviços com dados sensíveis (os atestados: NIF, agregado familiar, rendimentos) exigem uma permissão própria, além do papel de gestão. O administrador da junta dá-a em `/gestao/utilizadores` ou com `php bin/nata.php user_permission --tenant=vale-exemplo --email=nome@exemplo.pt --module=services --permission=restricted` (`--revoke` retira-a). Fica registada na auditoria.
- **Emails:** `MAIL_TRANSPORT=Log` (por omissão) escreve-os em `var/logs/email.log`, para copiar os links em desenvolvimento; em produção, `MAIL_TRANSPORT=Smtp` com o Postfix do servidor (`SMTP_HOST`, `SMTP_PORT`). Saem de `MAIL_FROM_ADDRESS` com o nome da freguesia, e as respostas vão para o email da freguesia.
- **Cron diário:** `php bin/nata.php audit_purge` apaga as falhas de login com mais de 90 dias e `php bin/nata.php retention_purge` aplica os prazos dos módulos (hoje: apaga as ocorrências, as mensagens de contacto e os pedidos de serviços sem conta por confirmar há mais de 7 dias, com as fotografias e os documentos, e os pedidos fechados dos serviços que têm prazo de conservação).
- **Serviços prontos a usar:** em `/gestao/servicos/modelos` a junta acrescenta ao catálogo, com um botão, o «Pedido de reunião com o executivo» e o «Acesso a documentos administrativos» (Lei n.º 26/2016). Entram escondidos, para a junta os rever antes de os pôr no site, e depois são serviços como os outros.
- **Caixa de pedidos:** `/gestao/pedidos` junta as mensagens de contacto, as ocorrências e os pedidos de serviços, com estado, responsável e prazo. Quem pediu recebe um email quando o estado ou a resposta mudam, com um código do pedido (como `ABCDE-FGHJK`) para o acompanhar sem conta em `/consultar-pedido`, com o mesmo email: o estado, a última resposta da junta e o que aconteceu (nunca as notas internas).
- **Reuniões e sessões:** em `/gestao/reunioes` a junta marca as reuniões do executivo e as sessões da assembleia de freguesia (dia, hora, local, se são públicas, a ordem do dia e a convocatória) e acrescenta depois a ata. O calendário público está em `/reunioes` (próximas e anteriores, por órgão) e a próxima reunião pública aparece na página inicial. A gestão lembra as reuniões que passaram há mais de 45 dias sem ata no site. Quem quiser recebe avisos por email (inscrição em `/reunioes`, confirmada pelo link do email, escolhendo a junta, a assembleia ou as duas): quando uma reunião aberta ao público é marcada, na véspera, se for cancelada e quando a ata é publicada, sempre de dia e uma só vez.
- **Pedidos em passos:** um serviço com testemunhas, com documentos necessários ou com muitas perguntas pede-se em passos, uma página cada, com «Rever e enviar» no fim; o que se escreve fica guardado enquanto se avança e se volta atrás, e funciona sem JavaScript.
- **Atividade da junta:** em `/gestao/atividade` a junta regista o trabalho feito (obras, limpeza e manutenção, apoios, eventos), com o dia, o local, um texto curto e uma fotografia opcional. O site mostra-o em `/atividade`, por mês, com filtros por categoria e por mês, e cada trabalho tem a sua página, com as ligações para o partilhar no Facebook, no WhatsApp e por email. Os três mais recentes aparecem na página inicial.
- **Cemitério:** em `/gestao/cemiterio` registam-se os cemitérios, as sepulturas, as concessões e as inumações; a gestão avisa das concessões temporárias que terminam nos próximos 90 dias. Em cada cemitério a junta escolhe se o site permite procurar onde está sepultada uma pessoa (`/cemiterio`).
- **Tempo e avisos:** a previsão do tempo, os avisos meteorológicos e o perigo de incêndio rural do concelho, do IPMA (`/tempo`), com os avisos laranja e vermelho no topo da página inicial. Precisa só do código INE do concelho da freguesia.
- **Inventário:** os bens da junta (edifícios, viaturas, equipamento, parques infantis…) com o histórico de manutenções e inspeções, os alertas das intervenções em atraso, etiquetas com código QR e a exportação para folha de cálculo (`/gestao/inventario`, só na gestão).
- **Cortes de luz e água:** os cortes programados de eletricidade, água, gás ou estradas (`/cortes`), no topo da página inicial quando estão perto, com avisos por email para quem se inscrever.
- **Farmácia de serviço:** a farmácia de serviço hoje (na página inicial) e a escala dos próximos dias (`/farmacias`), escrita pela junta a partir da escala publicada, com a indicação de confirmar por telefone.
- **Galeria:** álbuns de fotografias das festas, das obras e das atividades da freguesia (`/galeria`), com o álbum mais recente na página inicial. Em `/gestao/galeria` a junta cria o álbum, acrescenta as fotografias (até 20), escreve o que cada uma mostra, ordena-as, escolhe a capa e publica. No site, as fotografias abrem em grande e passam-se com as setas.
- **Dar e receber:** os fregueses oferecem aos vizinhos objetos que ainda servem (`/dar-e-receber`). Ver é público; para oferecer ou pedir um objeto é preciso conta, e a mensagem chega a quem oferece por email. Em `/gestao/dar-e-receber` a junta retira os anúncios que não cumprem as regras.
- **Hortas comunitárias:** em `/gestao/hortas` a junta descreve cada horta, com as regras e o calendário de rega, e acrescenta os talhões. Os fregueses candidatam-se em `/hortas`, sem conta, e entram na lista de espera; o link do email mostra o lugar na lista. A junta atribui os talhões livres pela ordem da lista (a pessoa recebe um email), liberta-os quando alguém sai e envia avisos a quem tem talhão.
- **Feiras e mercados:** em `/gestao/feiras` a junta descreve cada feira, marca as datas (aparecem em «Próximos dias na freguesia»), acrescenta as bancas e abre as candidaturas. Os feirantes candidatam-se na página da feira (`/feiras`), sem conta; a candidatura confirmada chega aos pedidos e, ao atribuir-lhe uma banca, fica aceite e o feirante recebe um email. A junta pode enviar um aviso aos feirantes com banca (mudança de local, cancelamento).
- **Dias úteis:** os prazos contam os feriados do concelho. Com `CALENDAS_API_KEY` no `.env` e o código INE do concelho na freguesia (`tenant_create --concelho-code=0308`), vêm do [Calendas](https://calendas.pt); sem eles, ou se o Calendas não responder, contam os feriados nacionais e o feriado municipal definido em `/gestao/freguesia`.
- **Atrás da Cloudflare:** pôr `HTTP_TRUST_CF_CONNECTING_IP=true` no `.env`. Sem isto, todos os visitantes contam como os IPs da Cloudflare e o limite de tentativas por IP bloqueia-os em conjunto. O `CF-Connecting-IP` só é usado nas ligações que vêm dos intervalos da Cloudflare (`Http.cloudflareRanges`, em `config/bootstrap.inc.php`); os cabeçalhos `Client-IP` e `X-Forwarded-For` são sempre ignorados.

A freguesia fictícia de demonstração cria-se com `php bin/nata.php seed`: conteúdos, ocorrências, o catálogo de serviços (atestados, declarações para transporte e de prova de vida, serviços ao balcão), pedidos na caixa e três contas (presidente, funcionária do balcão e uma freguesa), cujos links para definir a palavra-passe o comando mostra. A assinatura digitalizada dos documentos carrega-se depois em `/gestao/servicos/assinatura`. As datas do conteúdo (avisos, agenda, notícias) são relativas ao dia em que o seed corre; para manter a demonstração atual, reponha-a periodicamente (por exemplo, todas as noites):

```
php bin/nata.php seed --domain=demo.junta-aberta.pt --replace
```

A Vale Exemplo está marcada como demonstração (`"demo": true` no seed, coluna `tenants.demo`): todas as páginas mostram a faixa «Site de demonstração», o site fica fora dos motores de pesquisa (`noindex` e `robots.txt`) e só as contas de gestão recebem emails. O `--replace` apaga o conteúdo e os ficheiros da freguesia e cria-os de novo, mantendo as palavras-passe já definidas; uma freguesia que não seja de demonstração é recusada. As imagens estão em `seeds/assets/`, com a origem e a licença em `seeds/assets/ORIGEM.md`.

Para uma freguesia de demonstração com conteúdo, crie `seeds/private/<nome>/seed.json` com o formato de `seeds/vale-exemplo/seed.json` e corra `php bin/nata.php seed seeds/private/<nome>/seed.json`. A pasta `seeds/private/` não vai para o repositório: nomes, brasões e dados de freguesias reais nunca entram no git.

## Os dados são da junta: exportar e continuar noutro lado

O administrador da junta exporta, quando quiser e sem pedir a ninguém, todos os dados da freguesia: na gestão, em **Configuração › Exportar dados**, carrega em «Preparar a exportação». Em poucos minutos recebe um email e descarrega um único ficheiro ZIP, que fica disponível durante 7 dias. O pedido e cada descarregamento ficam registados.

O ZIP tem, em formatos abertos:

- `LEIA-ME.md`: o que está no ficheiro e como se lê, em português;
- `dados/<tabela>.jsonl`: todos os registos da freguesia (conteúdos, atas, editais, documentos, pedidos, ocorrências, contactos, contas, configuração…), um por linha, em JSON;
- `ficheiros/`: os ficheiros originais (documentos, anexos, fotografias, brasão);
- `manifesto.json`: a versão, as colunas de cada tabela e a soma SHA-256 de cada ficheiro;
- `freguesia.json`: a identificação e a configuração da freguesia.

Só ficam de fora as palavras-passe e outros segredos (o LEIA-ME diz quais e porquê). A exportação importa-se noutra instalação da Junta Aberta da mesma versão com `php bin/nata.php tenant_import --file=<ficheiro.zip>`, e a freguesia fica como estava (ver [INSTALACAO.md](INSTALACAO.md)). Como o código é aberto (EUPL-1.2), qualquer entidade pode alojar a plataforma e continuar o serviço.

## Site do produto

O site junta-aberta.pt (a página que apresenta a plataforma às juntas e recebe pedidos de conversa) vive num repositório à parte, que não faz parte deste software livre. A plataforma serve-o no seu próprio host, sem freguesia, quando `SITE_HOST` está definido; sem ele, nada muda. Em desenvolvimento, `SITE_PLUGIN_PATH` aponta para a pasta desse repositório; numa instalação com o site, instala-se com `COMPOSER=composer.producao.json composer install`. Os detalhes estão no README do site.

## Estrutura

- `src/Core/`: núcleo partilhado. Tenancy (freguesia do pedido e scoping), Features, Auth, Audit, Files, Cache e Theme.
- `plugins/<Módulo>/`: um módulo por pasta, com modelos, controladores, vistas, rotas e migrações próprios. Cada módulo é um plugin local, pronto a ser extraído para um pacote.
- `config/schema/updates/`: migrações do núcleo. As de cada módulo estão em `plugins/<Módulo>/config/schema/`.
- `tokens/agora.css`: tokens do Ágora Design System. `resources/css/app.css`: CSS principal.

As regras de arquitetura estão em [CLAUDE.md](CLAUDE.md).

## Língua do código

O código, o schema e os comentários estão em inglês; a interface, os URLs e esta documentação estão em português de Portugal. Os termos institucionais e jurídicos portugueses sem equivalente fiel (freguês, edital, atestado, concelho, …) ficam em português no código e estão explicados no [GLOSSARY.md](GLOSSARY.md). No código, uma freguesia é um *tenant*.
