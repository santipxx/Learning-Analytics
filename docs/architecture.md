# Arquitectura del Proyecto 2

Este repositorio implementa la primera fase funcional del diseno C4: cinco APIs Laravel independientes, persistencia por servicio y comunicacion orientada a eventos mediante HTTP asincronizable/outbox.

## Mapeo C4

### Nivel 1: contexto

Actores y sistemas externos:

- Estudiantes, docentes, coordinadores e instituciones.
- Ministerio de Educacion como consumidor de reportes agregados.
- LMS, evaluadores automaticos, repositorios de codigo y sistemas de pair programming como fuentes de eventos.

### Nivel 2: contenedores

- API Gateway Nginx: expone rutas `/api/ms01` a `/api/ms05`.
- MS-01 Usuarios e Instituciones: identidad academica y token API con Sanctum.
- MS-02 Captura e Integracion LMS: entrada de eventos, normalizacion y outbox.
- MS-03 Telemetria Academica: metricas agregadas por estudiante/curso.
- MS-04 Riesgo y Alertas: motor de IA predictiva con regresion logistica base.
- MS-05 Dashboards y Reportes: snapshots, overview y reportes CSV/JSON con probabilidad predictiva.
- PostgreSQL por servicio en Docker; SQLite por defecto para demo local.
- Redis queda disponible para evolucionar colas/Horizon.

### Nivel 3: componentes Laravel

Cada microservicio sigue la estructura: `routes/api.php`, controladores HTTP, modelos Eloquent, servicios de dominio y migraciones propias.

## Patrones aplicados

| Patron | Implementacion |
| --- | --- |
| API Gateway | `gateway/nginx.conf` enruta hacia los cinco servicios |
| Database per Service | Cinco bases PostgreSQL en Docker y SQLite separado en local |
| Event-Driven Architecture | MS-02 publica eventos normalizados hacia MS-03; MS-03 hacia MS-04; MS-04 hacia MS-05 |
| Outbox | MS-02 conserva eventos pendientes si falla telemetria |
| CQRS basico | MS-05 separa snapshots/reportes del flujo transaccional |
| Circuit breaker basico | Publicadores HTTP retornan estado `pending` o `failed` sin romper el flujo principal |
| Token API | MS-01 usa Laravel Sanctum para registro/login y `/api/auth/me` |
| IA predictiva explicable | MS-04 calcula probabilidad, nivel, confianza, factores, contribuciones y patrones de desercion |

## IA predictiva en MS-04

El componente predictivo esta implementado en `services/risk-alerts/app/Services/RiskEngine.php`. Es un modelo base de regresion logistica preparado para evolucionar despues a un modelo entrenado con historico real.

### Variables usadas

- `low_grade`: castiga promedios academicos por debajo de 70.
- `inactivity`: mide dias sin actividad academica.
- `late_ratio`: proporcion de entregas tardias.
- `low_access`: baja frecuencia de acceso a LMS/TEMA.
- `repository_gap`: ausencia de commits o actividad de codigo.
- `collaboration_gap`: ausencia de sesiones Pair Programming.
- `sparse_history`: pocos eventos disponibles para predecir.

### Salidas del modelo

- `dropout_probability`: probabilidad estimada de riesgo academico/desercion.
- `risk_score`: probabilidad convertida a escala 0-100.
- `risk_level`: bajo, medio o alto segun umbrales `0.40` y `0.70`.
- `confidence`: confianza calculada por volumen de senales.
- `factors`: explicacion textual para docentes/coordinadores.
- `dropout_patterns`: patrones detectados como desconexion sostenida, entregas tardias recurrentes o deterioro academico con inactividad.
- `prediction_features` y `model_contributions`: trazabilidad tecnica del calculo.

MS-04 publica estas salidas hacia MS-05 dentro de `ai_prediction`, para que el dashboard y los reportes muestren la probabilidad IA junto con las alertas.

## Endpoints principales

### MS-01 Usuarios e Instituciones

- `GET /api/health`
- `POST /api/auth/register`
- `POST /api/auth/login`
- `GET /api/auth/me`
- `POST /api/demo/seed`
- `GET /api/catalog`
- `POST /api/institutions`
- `POST /api/programs`
- `POST /api/courses`
- `POST /api/students`
- `POST /api/enrollments`

### MS-02 Captura LMS

- `GET /api/health`
- `POST /api/events`
- `GET /api/events`
- `POST /api/events/replay-pending`

### MS-03 Telemetria

- `GET /api/health`
- `POST /api/telemetry/events`
- `GET /api/telemetry/metrics`
- `GET /api/telemetry/summary`
- `GET /api/telemetry/students/{studentId}`

### MS-04 Riesgo y Alertas

- `GET /api/health`
- `GET /api/risk/model`
- `POST /api/risk/evaluate`
- `GET /api/risk/predictions`
- `GET /api/alerts`
- `PATCH /api/alerts/{alert}/resolve`

### MS-05 Dashboards y Reportes

- `GET /api/health`
- `POST /api/dashboard/snapshots`
- `GET /api/dashboard/overview`
- `GET /api/dashboard/students/{studentId}`
- `GET /api/reports/risk`
- `GET /api/reports/risk.csv`

## Prueba del mono

| Experimento | Resultado esperado |
| --- | --- |
| Detener MS-03 | MS-02 guarda eventos en `outbox_events` y permite replay |
| Detener MS-04 | MS-03 procesa metricas pero marca publicacion de riesgo como `failed` |
| Detener MS-05 | MS-04 conserva predicciones/alertas y reporta fallo de publicacion al dashboard |
| Acceder sin token a `/api/auth/me` | MS-01 responde no autorizado |
| Duplicar un evento con el mismo UUID en MS-03 | MS-03 ignora duplicados |

## Siguiente fase recomendada

- Sustituir HTTP directo por Kafka/Redpanda para eventos masivos.
- Agregar Laravel Horizon y workers reales para colas.
- Entrenar un modelo predictivo externo con historico real y conectarlo a MS-04.
- Ampliar la interfaz Blade de MS-05 con filtros por institucion, curso y periodo.
- Agregar autenticacion de gateway entre servicios.
