param(
    [Parameter(Mandatory = $true)][string]$Framework
)
$ErrorActionPreference = 'Stop'
$suffix = [guid]::NewGuid().ToString('N').Substring(0, 10)
$network = "tv3-test-$suffix"
$mysql = "tv3-mysql-$suffix"
$pgsql = "tv3-pgsql-$suffix"
$savedEnv = @{}
foreach ($key in @('TV3_PASS', 'MYSQL_ROOT_PASSWORD', 'MYSQL_PASSWORD', 'POSTGRES_PASSWORD', 'DB_PASSWORD')) {
    $savedEnv[$key] = [Environment]::GetEnvironmentVariable($key, 'Process')
}
$env:TV3_PASS = [guid]::NewGuid().ToString('N')
$env:MYSQL_ROOT_PASSWORD = [guid]::NewGuid().ToString('N')
$env:MYSQL_PASSWORD = $env:TV3_PASS
$env:POSTGRES_PASSWORD = $env:TV3_PASS
$frameworkPath = (Resolve-Path $Framework).Path
$module = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
try {
    docker network create --internal $network | Out-Null
    if ($LASTEXITCODE) { throw 'Network failed' }
    docker run -d --name $mysql --network $network --network-alias mysql --tmpfs /var/lib/mysql -e MYSQL_ROOT_PASSWORD -e MYSQL_PASSWORD -e MYSQL_USER=tsh_runner -e MYSQL_DATABASE=tsh_smoke_billing mysql:8.4 | Out-Null
    if ($LASTEXITCODE) { throw 'MySQL start failed' }
    docker run -d --name $pgsql --network $network --network-alias pgsql --tmpfs /var/lib/postgresql/data -e POSTGRES_PASSWORD -e POSTGRES_USER=tsh_runner -e POSTGRES_DB=tsh_smoke_billing postgres:16-alpine | Out-Null
    if ($LASTEXITCODE) { throw 'PostgreSQL start failed' }
    $ready = $false
    for ($i = 0; $i -lt 120; $i++) {
        $process = docker exec $mysql cat /proc/1/comm
        docker exec $pgsql pg_isready -h 127.0.0.1 -U tsh_runner -d tsh_smoke_billing | Out-Null
        if ($process -eq 'mysqld' -and $LASTEXITCODE -eq 0) { $ready = $true; Start-Sleep -Seconds 3; break }
        Start-Sleep -Seconds 1
    }
    if (!$ready) { throw 'Database readiness timeout' }
    foreach ($driver in @('mysql', 'pgsql')) {
        Write-Output "=== $driver ==="
        $env:DB_PASSWORD = $env:TV3_PASS
        $output = docker run --rm --network $network --user 0 --workdir /srv/erp --mount "type=bind,source=$frameworkPath,target=/srv/erp,readonly" --mount "type=bind,source=$module,target=/srv/erp/Modules/Timesheets,readonly" --tmpfs /srv/erp/storage --tmpfs /srv/erp/bootstrap/cache -e "TSH_SMOKE_DRIVER=$driver" -e DB_PASSWORD timesheets-tv3-dbtest:local sh -c 'set -e; mkdir -p storage/framework/cache storage/framework/views storage/framework/sessions storage/logs; php Modules/Timesheets/Tests/BillingAndCorrectionTest.php'
        $exitCode = $LASTEXITCODE
        $output | Write-Output
        if ($exitCode -or -not ($output -match '^\d+ checks passed\.$')) { throw "$driver tests did not complete" }
    }
} finally {
    docker rm -f -v $mysql $pgsql | Out-Null
    docker network rm $network | Out-Null
    foreach ($key in $savedEnv.Keys) {
        [Environment]::SetEnvironmentVariable($key, $savedEnv[$key], 'Process')
    }
}
