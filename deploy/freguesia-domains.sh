#!/bin/sh
# Configures Apache and the certificate of the own domains of the freguesias
# (tenants.domain outside junta-aberta.pt). Run as root, from the install:
#   sudo sh deploy/freguesia-domains.sh                 # every own domain of the active freguesias
#   sudo sh deploy/freguesia-domains.sh www.exemplo.pt  # only these
#   sudo sh deploy/freguesia-domains.sh --dry-run       # only says what it would do
#
# For each domain:
# - checks that its DNS (every A and AAAA record) points to this server; a domain
#   that does not yet is skipped, and the script can simply run again later
#   (--skip-dns for a domain behind a proxy such as Cloudflare);
# - the other form (www.<domain>, or <domain> without www) is added and
#   redirected to it when its DNS also points here;
# - writes /etc/apache2/sites-available/junta-aberta-<domain>.conf from
#   deploy/apache/freguesia-domain.conf.template, enables it, checks the
#   configuration and reloads Apache;
# - asks certbot for the certificate (--apache --redirect: the 443 copy, the
#   redirect to https and the renewal are certbot's).
# A domain whose virtual host already has every name is left as it is. It never
# deletes anything: a domain that a freguesia no longer uses keeps its virtual
# host until someone disables it (a2dissite) by hand.
#
# The subdomain <slug>.junta-aberta.pt keeps working (wildcard virtual host and
# certificate); nothing redirects it to the own domain.
#
# The environment variables at the top override the paths and commands (tests).
set -eu
set -f

APP=${APP:-/var/www/junta-aberta.pt}
SITES_DIR=${SITES_DIR:-/etc/apache2/sites-available}
TEMPLATE=${TEMPLATE:-$APP/deploy/apache/freguesia-domain.conf.template}
LIST_DOMAINS=${LIST_DOMAINS:-"sudo -u juntaaberta-php -- sh -c 'cd $APP && php bin/nata.php tenant_domains'"}
A2ENSITE=${A2ENSITE:-a2ensite}
APACHECTL=${APACHECTL:-apache2ctl}
RELOAD=${RELOAD:-"systemctl reload apache2"}
CERTBOT=${CERTBOT:-certbot}
SERVER_IPS=${SERVER_IPS:-$(hostname -I 2>/dev/null || true)}

DRY_RUN=0
SKIP_DNS=0
DOMAINS=""

usage() {
    echo "Utilização: sudo sh deploy/freguesia-domains.sh [--dry-run] [--skip-dns] [domínio...]"
    echo "Sem domínios, configura os domínios próprios de todas as freguesias ativas."
}

for argument in "$@"; do
    case "$argument" in
        --dry-run) DRY_RUN=1 ;;
        --skip-dns) SKIP_DNS=1 ;;
        -h|--help) usage; exit 0 ;;
        -*) echo "Opção desconhecida: $argument" >&2; usage >&2; exit 2 ;;
        *) DOMAINS="$DOMAINS $argument" ;;
    esac
done

if [ "$DRY_RUN" -eq 0 ] && [ "$(id -u)" -ne 0 ] && [ -z "${ALLOW_NON_ROOT:-}" ]; then
    echo "Tem de correr como root (sudo)." >&2
    exit 1
fi

if [ ! -r "$TEMPLATE" ]; then
    echo "Não encontro o modelo do virtual host: $TEMPLATE" >&2
    exit 1
fi

if [ -z "$DOMAINS" ]; then
    DOMAINS=$(sh -c "$LIST_DOMAINS")
fi

# A plain lowercase host name with at least two labels: these names go into the
# Apache configuration and the certbot command line, as root.
is_valid_domain() {
    printf '%s\n' "$1" | grep -Eq '^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+$' \
        && [ "${#1}" -le 253 ]
}

# The A and AAAA records of a name, one per line.
resolve() {
    if command -v dig >/dev/null 2>&1; then
        { dig +short A "$1"; dig +short AAAA "$1"; } | grep -E '^[0-9a-fA-F.:]+$' || true
    else
        getent ahosts "$1" | awk '{ print $1 }' | sort -u || true
    fi
}

# Whether every A and AAAA record of a name is an address of this server.
points_here() {
    if [ "$SKIP_DNS" -eq 1 ]; then
        return 0
    fi
    addresses=$(resolve "$1")
    if [ -z "$addresses" ]; then
        return 1
    fi
    for address in $addresses; do
        found=0
        for server_ip in $SERVER_IPS; do
            if [ "$address" = "$server_ip" ]; then
                found=1
            fi
        done
        if [ "$found" -eq 0 ]; then
            return 1
        fi
    done
    return 0
}

# The other form of a domain: without www for www.<x>, www.<x> otherwise.
other_form() {
    case "$1" in
        www.*) printf '%s\n' "${1#www.}" ;;
        *) printf 'www.%s\n' "$1" ;;
    esac
}

# Prints the virtual host of a domain, with or without the alias.
render() {
    domain=$1
    alias=$2
    if [ -n "$alias" ]; then
        alias_line="ServerAlias $alias"
        redirect_block="RewriteEngine On\\
    RewriteCond %{HTTP_HOST} =$alias [NC]\\
    RewriteRule ^ https://$domain%{REQUEST_URI} [R=301,L]"
    else
        alias_line=""
        redirect_block=""
    fi
    sed -e "s|__DOMAIN__|$domain|g" \
        -e "s|__ALIAS_LINE__|$alias_line|" \
        -e "s|__REDIRECT_BLOCK__|$redirect_block|" \
        "$TEMPLATE"
}

if [ -z "$(printf '%s' "$DOMAINS" | tr -d ' \n')" ]; then
    echo "Nenhuma freguesia ativa tem domínio próprio."
    exit 0
fi

changed=0
failed=0
for domain in $DOMAINS; do
    domain=$(printf '%s' "$domain" | tr 'A-Z' 'a-z')
    if ! is_valid_domain "$domain"; then
        echo "$domain: não é um nome de domínio válido; ignorado." >&2
        failed=1
        continue
    fi
    if ! points_here "$domain"; then
        echo "$domain: o DNS ainda não aponta para este servidor ($SERVER_IPS); fica para a próxima vez."
        continue
    fi

    alias=$(other_form "$domain")
    if ! points_here "$alias"; then
        alias=""
    fi
    names="$domain"
    if [ -n "$alias" ]; then
        names="$domain $alias"
    fi

    conf="$SITES_DIR/junta-aberta-$domain.conf"
    if [ -f "$conf" ]; then
        complete=1
        for name in $names; do
            if ! grep -Eq "^[[:space:]]*(ServerName|ServerAlias)[[:space:]]+$name[[:space:]]*\$" "$conf"; then
                complete=0
            fi
        done
        if [ "$complete" -eq 1 ]; then
            echo "$domain: já configurado ($names)."
            continue
        fi
    fi

    if [ "$DRY_RUN" -eq 1 ]; then
        echo "$domain: escreveria $conf ($names), ativá-lo-ia e pediria o certificado."
        continue
    fi

    echo "$domain: a configurar ($names)."
    render "$domain" "$alias" > "$conf.new"
    mv "$conf.new" "$conf"
    $A2ENSITE "junta-aberta-$domain.conf" >/dev/null
    if ! $APACHECTL configtest; then
        echo "$domain: a configuração do Apache tem erros; corrija-os antes de continuar ($conf)." >&2
        exit 1
    fi
    sh -c "$RELOAD"

    set -- --apache --non-interactive --agree-tos --redirect --expand --cert-name "$domain" -d "$domain"
    if [ -n "$alias" ]; then
        set -- "$@" -d "$alias"
    fi
    if $CERTBOT "$@"; then
        changed=1
        echo "$domain: pronto, https://$domain/"
    else
        echo "$domain: o certbot falhou; o site fica só em http até correr outra vez." >&2
        failed=1
    fi
done

if [ "$changed" -eq 1 ]; then
    sh -c "$RELOAD"
fi

exit "$failed"
