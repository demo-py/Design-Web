#!/bin/sh
# Run only inside the disposable ERP container against its dedicated demo DB.
set -eu
[ "$APP_ENV" = local ] && [ "$DB_DATABASE" = tsh_smoke_app ] || exit 1
[ "$DB_HOST" = "$DB_CONNECTION" ] || exit 1
case "$DB_HOST" in mysql|pgsql) ;; *) exit 1 ;; esac
umask 077
tmp=$(mktemp -d)
php -S 127.0.0.1:8080 -t public public/index.php >"$tmp/server.log" 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true; rm -f "$tmp"/cookies "$tmp"/page "$tmp"/server.log; rmdir "$tmp"' EXIT
url=http://127.0.0.1:8080
http() {
    expected=$1
    path=$2
    shift 2
    code=$(curl -sS --max-time 15 -b "$tmp/cookies" -c "$tmp/cookies" -o "$tmp/page" \
        -w '%{http_code}' "$url$path" "$@")
    echo "$DB_CONNECTION $path HTTP $code"
    [ "$expected" = "$code" ]
}
field() {
    sed -n "s/.*name=\"$1\" value=\"\([^\"]*\)\".*/\1/p" "$tmp/page" | head -1
}
seed=$(php Modules/Timesheets/Tests/seed-local.php)
email=$(printf '%s\n' "$seed" | sed -n 's/^Email: //p')
password=$(printf '%s\n' "$seed" | sed -n 's/^Password: //p')
[ -n "$email" ] && [ -n "$password" ] || exit 1
http 302 /modules/timesheets
http 200 /login
http 302 /login --data-urlencode "_token=$(field _token)" --data-urlencode "email=$email" \
    --data-urlencode "password=$password"
http 200 /modules/timesheets
grep -q 'Cửa hàng / Thiết kế' "$tmp/page"
grep -q 'Nội bộ / Họp nhóm' "$tmp/page"
assignment=$(sed -n 's/.*option value="\([0-9]*:[0-9]*\)".*/\1/p' "$tmp/page" | head -1)
[ -n "$assignment" ]
http 302 /modules/timesheets/entries --data-urlencode "_token=$(field _token)" \
    --data-urlencode "request_id=$(field request_id)" --data-urlencode "day=$(field day)" \
    --data-urlencode "assignment=$assignment" -d 'start=09:00&end=10:00&description=T001-smoke&billable=1'
http 200 /modules/timesheets
grep -q 'T001-smoke' "$tmp/page"
grep -q '<strong>1 giờ</strong>' "$tmp/page"
echo "$DB_CONNECTION login, CSRF, two projects and 60-minute draft OK"
