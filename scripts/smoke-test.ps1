$ErrorActionPreference = "Stop"

$event = @{
    source = "tema"
    external_event_id = "demo-evt-001"
    event_type = "grade"
    institution_id = 1
    course_id = 1
    student_id = 1
    occurred_at = (Get-Date).ToString("o")
    payload = @{
        score = 42
        max_score = 100
        duration_seconds = 1800
    }
} | ConvertTo-Json -Depth 8

Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18101/api/health"
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18102/api/health"
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18103/api/health"
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18104/api/health"
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18105/api/health"

Invoke-RestMethod -Method Post -Uri "http://127.0.0.1:18102/api/events" -ContentType "application/json" -Body $event
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18103/api/telemetry/summary"
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18104/api/risk/predictions"
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18105/api/dashboard/overview"
