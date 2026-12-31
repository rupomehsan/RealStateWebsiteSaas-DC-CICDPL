#!/bin/sh
# Every 5 minutes (cron): opens each address given and mails the platform owner when one fails twice in a row,
# or when the disk is nearly full. It runs on the server itself: if the whole server is off, nobody is told.
# usage: health-check.sh https://main.site https://shop.site …
set -u
STATE=/var/lib/realestate-health
mkdir -p "$STATE"
alert() { docker exec realestate-app-1 php artisan saas:alert "$1" "$2"; }

for url in "$@"; do
    mark="$STATE/$(echo "$url" | md5sum | cut -c1-12)"
    code=$(curl -s -o /dev/null -m 20 -w '%{http_code}' "$url")
    if [ "$code" = 200 ]; then
        rm -f "$mark"
    elif [ -e "$mark" ]; then
        echo "$(date '+%F %T') $url $code"
        alert "Site is down: $url" "The answer was $code, twice in a row."
    else
        : > "$mark"
    fi
done

used=$(df --output=pcent / | tail -n 1 | tr -dc 0-9)
[ "$used" -ge 90 ] && alert "Server disk is nearly full" "$used% is in use."
exit 0
