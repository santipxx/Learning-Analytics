$ErrorActionPreference = "Stop"

$php = "C:\xampp\php\php.exe"
$services = @(
    "services\users-institutions",
    "services\lms-integration",
    "services\academic-telemetry",
    "services\risk-alerts",
    "services\dashboards-reports"
)

foreach ($service in $services) {
    $db = Join-Path $service "database\database.sqlite"
    if (-not (Test-Path $db)) {
        New-Item -ItemType File -Path $db -Force | Out-Null
    }

    Push-Location $service
    & $php artisan migrate --force
    Pop-Location
}
