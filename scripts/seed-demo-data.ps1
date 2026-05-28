param(
    [string] $UsersUrl = "http://127.0.0.1:18101",
    [string] $LmsUrl = "http://127.0.0.1:18102",
    [string] $TelemetryUrl = "http://127.0.0.1:18103",
    [string] $RiskUrl = "http://127.0.0.1:18104",
    [string] $DashboardUrl = "http://127.0.0.1:18105",
    [int] $FromStudentId = 1,
    [int] $ToStudentId = 100,
    [ValidateSet("risk", "events")]
    [string] $Mode = "risk"
)

$ErrorActionPreference = "Stop"

function Invoke-Json {
    param(
        [string] $Method,
        [string] $Uri,
        [object] $Body = $null
    )

    $options = @{
        Method = $Method
        Uri = $Uri
        Headers = @{ Accept = "application/json" }
    }

    if ($null -ne $Body) {
        $options.ContentType = "application/json"
        $options.Body = ($Body | ConvertTo-Json -Depth 12)
    }

    Invoke-RestMethod @options
}

function Assert-Service {
    param([string] $Name, [string] $BaseUrl)

    $health = Invoke-Json -Method Get -Uri "$BaseUrl/api/health"
    Write-Output "$Name listo: $($health.status)"
}

function Get-DemoStudentName {
    param([int] $Id)

    $knownNames = @{
        1 = "Ana Perez"; 2 = "Carlos Rojas"; 3 = "Laura Gomez"; 4 = "Miguel Torres"; 5 = "Sofia Martinez"
        6 = "Daniel Castillo"; 7 = "Valentina Suarez"; 8 = "Juan Medina"; 9 = "Camila Herrera"; 10 = "Andres Vargas"
        11 = "Mariana Ortiz"; 12 = "Felipe Moreno"; 13 = "Natalia Ruiz"; 14 = "Diego Ramirez"; 15 = "Paula Sanchez"
        16 = "Nicolas Castro"; 17 = "Gabriela Leon"; 18 = "Sebastian Vega"; 19 = "Isabella Torres"; 20 = "Tomas Pineda"
    }

    if ($knownNames.ContainsKey($Id)) {
        return $knownNames[$Id]
    }

    $names = @("Alejandro", "Luciana", "Samuel", "Daniela", "Martin", "Juliana", "Esteban", "Manuela", "Mateo", "Sara")
    $surnames = @("Acosta", "Baron", "Caceres", "Duarte", "Espinosa", "Franco", "Galvis", "Hernandez", "Ibarra", "Jaimes")
    $nameIndex = [int](($Id - 1) % $names.Count)
    $surnameIndex = [int]([Math]::Floor(($Id - 1) / $names.Count) % $surnames.Count)

    return "$($names[$nameIndex]) $($surnames[$surnameIndex])"
}

function New-DemoStudentProfile {
    param([int] $Id)

    $profileKind = $Id % 10
    $courseId = (($Id - 1) % 4) + 1
    $code = "U$($Id.ToString('000'))"

    $profile = switch ($profileKind) {
        1 { @{ Scores = @(96, 92, 89); Logins = 5; Late = 0; Commits = 6; Pairs = 3; DaysAgo = 0; Pattern = "rendimiento_estable" } }
        2 { @{ Scores = @(64, 58, 61); Logins = 1; Late = 1; Commits = 1; Pairs = 1; DaysAgo = 4; Pattern = "riesgo_medio_por_baja_actividad" } }
        3 { @{ Scores = @(35, 42); Logins = 0; Late = 2; Commits = 0; Pairs = 0; DaysAgo = 18; Pattern = "deterioro_academico_con_inactividad" } }
        4 { @{ Scores = @(82, 78, 86); Logins = 3; Late = 0; Commits = 3; Pairs = 2; DaysAgo = 1; Pattern = "rendimiento_estable" } }
        5 { @{ Scores = @(55, 62, 59); Logins = 2; Late = 1; Commits = 1; Pairs = 0; DaysAgo = 7; Pattern = "trayectoria_academica_descendente" } }
        6 { @{ Scores = @(22, 31, 28); Logins = 0; Late = 3; Commits = 0; Pairs = 0; DaysAgo = 24; Pattern = "desconexion_sostenida" } }
        7 { @{ Scores = @(91, 88, 94); Logins = 6; Late = 0; Commits = 8; Pairs = 4; DaysAgo = 0; Pattern = "alto_compromiso" } }
        8 { @{ Scores = @(48, 52, 57); Logins = 1; Late = 2; Commits = 0; Pairs = 1; DaysAgo = 10; Pattern = "entregas_tardias_recurrentes" } }
        9 { @{ Scores = @(73, 75, 78); Logins = 2; Late = 0; Commits = 0; Pairs = 2; DaysAgo = 2; Pattern = "baja_actividad_codigo" } }
        default { @{ Scores = @(30, 36, 33); Logins = 0; Late = 3; Commits = 0; Pairs = 0; DaysAgo = 28; Pattern = "desconexion_critica" } }
    }

    return @{
        Id = $Id
        Code = $code
        Name = Get-DemoStudentName -Id $Id
        CourseId = $courseId
        Scores = $profile.Scores
        Logins = $profile.Logins
        Late = $profile.Late
        Commits = $profile.Commits
        Pairs = $profile.Pairs
        DaysAgo = $profile.DaysAgo
        Pattern = $profile.Pattern
    }
}

function Get-AverageScore {
    param([int[]] $Scores)

    return [Math]::Round((($Scores | Measure-Object -Average).Average), 2)
}

function Send-RiskEvaluation {
    param([hashtable] $Student)

    $totalEvents = $Student.Scores.Count + [int] $Student.Logins + [int] $Student.Late + [int] $Student.Pairs
    if ([int] $Student.Commits -gt 0) {
        $totalEvents += 1
    }

    $body = @{
        institution_id = 1
        course_id = [int] $Student.CourseId
        student_id = [int] $Student.Id
        metrics = @{
            total_events = $totalEvents
            access_count = [int] $Student.Logins
            submission_count = [int] $Student.Late
            late_submission_count = [int] $Student.Late
            repository_commit_count = [int] $Student.Commits
            pair_session_count = [int] $Student.Pairs
            graded_count = $Student.Scores.Count
            avg_score = Get-AverageScore -Scores $Student.Scores
            inactivity_days = [int] $Student.DaysAgo
            synthetic_profile = $Student.Pattern
            student_code = $Student.Code
            student_name = $Student.Name
        }
    }

    Invoke-Json -Method Post -Uri "$RiskUrl/api/risk/evaluate" -Body $body | Out-Null
}

function Send-AcademicEvent {
    param(
        [hashtable] $Student,
        [string] $Source,
        [string] $EventType,
        [hashtable] $Payload
    )

    $script:sent += 1
    $occurredAt = (Get-Date).AddDays(-1 * [int] $Student.DaysAgo).ToString("o")
    $eventId = "seed-$($Student.Code)-$EventType-$script:sent-$((Get-Date).ToString('yyyyMMddHHmmss'))"

    $eventPayload = @{}
    foreach ($key in $Payload.Keys) {
        $eventPayload[$key] = $Payload[$key]
    }
    $eventPayload["institution_code"] = "UNAB"
    $eventPayload["student_code"] = $Student.Code
    $eventPayload["student_name"] = $Student.Name
    $eventPayload["synthetic_profile"] = $Student.Pattern

    $body = @{
        source = $Source
        external_event_id = $eventId
        event_type = $EventType
        institution_id = 1
        course_id = [int] $Student.CourseId
        student_id = [int] $Student.Id
        occurred_at = $occurredAt
        payload = $eventPayload
    }

    Invoke-Json -Method Post -Uri "$script:LmsUrl/api/events" -Body $body | Out-Null
}

Assert-Service -Name "MS-01 Usuarios" -BaseUrl $UsersUrl
Assert-Service -Name "MS-02 Captura" -BaseUrl $LmsUrl
Assert-Service -Name "MS-03 Telemetria" -BaseUrl $TelemetryUrl
Assert-Service -Name "MS-04 Riesgo IA" -BaseUrl $RiskUrl
Assert-Service -Name "MS-05 Dashboard" -BaseUrl $DashboardUrl

Invoke-Json -Method Post -Uri "$UsersUrl/api/demo/seed" | Out-Null

$students = @(for ($id = 1; $id -le 100; $id++) { New-DemoStudentProfile -Id $id })
$selectedStudents = @($students | Where-Object {
    [int] $_.Id -ge $FromStudentId -and [int] $_.Id -le $ToStudentId
})

if ($selectedStudents.Count -eq 0) {
    throw "No hay estudiantes entre $FromStudentId y $ToStudentId."
}

$sent = 0

foreach ($student in $selectedStudents) {
    Write-Output "Procesando $($student.Code) - $($student.Name) [$($student.Pattern)]"

    if ($Mode -eq "risk") {
        Send-RiskEvaluation -Student $student
        $sent += 1
        continue
    }

    foreach ($score in $student.Scores) {
        $source = if (($sent % 2) -eq 0) { "tema" } else { "autograder" }
        Send-AcademicEvent -Student $student -Source $source -EventType "grade" -Payload @{
            score = $score
            max_score = 100
        }
    }

    for ($i = 0; $i -lt [int] $student.Logins; $i++) {
        Send-AcademicEvent -Student $student -Source "tema" -EventType "login" -Payload @{
            duration_seconds = 1200 + ($i * 180)
        }
    }

    for ($i = 0; $i -lt [int] $student.Late; $i++) {
        Send-AcademicEvent -Student $student -Source "tema" -EventType "late_submission" -Payload @{
            late_minutes = 90 + ($i * 45)
            score = [Math]::Max(10, 65 - ($i * 8))
            max_score = 100
        }
    }

    if ([int] $student.Commits -gt 0) {
        Send-AcademicEvent -Student $student -Source "code-repository" -EventType "commit" -Payload @{
            commit_count = [int] $student.Commits
        }
    }

    for ($i = 0; $i -lt [int] $student.Pairs; $i++) {
        Send-AcademicEvent -Student $student -Source "pair-programming" -EventType "pair_session" -Payload @{
            duration_seconds = 1800 + ($i * 300)
        }
    }
}

$overview = Invoke-Json -Method Get -Uri "$DashboardUrl/api/dashboard/overview"
$report = Invoke-Json -Method Get -Uri "$DashboardUrl/api/reports/risk"

Write-Output ""
Write-Output "Datos demo insertados:"
Write-Output "- Modo de carga: $Mode"
Write-Output "- Estudiantes procesados por script: $($selectedStudents.Count)"
Write-Output "- Estudiantes disponibles en catalogo: $($students.Count)"
Write-Output "- Solicitudes enviadas: $sent"
Write-Output "- Estudiantes rastreados en dashboard: $($overview.students_tracked)"
Write-Output "- Riesgo alto: $($overview.high_risk)"
Write-Output "- Riesgo medio: $($overview.medium_risk)"
Write-Output "- Riesgo bajo: $($overview.low_risk)"
Write-Output "- Filas historicas de reporte: $($report.rows.Count)"
