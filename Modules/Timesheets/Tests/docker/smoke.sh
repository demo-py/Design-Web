#!/bin/sh
# Run from the team checkout with Docker Compose v2+ and the local ERP runtime.
set -eu
test -f .timesheets-test/vendor/autoload.php
test -f Modules/Timesheets/Tests/verify.php
umask 077
tmp=$(mktemp -d)
random_key() { head -c 32 /dev/urandom | base64; }
export COMPOSE_FILE=Modules/Timesheets/Tests/docker/compose.yaml
export COMPOSE_PROJECT_NAME=tshw1-$(od -An -N6 -tx1 /dev/urandom | tr -d ' \n')
export TSH_SMOKE_ROOT=$(random_key) TSH_SMOKE_PASSWORD=$(random_key) TSH_SMOKE_KEY=base64:$(random_key)
docker info --format '{{.ServerVersion}} {{.OSType}} {{.Architecture}}'
docker compose version
echo "Project $COMPOSE_PROJECT_NAME"
date -u
cleanup() {
    docker compose down --timeout 3 --volumes --rmi local
    rm -f "$tmp"/mysql-*.log "$tmp"/pgsql-*.log
    rmdir "$tmp"
}
trap cleanup EXIT
docker compose up -d --build --wait --wait-timeout 150
docker compose ps
docker compose logs --no-color mysql pgsql | grep -E 'ready for connections.*port: 3306 |ready to accept connections'
# Copy only the framework, installed dependencies and tested module from the team workspace.
tar -C .timesheets-test -cf - app artisan bootstrap/app.php bootstrap/providers.php composer.json composer.lock config database/migrations public resources routes vendor | docker compose exec -T erp tar xf -
tar -cf - Modules/Timesheets/Config Modules/Timesheets/Database Modules/Timesheets/Http Modules/Timesheets/Providers Modules/Timesheets/Resources Modules/Timesheets/Routes Modules/Timesheets/Services Modules/Timesheets/Tests | docker compose exec -T erp tar xf -
docker compose exec -T erp php artisan --version
docker compose exec -T erp php -v | head -1
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot' <<'SQL'
CREATE DATABASE tsh_smoke_verify;
CREATE DATABASE tsh_smoke_access;
GRANT ALL ON tsh_smoke_verify.* TO 'tsh_runner'@'%';
GRANT ALL ON tsh_smoke_access.* TO 'tsh_runner'@'%';
SQL
docker compose exec -T pgsql psql -X -v ON_ERROR_STOP=1 -U postgres -d postgres <<'SQL'
\getenv pw RUNNER_PASSWORD
CREATE ROLE tsh_runner LOGIN PASSWORD :'pw';
CREATE DATABASE tsh_smoke_verify OWNER tsh_runner;
CREATE DATABASE tsh_smoke_access OWNER tsh_runner;
ALTER DATABASE tsh_smoke_app OWNER TO tsh_runner;
SQL
for driver in mysql pgsql; do
    for suite in verify approval-access; do
        log=$tmp/$driver-$suite.log
        echo "=== $driver $suite ==="
        docker compose exec -T -e TSH_SMOKE_DRIVER="$driver" erp php "Modules/Timesheets/Tests/$suite.php" > "$log" 2>&1 || { tail -20 "$log"; exit 1; }
        cat "$log"
        grep -q "^PDO $driver " "$log"
        grep -Eq '^[0-9]+ checks passed\.$' "$log" || { tail -15 "$log"; exit 1; }
    done
done

for driver in mysql pgsql; do
    erp() {
        docker compose exec -T -e DB_CONNECTION="$driver" -e DB_HOST="$driver" erp "$@"
    }
    echo "=== $driver tsh_smoke_app ==="
    erp php artisan migrate --force
    erp sh Modules/Timesheets/Tests/docker/http.sh
    erp php Modules/Timesheets/Tests/docker/assert-rollback.php before
    erp php artisan migrate:rollback --path=Modules/Timesheets/Database/Migrations --force
    erp php Modules/Timesheets/Tests/docker/assert-rollback.php after
done
date -u
echo "T001 smoke passed"
