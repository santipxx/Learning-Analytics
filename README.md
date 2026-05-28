# Proyecto 2 - Learning Analytics con Microservicios Laravel

Base funcional para el **Sistema Nacional de Learning Analytics para Prediccion de Riesgo Academico en Educacion Tecnologica**, construida desde el diseno C4 del documento del proyecto.

## Microservicios

| Codigo | Servicio | Puerto local | Responsabilidad |
| --- | --- | ---: | --- |
| MS-01 | `services/users-institutions` | 18101 | Usuarios, instituciones, programas, cursos, estudiantes, enrollments y tokens Sanctum |
| MS-02 | `services/lms-integration` | 18102 | Captura webhooks/eventos LMS, normaliza y publica a telemetria con outbox |
| MS-03 | `services/academic-telemetry` | 18103 | Procesa eventos, deduplica por UUID y calcula metricas academicas |
| MS-04 | `services/risk-alerts` | 18104 | Ejecuta IA predictiva de riesgo bajo/medio/alto y genera alertas tempranas |
| MS-05 | `services/dashboards-reports` | 18105 | Recibe snapshots, entrega dashboards JSON y reportes CSV/JSON con probabilidad IA |

El gateway Docker queda en `http://127.0.0.1:18100`. Se usaron puertos altos para no chocar con `80`, `3306`, `5432`, `6379`, `8001-8005` u otros proyectos.

## Arranque local con XAMPP/PHP

Desde `C:\Users\santi\Documents\Arquitectura Proyecto`:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\migrate-local.ps1
.\scripts\start-local.cmd
powershell -ExecutionPolicy Bypass -File .\scripts\smoke-test.ps1
```

Frontend principal:

```text
http://127.0.0.1:18105/
```

Desde esa pantalla entras por rol:

- Profesor: `docente@unab.edu.co` / `password-demo`.
- Estudiante: selector `U001` a `U100` / `password-demo`.

Rutas principales:

| Ruta | Uso |
| --- | --- |
| `http://127.0.0.1:18105/login` | Login por rol |
| `http://127.0.0.1:18105/teacher` | Panel docente con reportes, eventos y alertas |
| `http://127.0.0.1:18105/student` | Portal del estudiante autenticado |

En el panel docente puedes revisar indicadores, salud de microservicios, alertas, reportes y enviar eventos academicos de prueba.
Tambien puedes filtrar el dashboard por busqueda, curso, nivel de riesgo, estudiante y rango de puntaje; esos filtros se aplican al resumen, alertas, reporte JSON y exportacion CSV.
En el portal del estudiante se muestran sus eventos agregados, su estado academico y recomendaciones de acompanamiento. Si hay alerta, aparece como una senal visual de apoyo, no como sancion o expulsion.

Para cargar un escenario mas completo con 100 estudiantes y perfiles variados de riesgo:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\seed-demo-data.ps1
```

Por defecto el script usa el modo rapido `risk`: envia perfiles academicos agregados al MS-04 para poblar la IA predictiva y el dashboard. Para demostrar el recorrido completo por eventos en un rango pequeno, puedes usar:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\seed-demo-data.ps1 -Mode events -FromStudentId 1 -ToStudentId 10
```

El formulario de eventos simula las fuentes externas pedidas en el Proyecto 2:

- `TEMA (LMS)`: accesos, calificaciones y entregas tardias.
- `Sistema Pair Programming`: sesiones colaborativas.
- `Evaluador automatico`: resultados de evaluacion.
- `Repositorio de codigo`: commits.

Para detener los servicios:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\stop-local.ps1
```

Si el `.cmd` no abre los servidores en tu terminal, ejecuta los cinco `php artisan serve` manualmente dentro de cada carpeta de `services`, usando los puertos de la tabla.

## Arranque con Docker

```powershell
docker compose up --build
```

Docker levanta PostgreSQL separado por servicio, Redis y Nginx como API Gateway:

| Ruta gateway | Destino |
| --- | --- |
| `http://127.0.0.1:18100/api/ms01/health` | MS-01 |
| `http://127.0.0.1:18100/api/ms02/health` | MS-02 |
| `http://127.0.0.1:18100/api/ms03/health` | MS-03 |
| `http://127.0.0.1:18100/api/ms04/health` | MS-04 |
| `http://127.0.0.1:18100/api/ms05/health` | MS-05 |

## Flujo principal probado

1. MS-02 recibe un evento academico desde TEMA/LMS, Pair Programming, evaluador automatico o repositorio de codigo.
2. MS-02 normaliza el evento a un formato comun.
3. MS-03 calcula metricas del estudiante.
4. MS-04 ejecuta el modelo predictivo y estima probabilidad de riesgo academico.
5. MS-04 crea alerta temprana si el riesgo es medio o alto.
6. MS-05 guarda un snapshot consultable en dashboard/reporte.

Ejemplo:

```powershell
$event = @{
  source = "tema"
  event_type = "grade"
  institution_id = 1
  course_id = 1
  student_id = 1
  payload = @{ score = 42; max_score = 100 }
} | ConvertTo-Json -Depth 8

Invoke-RestMethod -Method Post -Uri "http://127.0.0.1:18102/api/events" -ContentType "application/json" -Body $event
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18105/api/dashboard/overview"
```

## IA predictiva

La prediccion vive en el microservicio **MS-04 Riesgo y Alertas**. Por ahora usa un modelo base de regresion logistica implementado en Laravel, suficiente para demostrar el requisito de prediccion sin depender todavia de Python, notebooks o servicios externos.

Entradas principales del modelo:

- Promedio academico (`avg_score`).
- Dias de inactividad (`inactivity_days`).
- Proporcion de entregas tardias.
- Frecuencia de acceso LMS/TEMA.
- Actividad en repositorios de codigo.
- Sesiones de Pair Programming.
- Cantidad de historial disponible.

Salidas principales:

- `dropout_probability`: probabilidad estimada entre `0` y `1`.
- `risk_score`: puntaje de riesgo entre `0` y `100`.
- `risk_level`: `low`, `medium` o `high`.
- `confidence`: confianza del calculo segun cantidad de senales disponibles.
- `factors`: explicaciones de por que el estudiante quedo en ese nivel.
- `dropout_patterns`: patrones detectados como desconexion sostenida, deterioro academico con inactividad o entregas tardias recurrentes.

Endpoint del modelo:

```powershell
Invoke-RestMethod -Method Get -Uri "http://127.0.0.1:18104/api/risk/model"
```

## Verificacion

Se ejecutaron pruebas en los cinco servicios:

```powershell
C:\xampp\php\php.exe artisan test
```

Resultado: los 5 microservicios pasaron sus pruebas de salud y flujo basico.
