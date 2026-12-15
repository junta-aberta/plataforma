# Instalação em produção (junta-aberta.pt)

Como pôr a plataforma no ar num servidor Ubuntu com Apache, PHP-FPM 8.4 e MariaDB, e como se atualiza depois. Segue as convenções dos outros projetos do autor no mesmo servidor (acertev.pt, marcarte.pt): um utilizador do deploy, dono do código, e um utilizador do PHP com um pool próprio; código em `/var/www/<domínio>`; deploy pelo GitHub Actions com rsync. Os ficheiros de configuração do servidor estão em [deploy/](deploy/).

## Endereços

| Endereço | O que serve |
|---|---|
| `junta-aberta.pt` (e `www.`) | Site do produto (plugin `Site`, repositório privado `junta-aberta/site`) |
| `plataforma.junta-aberta.pt` | Administração da plataforma (2FA obrigatório) |
| `demo.junta-aberta.pt` | Demonstração (freguesia fictícia Vale Exemplo, reposta todas as noites) |
| `<freguesia>.junta-aberta.pt` | O site de cada freguesia (o domínio é o da coluna `tenants.domain`) |

Todos os endereços chegam ao mesmo virtual host e à mesma instalação: a aplicação decide pelo host o que serve (`ResolveTenant`, `CheckArea`). Uma freguesia com domínio próprio (por exemplo `www.freguesia-exemplo.pt`) tem um virtual host e um certificado seus, feitos pelo `deploy/freguesia-domains.sh` (ver «Domínio próprio de uma freguesia»); o endereço `<freguesia>.junta-aberta.pt` continua a funcionar.

## O que fica no servidor

| O quê | Onde |
|---|---|
| Código (dono `juntaaberta`, 750/640) | `/var/www/junta-aberta.pt` |
| Escritas do PHP (dono `juntaaberta-php`, setgid, ACLs) | `var/`, `storage/tenants/`, `public/tenants/` |
| Configuração (nunca no git nem no deploy) | `/var/www/junta-aberta.pt/.env` (640) |
| Pool do PHP-FPM | `/etc/php/8.4/fpm/pool.d/junta-aberta.pt.conf` ([deploy/php-fpm](deploy/php-fpm/junta-aberta.pt.conf)) |
| Virtual host (porta 80; a 443 é do certbot) | `/etc/apache2/sites-available/junta-aberta.pt.conf` ([deploy/apache](deploy/apache/junta-aberta.pt.conf)) |
| Virtual hosts dos domínios próprios das freguesias | `/etc/apache2/sites-available/junta-aberta-<domínio>.conf` (do [modelo](deploy/apache/freguesia-domain.conf.template), escritos pelo `deploy/freguesia-domains.sh`) |
| Tarefas diárias e cópias de segurança | `/etc/cron.d/juntaaberta` ([deploy/cron.d](deploy/cron.d/juntaaberta)) |
| Rotação dos logs | `/etc/logrotate.d/juntaaberta` ([deploy/logrotate](deploy/logrotate/juntaaberta)) |
| Base de dados | `junta_aberta_db`, utilizador `junta_aberta_user@localhost` |
| DKIM | `/etc/opendkim/keys/junta-aberta.pt/` (seletor `mail`) |

## 1. Primeira instalação do servidor (feita a 2026-12-04)

Como root, uma vez:

1. Utilizadores: `adduser --disabled-password --gecos "" juntaaberta` e `useradd --system --gid juntaaberta --home-dir /var/www/junta-aberta.pt --no-create-home --shell /usr/sbin/nologin juntaaberta-php`. A chave pública do deploy (`juntaaberta_deploy.pub`) vai para `/home/juntaaberta/.ssh/authorized_keys`.
2. `install -d /var/www/junta-aberta.pt` e `sh deploy/fix-permissions.sh` (donos, modos e ACLs: o Apache só atravessa a raiz e lê `public/`).
3. Base de dados `junta_aberta_db` (utf8mb4_unicode_ci) e utilizador `junta_aberta_user@localhost` com todos os privilégios nela, com uma palavra-passe aleatória.
4. O `.env` (secção 2).
5. Os ficheiros de `deploy/` nos sítios da tabela acima, `php-fpm8.4 -t`, `systemctl reload php8.4-fpm`, `a2ensite junta-aberta.pt.conf`, `apache2ctl configtest`, `systemctl reload apache2`.
6. DKIM: `opendkim-genkey -b 2048 -d junta-aberta.pt -s mail -D /etc/opendkim/keys/junta-aberta.pt`, a linha do domínio no `keytable` e no `signingtable` (como os outros domínios) e `systemctl restart opendkim`.

## 2. O `.env` de produção

Em `/var/www/junta-aberta.pt/.env`, `juntaaberta:juntaaberta`, 640 (o pool lê pelo grupo). Os segredos foram gerados no servidor e não estão em mais lado nenhum: guardar uma cópia das chaves `SECURITY_*` e `SECRETS_*` num gestor de palavras-passe (perder a `SECRETS_ENCRYPTION_KEY` obriga a reconfigurar o 2FA de todos os administradores).

```ini
APP_ENV=production
TENANCY_BASE_DOMAIN=junta-aberta.pt
TENANCY_PLATFORM_HOST=plataforma.junta-aberta.pt
DB_HOST=localhost
DB_NAME=junta_aberta_db
DB_USER=junta_aberta_user
DB_PASSWORD=…
# O IP real do visitante já vem do mod_remoteip do Apache (cloudflare-remoteip.conf, para todos os sites).
HTTP_TRUST_CF_CONNECTING_IP=false
SECURITY_SALT=…            # openssl rand -hex 32
SECURITY_CIPHER_SEED=…     # 29 algarismos
SECRETS_HMAC_KEY=…         # openssl rand -base64 32
SECRETS_ENCRYPTION_KEY=…   # openssl rand -base64 32
# O Postfix do servidor, sem autenticação (como os outros projetos).
MAIL_TRANSPORT=Smtp
MAIL_FROM_ADDRESS=nao-responder@junta-aberta.pt
SMTP_HOST=localhost
SMTP_PORT=25
CALENDAS_API_KEY=
SITE_HOST=junta-aberta.pt
SITE_DEMO_URL=https://demo.junta-aberta.pt
# SITE_AUTHOR_*, SITE_NOTIFY_EMAIL, SITE_GITHUB_URL, SITE_PRICING, SITE_MAINTAINER_*: ver .env.example.
```

Depois de mudar o `.env`, nada a reiniciar: é lido em cada pedido.

## 3. Cloudflare, DNS e certificado

1. `junta-aberta.pt` na Cloudflare, com os servidores de nomes da Cloudflare no registo do domínio.
2. Registos, com o proxy ligado (nuvem laranja):
   - `A junta-aberta.pt → <IP do servidor>`
   - `A *.junta-aberta.pt → <IP do servidor>` (cobre `www`, `plataforma`, `demo` e as freguesias)
3. Certificado Let's Encrypt para o domínio e o wildcard, pelo desafio DNS da Cloudflare (o token em `/etc/letsencrypt/cloudflare.ini` tem de ter acesso à zona `junta-aberta.pt`: Zone > DNS > Edit):

   ```sh
   certbot run -a dns-cloudflare --dns-cloudflare-credentials /etc/letsencrypt/cloudflare.ini -i apache -d junta-aberta.pt -d '*.junta-aberta.pt'
   ```

   O certbot escreve o `junta-aberta.pt-le-ssl.conf` (porta 443) e o redirecionamento da porta 80, e renova-o sozinho.
4. SSL/TLS da zona em **Full (strict)**.
5. O SSH do deploy vai pelo IP direto (o proxy da Cloudflare não deixa passar SSH).

## 4. Email

- **Envio:** o Postfix do servidor em `localhost:25`, assinado pelo OpenDKIM. No DNS (sem proxy):
  - DKIM: `TXT mail._domainkey.junta-aberta.pt`, com o valor de `/etc/opendkim/keys/junta-aberta.pt/mail.txt`;
  - SPF: `TXT junta-aberta.pt "v=spf1 ip4:<IP do servidor> -all"`;
  - DMARC: `TXT _dmarc.junta-aberta.pt "v=DMARC1; p=none; rua=mailto:<endereço>"` (passar a `quarantine` depois de ver os relatórios).
- **Receção** (por exemplo `geral@junta-aberta.pt`): Cloudflare Email Routing, como os outros domínios; o Postfix do servidor só envia.
- Os emails das freguesias saem de `MAIL_FROM_ADDRESS` com o nome da freguesia, e as respostas vão para o email da freguesia (`Reply-To`).

## 5. GitHub Actions

No repositório `junta-aberta/plataforma`, em Settings > Secrets and variables > Actions:

| Secret | Valor |
|---|---|
| `SERVER_IP` | o IP do servidor |
| `SERVER_USER` | `juntaaberta` |
| `SSH_PRIVATE_KEY` | a chave privada `juntaaberta_deploy` |
| `COMPOSER_GITHUB_TOKEN` | fine-grained PAT só com `nataphp/core`, Contents: Read-only |
| `SITE_REPO_TOKEN` | fine-grained PAT só com `junta-aberta/site`, Contents: Read-only |

Podem ser secrets da organização `junta-aberta`, com acesso só a `plataforma` («Selected repositories»).

No repositório `junta-aberta/site`, o secret `PLATAFORMA_DEPLOY_TOKEN` (fine-grained PAT só com `junta-aberta/plataforma`, Actions: Read and write): um push para o `main` do site só pede este deploy (`site/.github/workflows/deploy.yml`), que vai buscar o site atualizado.

## 6. Primeiro deploy

1. Em Actions > «Deploy junta-aberta.pt» > Run workflow: instala as dependências no runner (com o site), envia o código por rsync, corre o `schema_migrate` e cria a demonstração.
2. No servidor, o primeiro administrador da plataforma:

   ```sh
   sudo -u juntaaberta-php -- sh -c 'cd /var/www/junta-aberta.pt && php bin/nata.php platform_admin_create --email=<email> --name="<nome>"'
   ```

   Entrar em `https://plataforma.junta-aberta.pt/entrar` e configurar o 2FA.
3. A demonstração: o seed escreve em `var/logs/seed.log`, no servidor, os links para definir as palavras-passe das contas de exemplo (nunca no log do workflow, que é público). Definir pelo menos a da conta de gestão que se usa nas apresentações; o `--replace` de todas as noites mantém-na.
4. Verificar: `https://junta-aberta.pt`, `https://demo.junta-aberta.pt` (com a faixa «Site de demonstração»), um formulário que envie email, e `var/logs/` sem erros.
5. Se tudo estiver bem, ativar o deploy em cada push para `main` (comentário no topo do `.github/workflows/deploy.yml`).

## Deploy (depois da instalação)

Cada push para `main` (deste repositório ou do site) e cada Run workflow correm o `.github/workflows/deploy.yml`:

1. `composer install` no runner com o `composer.producao.json` (o site entra como pacote); se falhar, nada é enviado.
2. rsync para `/var/www/junta-aberta.pt`, sem tocar em `.env`, `var/`, `storage/tenants/` e `public/tenants/`.
3. `schema_migrate`, limpeza das caches (templates compilados, traduções, lista de plugins) e reposição da demonstração.

As migrações correm depois de o código novo chegar: cada uma tem de funcionar também com o código anterior.

## Domínio próprio de uma freguesia

Um endereço `<slug>.junta-aberta.pt` funciona logo que a freguesia é criada (DNS, virtual host e certificado em wildcard). Um domínio próprio (o `tenants.domain` de uma freguesia, escrito na plataforma em `/freguesias/:id/editar`) precisa de três coisas:

1. **DNS, do lado da junta** (quem gere o domínio dela): `A <domínio> → <IP do servidor>` (e `AAAA` só para o IPv6 do servidor; nenhum registo para outro sítio). Com `www.freguesia-exemplo.pt`, convém também `A freguesia-exemplo.pt → <IP do servidor>` (e, com `freguesia-exemplo.pt`, o `www`), para a outra forma redirecionar para a principal.
2. **O domínio na freguesia**, na plataforma.
3. **No servidor, como root:**

   ```sh
   cd /var/www/junta-aberta.pt
   sudo sh deploy/freguesia-domains.sh --dry-run                  # só diz o que faria
   sudo sh deploy/freguesia-domains.sh                            # todas as freguesias ativas
   sudo sh deploy/freguesia-domains.sh www.freguesia-exemplo.pt   # só esta
   ```

   O script lê os domínios próprios das freguesias ativas (`php bin/nata.php tenant_domains`, como `juntaaberta-php`) e, para cada um cujo DNS já aponta para este servidor: escreve o virtual host `junta-aberta-<domínio>.conf` (a outra forma, com ou sem `www`, entra como `ServerAlias` e redireciona para a principal, se o DNS dela também apontar para cá), ativa-o, verifica a configuração do Apache, recarrega-o e pede o certificado ao certbot (`--apache --redirect`: a porta 443, o redirecionamento para https e a renovação são do certbot). Um domínio cujo DNS ainda não aponta para cá fica para a vez seguinte; um já configurado não é mexido. Pode correr quantas vezes for preciso.

- O script nunca apaga nada: um domínio que uma freguesia deixou de usar mantém o virtual host até alguém o desligar à mão (`a2dissite junta-aberta-<domínio>.conf` e `systemctl reload apache2`; o certificado com `certbot delete --cert-name <domínio>`).
- **Domínio da junta atrás da Cloudflare** (proxy ligado): o DNS mostra os IPs da Cloudflare, por isso corre-se com `--skip-dns` para esse domínio, e o SSL/TLS da zona da junta fica em Full (strict).
- O endereço `<slug>.junta-aberta.pt` continua a responder com o mesmo site; não redireciona para o domínio próprio.
- Para configurar sozinho os domínios novos, uma linha no crontab do root (não está ativa): `30 * * * * root cd /var/www/junta-aberta.pt && sh deploy/freguesia-domains.sh >> /var/log/junta-aberta-dominios.log 2>&1`.

## Publicar as notícias no Facebook (opcional)

Com uma aplicação da Meta na instalação, o administrador de cada junta liga a página da freguesia em `/gestao/facebook` e as notícias marcadas «Publicar também no Facebook» são publicadas lá pelo servidor. Sem `FACEBOOK_APP_ID`, a página e a opção não aparecem.

1. Em developers.facebook.com, criar uma aplicação do tipo «Empresa» e acrescentar o produto «Facebook Login para Empresas».
2. Em «Valid OAuth Redirect URIs», pôr o endereço de cada freguesia: `https://<domínio da freguesia>/gestao/facebook/retorno` (a página `/gestao/facebook` mostra-o). Uma freguesia nova precisa do seu.
3. No `.env`, `FACEBOOK_APP_ID` e `FACEBOOK_APP_SECRET` (o segredo fica só no `.env` e no gestor de palavras-passe).
4. Enquanto a aplicação está em modo de desenvolvimento, só quem tem um papel na aplicação (administrador, programador, testador) consegue ligar uma página: chega para a demonstração. Para as juntas, a aplicação tem de passar a revisão da Meta com as permissões `pages_show_list`, `pages_manage_posts` e `pages_read_engagement` (a verificação da empresa, a política de privacidade e um vídeo do fluxo de ligar a página e publicar uma notícia).

A plataforma guarda só o acesso à página (cifrado com o `SECRETS_ENCRYPTION_KEY`), nunca o da pessoa que a ligou, e envia só o resumo (ou o título) e o endereço de cada notícia pública: nenhum dado dos fregueses. Se o acesso deixar de funcionar (a palavra-passe do Facebook mudou, a pessoa deixou de administrar a página), a gestão avisa e a junta liga a página de novo.

As notícias agendadas são publicadas pelo comando `scheduled_run`, a cada 5 minutos, no `/etc/cron.d/juntaaberta`.

## Mapa de uma freguesia (opcional)

Com o mapa, o formulário das ocorrências tem um mapa para marcar o local (e a gestão mostra o ponto). Sem ele, o formulário fica como antes. O mapa importa-se uma vez por freguesia, com o id da relação da freguesia no OpenStreetMap (procurar a freguesia em openstreetmap.org: o endereço é `/relation/<id>`):

```sh
sudo -u juntaaberta-php -- sh -c 'cd /var/www/junta-aberta.pt && php bin/nata.php freguesia_map --tenant=<slug> --relation=<id>'
```

O comando lê o limite da API do OpenStreetMap e só a parte necessária da build diária do Protomaps (pedidos Range, alguns MB), e grava os mosaicos em `public/tenants/<id>/map/` (menos de 1 MB numa freguesia rural). Para atualizar o mapa, correr de novo sem `--relation`. Os visitantes nunca fazem pedidos ao OpenStreetMap nem ao Protomaps.

O Apache serve os `.pmtiles` com pedidos Range (é o comportamento normal de um ficheiro estático); o `public/.htaccess` dá-lhes o tipo, nunca os comprime (a compressão estragaria os Range) e serve os `.mjs` como JavaScript. Se a Cloudflare estiver à frente, não pode haver regras que transformem os `.pmtiles`.

## Logótipo do Espaço Cidadão (opcional)

O logótipo da Rede de Espaços Cidadão é uma marca da ARTE, I.P. (antiga AMA), por isso não vem no código. É igual para todas as freguesias e define-se uma vez para a instalação, depois de a ARTE autorizar o uso:

```sh
sudo -u juntaaberta-php -- sh -c 'cd /var/www/junta-aberta.pt && php bin/nata.php installation_file --key=citizen_space.logo --file=<caminho do PNG>'
```

Aceita PNG, JPEG ou WebP até 2 MB (nunca SVG); o ficheiro fica em `public/tenants/installation/`. Para o trocar, corre-se o mesmo comando com outro ficheiro; para o tirar, `--key=citizen_space.logo --remove`. Sem opções, o comando lista os ficheiros da instalação e diz se cada um está definido. Sem logótipo, a página `/espaco-cidadao` mostra-se sem ele.

## Ficheiros num armazenamento de objetos (opcional)

Por omissão, os ficheiros das freguesias ficam no disco do servidor (`storage/tenants/` e `public/tenants/`). Podem ir para um armazenamento de objetos compatível com S3 (Cloudflare R2, Hetzner, DigitalOcean Spaces, Amazon S3): cada ficheiro guarda o store (`public` ou `private`) e a chave, e tudo passa pelos stores do NataPHP.

1. `composer require aws/aws-sdk-php` (os adaptadores do NataPHP precisam dele).
2. Dois buckets: um público, com um domínio público (`FILES_PUBLIC_HOST`, por exemplo `https://ficheiros.junta-aberta.pt`), e um privado, sem acesso público.
3. No `.env`, `FILES_STORE_ADAPTER` e as outras variáveis `FILES_*` do `.env.example`.
4. Copiar os ficheiros que já existem com as mesmas chaves: o conteúdo de `public/` que está em `tenants/` para o bucket público (chaves `tenants/<id>/…`) e o de `storage/tenants/` para o privado (chaves `<id>/…`).

Os ficheiros privados continuam a passar por `/ficheiros/<uuid>`, que verifica a permissão e redireciona para um endereço assinado válido por 5 minutos (`Files.signedUrlExpires`). Continuam no disco: os envios temporários dos formulários (`storage/tenants/<id>/uploads/tmp/`) as imagens do texto das notícias e os mosaicos do mapa (`public/tenants/<id>/map/`). A reposição noturna da demonstração só limpa os ficheiros antigos no disco.

## Exportação dos dados de uma freguesia e importação noutra instalação

O administrador da junta exporta todos os dados da freguesia em «Exportar dados» (`/gestao/exportar`). O ZIP é preparado pelo `scheduled_run` (o cron a cada 5 minutos que já existe), fica em `var/exports/<id da freguesia>/` durante 7 dias e é apagado pelo `retention_purge`. O `LEIA-ME.md` dentro do ZIP explica a estrutura. Variáveis opcionais no `.env`:

- `EXPORTS_DIR`: outra pasta para os ZIP (com espaço para o tamanho de todos os ficheiros de uma freguesia; nunca dentro de `storage/tenants/` nem de `public/`);
- `EXPORTS_WORK_DIR`: a pasta de trabalho enquanto o ZIP é feito (por omissão a pasta temporária do sistema; com um armazenamento de objetos, os ficheiros passam por lá um de cada vez).

Para continuar uma freguesia noutra instalação da Junta Aberta (a mesma versão, ou seja, as mesmas migrações):

```sh
php bin/nata.php tenant_import --file=/caminho/junta-aberta-<freguesia>-<data>.zip [--domain=junta.exemplo.pt]
```

O comando verifica tudo antes de escrever (versão, integridade de cada ficheiro, freguesia e ids ainda livres nesta instalação) e põe a freguesia como estava, com os mesmos endereços. As palavras-passe nunca saem da instalação de origem: cada pessoa define uma nova em «Criar conta ou recuperar o acesso», na página de entrada (ou com `user_password_link`), e a página do Facebook volta a ligar-se em `/gestao/facebook`. Depois, apontar o domínio da freguesia para a nova instalação.

## Cópias de segurança

O `/etc/cron.d/juntaaberta` guarda todos os dias, em `var/backups/` (14 dias), a base de dados (`mysqldump`) e os ficheiros das freguesias (`storage/tenants/` e `public/tenants/`). Ficam no mesmo servidor: copiá-las também para fora dele. O `.env` não entra nestas cópias (as chaves do gestor de palavras-passe substituem-no).

Se as permissões ficarem trocadas (por exemplo depois de mexer à mão no servidor), `sh deploy/fix-permissions.sh` como root repõe-nas.
