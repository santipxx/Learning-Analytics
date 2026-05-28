$ErrorActionPreference = "Stop"

$php = "C:\xampp\php\php.exe"
$root = (Resolve-Path ".").Path

Start-Process -FilePath $php -ArgumentList "artisan serve --host=127.0.0.1 --port=18101" -WorkingDirectory (Join-Path $root "services\users-institutions") -WindowStyle Hidden
Write-Output "MS01 Users started at http://127.0.0.1:18101"

Start-Process -FilePath $php -ArgumentList "artisan serve --host=127.0.0.1 --port=18102" -WorkingDirectory (Join-Path $root "services\lms-integration") -WindowStyle Hidden
Write-Output "MS02 LMS started at http://127.0.0.1:18102"

Start-Process -FilePath $php -ArgumentList "artisan serve --host=127.0.0.1 --port=18103" -WorkingDirectory (Join-Path $root "services\academic-telemetry") -WindowStyle Hidden
Write-Output "MS03 Telemetry started at http://127.0.0.1:18103"

Start-Process -FilePath $php -ArgumentList "artisan serve --host=127.0.0.1 --port=18104" -WorkingDirectory (Join-Path $root "services\risk-alerts") -WindowStyle Hidden
Write-Output "MS04 Risk started at http://127.0.0.1:18104"

Start-Process -FilePath $php -ArgumentList "artisan serve --host=127.0.0.1 --port=18105" -WorkingDirectory (Join-Path $root "services\dashboards-reports") -WindowStyle Hidden
Write-Output "MS05 Dashboards started at http://127.0.0.1:18105"
