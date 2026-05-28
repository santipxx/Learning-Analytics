$ErrorActionPreference = "Stop"

$ports = @(18101, 18102, 18103, 18104, 18105)

foreach ($port in $ports) {
    $lines = netstat -ano | Select-String -Pattern ":$port "
    foreach ($line in $lines) {
        if ($line.Line -match "LISTENING\s+(\d+)$") {
            $processId = [int] $Matches[1]
            Stop-Process -Id $processId -Force -ErrorAction SilentlyContinue
            Write-Output "Stopped process $processId on port $port"
        }
    }
}
