#!/bin/bash
# Serves the shops' own domains with HTTPS, by itself. Runs on the VPS as root, from cron:
#   */3 * * * * root /www/wwwroot/realestate-docker/infrastructure/scripts/custom-domains.sh >> /var/log/realestate-domains.log 2>&1
#
# For every domain a shop has verified:
#   1. checks that the domain really reaches this server (nothing happens before that)
#   2. gets a free Let's Encrypt certificate; certbot's own timer renews it
#   3. adds it to Nginx; a config Nginx does not accept is taken out again
# A domain removed from its shop is removed here too. Other sites are never touched:
# everything this script writes is in $VHOSTS and $INCLUDE.
set -uo pipefail
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin

PANEL=${PANEL:-/www/server/panel/vhost/nginx}
VHOSTS=${VHOSTS:-$PANEL/realestate-domains}
INCLUDE=${INCLUDE:-$PANEL/zz-realestate-domains.conf}
STATE=${STATE:-/var/lib/realestate-domains}
WEBROOT=$STATE/webroot
UPSTREAM=${UPSTREAM:-http://127.0.0.1:8084}
RETRY_MINUTES=${RETRY_MINUTES:-30}          # Let's Encrypt allows 5 failures an hour for a domain
LIST_CMD=${LIST_CMD:-docker exec realestate-app-1 php artisan saas:custom-domains}
CERTBOT_ARGS=${CERTBOT_ARGS:-}

mkdir -p "$VHOSTS" "$WEBROOT/.well-known/acme-challenge" "$STATE/failed"
exec 9> "$STATE/lock"; flock -n 9 || exit 0
log() { echo "$(date '+%F %T') $*"; }

list=$($LIST_CMD 2>/dev/null | tr -d '\r') || { log "the app did not answer, nothing changed"; exit 1; }
count=$(sed -n 's/^domains: \([0-9]\+\)$/\1/p' <<< "$list" | head -1)
names=$(sed '0,/^domains: /d' <<< "$list" | grep .)
[ -n "$count" ] && [ "$count" = "$(grep -c . <<< "$names")" ] || { log "unexpected list from the app, nothing changed"; exit 1; }
hosts=$(grep -E '^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$' <<< "$names" | sort -u)

reload() { nginx -t > "$STATE/nginx-test" 2>&1 && nginx -s reload; }

# Is this name already a site of its own on this server?
taken() {
    grep -hE '^[[:space:]]*server_name' "$PANEL"/*.conf 2>/dev/null | tr -d ';' | tr -s ' \t' '\n' | grep -qxF "$1"
}

vhost() {                                    # vhost <domain> <http|https>
    local app="
        proxy_pass $UPSTREAM;
        proxy_http_version 1.1;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$remote_addr;
        proxy_set_header X-Forwarded-Host \$host;
        proxy_set_header X-Forwarded-Port \$server_port;
        proxy_set_header X-Forwarded-Proto \$scheme;"
    local plain="$app"
    [ "$2" = https ] && plain="
        return 301 https://\$host\$request_uri;"
    echo "# Written by custom-domains.sh, changes here are lost
server {
    listen 80;
    server_name $1;
    location ^~ /.well-known/acme-challenge/ { root $WEBROOT; default_type text/plain; }
    location / {$plain
    }
}"
    [ "$2" = https ] || return 0
    echo "server {
    listen 443 ssl;
    http2 on;
    server_name $1;
    ssl_certificate /etc/letsencrypt/live/realestate-$1/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/realestate-$1/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    client_max_body_size 50m;
    location / {$app
    }
}"
}

install() {                                  # install <domain> <http|https>
    local file="$VHOSTS/$1.conf" new
    new=$(vhost "$1" "$2")
    [ -f "$file" ] && [ "$new" = "$(cat "$file")" ] && return 0
    [ -f "$file" ] && cp "$file" "$STATE/previous" || rm -f "$STATE/previous"
    echo "$new" > "$file"
    reload && return 0
    log "$1: Nginx refused the config, taken back: $(grep -m1 emerg "$STATE/nginx-test")"
    if [ -f "$STATE/previous" ]; then cp "$STATE/previous" "$file"; else rm -f "$file"; fi
    return 1
}

[ -f "$INCLUDE" ] || echo "include $VHOSTS/*.conf;" > "$INCLUDE"

# Domains that no shop has any more
for file in "$VHOSTS"/*.conf; do
    [ -f "$file" ] || continue
    host=$(basename "$file" .conf)
    grep -qxF "$host" <<< "$hosts" && continue
    rm -f "$file"; reload
    [ -d "/etc/letsencrypt/live/realestate-$host" ] && certbot delete -n --cert-name "realestate-$host" > /dev/null 2>&1
    log "$host: removed"
done

for host in $hosts; do
    cert=/etc/letsencrypt/live/realestate-$host/fullchain.pem
    if [ -f "$cert" ]; then install "$host" https; continue; fi
    if taken "$host"; then log "$host: is another site on this server, skipped"; continue; fi
    [ -n "$(find "$STATE/failed/$host" -mmin "-$RETRY_MINUTES" 2>/dev/null)" ] && continue

    install "$host" http || { touch "$STATE/failed/$host"; continue; }

    # Ask for the file the way Let's Encrypt will: it only arrives when the domain points here
    sleep 1; token=$(head -c 16 /dev/urandom | od -An -tx1 | tr -d ' \n')
    echo "$token" > "$WEBROOT/.well-known/acme-challenge/realestate-check"
    answer=$(curl -s -m 10 -H 'Cache-Control: no-cache' "http://$host/.well-known/acme-challenge/realestate-check")
    [ "$answer" = "$token" ] || continue      # DNS still points elsewhere: look again next time

    if certbot certonly --webroot -w "$WEBROOT" -d "$host" --cert-name "realestate-$host" -n --agree-tos \
        --register-unsafely-without-email --deploy-hook "nginx -s reload" $CERTBOT_ARGS > "$STATE/certbot-$host.log" 2>&1; then
        rm -f "$STATE/failed/$host"
        install "$host" https && log "$host: live with HTTPS"
    else
        touch "$STATE/failed/$host"
        log "$host: no certificate, next try in $RETRY_MINUTES minutes: $(grep -m1 -iE 'detail|error' "$STATE/certbot-$host.log")"
    fi
done
