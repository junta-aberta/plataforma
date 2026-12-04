# Instalação em produção (junta-aberta.pt)

Como pôr a plataforma no ar num servidor Linux com Apache, PHP-FPM e MariaDB/MySQL, e como se atualiza depois. Escrito para a instalação de junta-aberta.pt, no mesmo servidor e com as mesmas convenções dos outros projetos do autor (um utilizador do sistema e um pool do PHP-FPM por projeto, código em `/var/www/<domínio>`, deploy pelo GitHub Actions com rsync).

## Endereços

| Endereço | O que serve |
|---|---|
| `junta-aberta.pt` (e `www.`) | Site do produto (plugin `Site`, repositório privado `junta-aberta/site`) |
| `plataforma.junta-aberta.pt` | Administração da plataforma (2FA obrigatório) |
| `demo.junta-aberta.pt` | Demonstração (freguesia fictícia Vale Exemplo, reposta todas as noites) |
| `<freguesia>.junta-aberta.pt` | O site de cada freguesia (o domínio é o da coluna `tenants.domain`) |

Todos os endereços apontam para a mesma instalação: a aplicação decide pelo host o que serve (`ResolveTenant`, `CheckArea`). Uma freguesia com domínio próprio (por exemplo `www.freguesia-exemplo.pt`) é só mais um `ServerAlias` e um registo DNS; o domínio é o da freguesia na plataforma.

## 1. Utilizador, pastas e PHP

No servidor, como root (ajustar ao que já existe para os outros projetos):

```sh
adduser --disabled-password --gecos "" juntaaberta
mkdir -p /var/www/junta-aberta.pt
chown juntaaberta:juntaaberta /var/www/junta-aberta.pt
chmod 750 /var/www/junta-aberta.pt
# O Apache só precisa de ler public/ (como nos outros projetos, por ACL).
```

PHP 8.4 com as extensões `bcmath`, `curl`, `gd`, `intl`, `mbstring`, `mysql`, `opcache`, `sodium`, `xml` e `zip`, e um pool do PHP-FPM próprio (`user = juntaaberta`, `group = juntaaberta`, socket em `/run/php/php8.4-fpm-juntaaberta.sock`).

Chave do deploy: gerar um par `juntaaberta_deploy` (sem palavra-passe), pôr a pública em `/home/juntaaberta/.ssh/authorized_keys` e a privada no secret `SSH_PRIVATE_KEY` do GitHub (passo 7).

## 2. Base de dados

```sql
CREATE DATABASE junta_aberta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'junta_aberta'@'localhost' IDENTIFIED BY '<palavra-passe gerada>';
GRANT ALL PRIVILEGES ON junta_aberta.* TO 'junta_aberta'@'localhost';
```

As tabelas são criadas pelo `schema_migrate` no primeiro deploy.

## 3. O `.env` de produção

Em `/var/www/junta-aberta.pt/.env`, dono `juntaaberta`, `chmod 600`. Nunca vai para o git nem é copiado pelo deploy. Partindo do `.env.example`:

```ini
APP_ENV=production
TENANCY_BASE_DOMAIN=junta-aberta.pt
TENANCY_PLATFORM_HOST=plataforma.junta-aberta.pt

DB_HOST=localhost
DB_PORT=3306
DB_NAME=junta_aberta
DB_USER=junta_aberta
DB_PASSWORD=<a do passo 2>

# Atrás da Cloudflare.
HTTP_TRUST_CF_CONNECTING_IP=true

# Gerar valores novos (nunca os de outro ambiente):
#   SECURITY_SALT: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
#   SECURITY_CIPHER_SEED: 29 algarismos
#   SECRETS_*: php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
SECURITY_SALT=
SECURITY_CIPHER_SEED=
SECRETS_HMAC_KEY=
SECRETS_ENCRYPTION_KEY=

# O Postfix do servidor, sem autenticação (como os outros projetos).
MAIL_TRANSPORT=Smtp
MAIL_FROM_ADDRESS=nao-responder@junta-aberta.pt
SMTP_HOST=localhost
SMTP_PORT=25

CALENDAS_API_KEY=

SITE_HOST=junta-aberta.pt
SITE_DEMO_URL=https://demo.junta-aberta.pt
# Os SITE_AUTHOR_*, SITE_NOTIFY_EMAIL, SITE_GITHUB_URL e SITE_PRICING: ver .env.example.

SITE_MAINTAINER_NAME=
SITE_MAINTAINER_URL=
```

Guardar uma cópia das quatro chaves (`SECURITY_*`, `SECRETS_*`) num gestor de palavras-passe: perder a `SECRETS_ENCRYPTION_KEY` obriga a reconfigurar o 2FA de todos os administradores.

## 4. Apache

Um só virtual host para todos os endereços, com o `DocumentRoot` em `public/` (o `public/.htaccess` faz o resto):

```apache
<VirtualHost *:443>
    ServerName junta-aberta.pt
    ServerAlias www.junta-aberta.pt *.junta-aberta.pt
    DocumentRoot /var/www/junta-aberta.pt/public

    <Directory /var/www/junta-aberta.pt/public>
        AllowOverride All
        Require all granted
    </Directory>

    <FilesMatch "\.php$">
        SetHandler "proxy:unix:/run/php/php8.4-fpm-juntaaberta.sock|fcgi://localhost"
    </FilesMatch>

    SSLEngine on
    SSLCertificateFile /etc/ssl/cloudflare/junta-aberta.pt.pem
    SSLCertificateKeyFile /etc/ssl/cloudflare/junta-aberta.pt.key

    ErrorLog ${APACHE_LOG_DIR}/junta-aberta.pt-error.log
    CustomLog ${APACHE_LOG_DIR}/junta-aberta.pt-access.log combined
</VirtualHost>
```

Os módulos `rewrite`, `headers`, `ssl`, `proxy_fcgi` e `deflate` têm de estar ativos. Os domínios próprios das freguesias entram como `ServerAlias` (com certificado para eles).

## 5. Cloudflare e DNS

1. Acrescentar `junta-aberta.pt` à Cloudflare e mudar os servidores de nomes no registo do domínio.
2. Registos, todos com o proxy ligado (nuvem laranja):
   - `A junta-aberta.pt → <IP do servidor>`
   - `A *.junta-aberta.pt → <IP do servidor>` (cobre `www`, `plataforma`, `demo` e as freguesias)
3. SSL/TLS em **Full (strict)**, com um **Origin Certificate** da Cloudflare para `junta-aberta.pt` e `*.junta-aberta.pt` (são os ficheiros do passo 4). O certificado universal da Cloudflare cobre o domínio e um nível de subdomínios, que é o que a plataforma usa.
4. O SSH do deploy vai pelo IP direto (o proxy da Cloudflare não deixa passar SSH).

## 6. Email

- **Envio:** o Postfix do servidor, em `localhost:25`, como os outros projetos. Para os emails não irem para o spam:
  - DKIM: gerar a chave de `junta-aberta.pt` no OpenDKIM (seletor `mail`, como os outros domínios) e publicar o registo `mail._domainkey.junta-aberta.pt`.
  - SPF: `TXT junta-aberta.pt "v=spf1 ip4:<IP do servidor> -all"`.
  - DMARC: `TXT _dmarc.junta-aberta.pt "v=DMARC1; p=none; rua=mailto:<endereço>"` (passar a `quarantine` depois de ver os relatórios).
- **Receção** (por exemplo `geral@junta-aberta.pt`): Cloudflare Email Routing, como os outros domínios; o Postfix do servidor só envia.
- Os emails das freguesias saem de `MAIL_FROM_ADDRESS` com o nome da freguesia, e as respostas vão para o email da freguesia (`Reply-To`).

## 7. GitHub Actions

No repositório `junta-aberta/plataforma`, em Settings > Secrets and variables > Actions:

| Secret | Valor |
|---|---|
| `SERVER_IP` | `<IP do servidor>` |
| `SERVER_USER` | `juntaaberta` |
| `SSH_PRIVATE_KEY` | a chave privada `juntaaberta_deploy` (passo 1) |
| `COMPOSER_GITHUB_TOKEN` | fine-grained PAT só com `nataphp/core`, Contents: Read-only |
| `SITE_REPO_TOKEN` | fine-grained PAT só com `junta-aberta/site`, Contents: Read-only |

## 8. Primeiro deploy

1. Em Actions > «Deploy junta-aberta.pt» > Run workflow. O workflow instala as dependências no runner (com o site), envia o código por rsync, corre o `schema_migrate` e cria a demonstração.
2. No servidor, como `juntaaberta`, o primeiro administrador da plataforma:

   ```sh
   cd /var/www/junta-aberta.pt
   php bin/nata.php platform_admin_create --email=<email> --name="<nome>"
   ```

   Entrar em `https://plataforma.junta-aberta.pt/plataforma/entrar` e configurar o 2FA.
3. A demonstração: o seed escreve em `var/logs/seed.log`, no servidor, os links para definir as palavras-passe das contas de exemplo (nunca no log do workflow, que é público). Definir pelo menos a da conta de gestão que se usa nas apresentações; o `--replace` de todas as noites mantém-na.
4. Verificar: `https://junta-aberta.pt`, `https://demo.junta-aberta.pt` (com a faixa «Site de demonstração»), um formulário que envie email, e `var/logs/` sem erros.
5. Se tudo estiver bem, ativar o deploy em cada push para `main` (comentário no topo do `.github/workflows/deploy.yml`).

## 9. Tarefas diárias (cron)

`crontab -e` como `juntaaberta`:

```cron
# Prazos de conservação dos módulos (pedidos por confirmar, anúncios antigos, ...)
15 3 * * * cd /var/www/junta-aberta.pt && php bin/nata.php retention_purge >> var/logs/cron.log 2>&1
# Prazos de conservação do audit_log (falhas de login ao fim de 90 dias)
20 3 * * * cd /var/www/junta-aberta.pt && php bin/nata.php audit_purge >> var/logs/cron.log 2>&1
# Conservação do site do produto
25 3 * * * cd /var/www/junta-aberta.pt && php bin/nata.php Site.purge >> var/logs/cron.log 2>&1
# Demonstração reposta com as datas relativas a hoje
30 4 * * * cd /var/www/junta-aberta.pt && php bin/nata.php seed --domain=demo.junta-aberta.pt --replace >> var/logs/seed.log 2>&1
```

## 10. Cópias de segurança

O que só existe no servidor e tem de entrar nas cópias:

- a base de dados `junta_aberta` (`mysqldump --single-transaction`);
- `storage/tenants/` (ficheiros privados: anexos, documentos emitidos, assinaturas) e `public/tenants/` (brasões, imagens);
- o `.env` (as chaves do passo 3 não se recuperam).

## Deploy (depois da instalação)

Cada push para `main` (ou Run workflow, enquanto o deploy automático estiver desligado) corre o `.github/workflows/deploy.yml`:

1. `composer install` no runner com o `composer.producao.json` (o site entra como pacote); se falhar, nada é enviado.
2. rsync para `/var/www/junta-aberta.pt`, sem tocar em `.env`, `var/`, `storage/tenants/` e `public/tenants/`.
3. `schema_migrate`, limpeza das caches (templates compilados, traduções, lista de plugins) e reposição da demonstração.

As migrações correm depois de o código novo chegar: cada uma tem de funcionar também com o código anterior.
