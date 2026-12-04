#!/bin/sh
# Sets owners, modes and ACLs of the Junta Aberta install, as on aobalcao.pt,
# acertev.pt and marcarte.pt. Run as root once, at the first install
# (INSTALACAO.md, step 1), before the first deploy:
#   sudo sh deploy/fix-permissions.sh
# Later deploys need nothing from it: the rsync writes the code as "juntaaberta"
# with --chmod=D750,F640, and the ACLs below are inherited by whatever it creates.
#
# - code: juntaaberta:juntaaberta, directories 750, files 640 (the pool reads
#   through the group);
# - var/ and the files of the freguesias (storage/tenants/, public/tenants/):
#   juntaaberta-php:juntaaberta, setgid, with DEFAULT ACLs giving the group rwx,
#   so what the pool creates (Smarty, cache, logs, uploads) can still be changed
#   by the deploy user (cache clean-up, the nightly seed of the demonstration)
#   and the other way round;
# - Apache (www-data) may traverse the root and read public/ only (ACL),
#   public/tenants/ included (coats of arms and images of the freguesias).
# It never deletes anything and never follows links (find -P is the default).
set -eu

APP=/var/www/junta-aberta.pt
cd "$APP"

for dir in var/cache var/logs var/sessions var/tmp var/backups storage/tenants public/tenants; do
    install -d "$APP/$dir"
done

chown -R juntaaberta:juntaaberta "$APP"
find "$APP" \( -path "$APP/var" -o -path "$APP/storage/tenants" -o -path "$APP/public/tenants" \) -prune -o -type d -exec chmod 750 {} +
find "$APP" \( -path "$APP/var" -o -path "$APP/storage/tenants" -o -path "$APP/public/tenants" \) -prune -o -type f -exec chmod 640 {} +

for dir in var storage/tenants public/tenants; do
    chown -R juntaaberta-php:juntaaberta "$APP/$dir"
    find "$APP/$dir" -type d -exec chmod 2770 {} +
    find "$APP/$dir" -type f -exec chmod 660 {} +
    setfacl -R -m g:juntaaberta:rwX "$APP/$dir"
    setfacl -R -d -m u:juntaaberta-php:rwX,g::rwX,g:juntaaberta:rwX,o::- "$APP/$dir"
done

setfacl -m u:www-data:--x "$APP"
setfacl -R -m u:www-data:rX "$APP/public"
setfacl -R -d -m u:www-data:rX "$APP/public"

echo "Permissões repostas em $APP."
