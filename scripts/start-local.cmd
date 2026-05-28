@echo off
setlocal

set "ROOT=%~dp0.."
set "PHP=C:\xampp\php\php.exe"

start "MS01 Users" /min /D "%ROOT%\services\users-institutions" "%PHP%" artisan serve --host=127.0.0.1 --port=18101
start "MS02 LMS" /min /D "%ROOT%\services\lms-integration" "%PHP%" artisan serve --host=127.0.0.1 --port=18102
start "MS03 Telemetry" /min /D "%ROOT%\services\academic-telemetry" "%PHP%" artisan serve --host=127.0.0.1 --port=18103
start "MS04 Risk" /min /D "%ROOT%\services\risk-alerts" "%PHP%" artisan serve --host=127.0.0.1 --port=18104
start "MS05 Dashboards" /min /D "%ROOT%\services\dashboards-reports" "%PHP%" artisan serve --host=127.0.0.1 --port=18105

echo MS01 Users started at http://127.0.0.1:18101
echo MS02 LMS started at http://127.0.0.1:18102
echo MS03 Telemetry started at http://127.0.0.1:18103
echo MS04 Risk started at http://127.0.0.1:18104
echo MS05 Dashboards started at http://127.0.0.1:18105
