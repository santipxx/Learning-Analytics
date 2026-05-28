<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Learning Analytics</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f6f7f9;
            --surface: #ffffff;
            --surface-2: #eef2f6;
            --text: #17202a;
            --muted: #607080;
            --line: #d9e0e7;
            --blue: #2364aa;
            --green: #20835f;
            --amber: #b36b00;
            --red: #b42335;
            --ink: #253044;
            --shadow: 0 10px 24px rgba(23, 32, 42, .08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-width: 320px;
            background: var(--bg);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.4;
        }

        button,
        input,
        select {
            font: inherit;
        }

        .app-shell {
            min-height: 100vh;
            display: grid;
            grid-template-rows: auto 1fr;
        }

        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--line);
        }

        .topbar-inner {
            max-width: 1440px;
            margin: 0 auto;
            padding: 14px 20px;
            display: grid;
            grid-template-columns: minmax(220px, 1fr) auto;
            gap: 16px;
            align-items: center;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            background: var(--ink);
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 700;
            letter-spacing: 0;
        }

        .brand h1 {
            margin: 0;
            font-size: 19px;
            font-weight: 700;
            letter-spacing: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .brand p {
            margin: 1px 0 0;
            color: var(--muted);
            font-size: 13px;
        }

        .actions {
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        .button {
            min-height: 38px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--text);
            border-radius: 8px;
            padding: 8px 12px;
            cursor: pointer;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .button.primary {
            background: var(--blue);
            border-color: var(--blue);
            color: #fff;
        }

        .button:disabled {
            cursor: wait;
            opacity: .7;
        }

        .session-pill {
            min-height: 38px;
            border: 1px solid var(--line);
            background: var(--surface-2);
            color: var(--text);
            border-radius: 8px;
            padding: 8px 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
        }

        main {
            max-width: 1440px;
            width: 100%;
            margin: 0 auto;
            padding: 18px 20px 36px;
        }

        .tabs {
            display: inline-grid;
            grid-template-columns: repeat(4, minmax(96px, 1fr));
            gap: 4px;
            background: var(--surface-2);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 4px;
            margin-bottom: 18px;
        }

        .tab {
            border: 0;
            background: transparent;
            min-height: 34px;
            border-radius: 6px;
            padding: 6px 12px;
            color: var(--muted);
            cursor: pointer;
            font-weight: 700;
        }

        .tab.active {
            background: var(--surface);
            color: var(--text);
            box-shadow: 0 1px 2px rgba(23, 32, 42, .08);
        }

        .panel {
            display: none;
        }

        .panel.active {
            display: block;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }

        .metric {
            min-height: 112px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 14px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .metric label {
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .metric strong {
            font-size: 34px;
            line-height: 1;
            letter-spacing: 0;
        }

        .metric small {
            color: var(--muted);
            font-size: 12px;
        }

        .workspace {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(340px, .85fr);
            gap: 16px;
            align-items: start;
        }

        .section {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .section-header {
            min-height: 56px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .section-header h2 {
            margin: 0;
            font-size: 16px;
            letter-spacing: 0;
        }

        .section-header span {
            color: var(--muted);
            font-size: 13px;
        }

        .section-body {
            padding: 16px;
        }

        .services {
            display: grid;
            grid-template-columns: repeat(5, minmax(120px, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }

        .filters-panel {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 16px;
            overflow: hidden;
        }

        .filters-header {
            min-height: 48px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .filters-header h2 {
            margin: 0;
            font-size: 15px;
            letter-spacing: 0;
        }

        .filters-header span {
            color: var(--muted);
            font-size: 13px;
        }

        .filters-grid {
            padding: 14px 16px;
            display: grid;
            grid-template-columns: minmax(180px, 1.2fr) repeat(5, minmax(120px, 1fr)) auto;
            gap: 10px;
            align-items: end;
        }

        .service {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 11px 12px;
            min-height: 76px;
            display: grid;
            gap: 4px;
        }

        .service strong {
            font-size: 13px;
        }

        .service span {
            font-size: 12px;
            color: var(--muted);
        }

        .dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--muted);
            display: inline-block;
            margin-right: 6px;
        }

        .dot.ok {
            background: var(--green);
        }

        .dot.offline {
            background: var(--red);
        }

        .risk-bars {
            display: grid;
            gap: 12px;
        }

        .risk-row {
            display: grid;
            grid-template-columns: 72px minmax(0, 1fr) 44px;
            gap: 10px;
            align-items: center;
            min-height: 34px;
        }

        .bar-track {
            height: 14px;
            background: var(--surface-2);
            border-radius: 6px;
            overflow: hidden;
        }

        .bar {
            height: 100%;
            width: 0%;
            transition: width .25s ease;
        }

        .bar.high {
            background: var(--red);
        }

        .bar.medium {
            background: var(--amber);
        }

        .bar.low {
            background: var(--green);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            padding: 11px 12px;
            border-bottom: 1px solid var(--line);
            text-align: left;
            vertical-align: top;
            font-size: 13px;
            word-wrap: break-word;
        }

        th {
            color: var(--muted);
            font-size: 12px;
            text-transform: uppercase;
            background: #f9fafb;
        }

        tr:last-child td {
            border-bottom: 0;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 70px;
            min-height: 26px;
            border-radius: 6px;
            padding: 4px 8px;
            font-weight: 700;
            font-size: 12px;
            border: 1px solid transparent;
        }

        .badge.high {
            color: var(--red);
            border-color: rgba(180, 35, 53, .22);
            background: rgba(180, 35, 53, .08);
        }

        .badge.medium {
            color: var(--amber);
            border-color: rgba(179, 107, 0, .24);
            background: rgba(179, 107, 0, .08);
        }

        .badge.low {
            color: var(--green);
            border-color: rgba(32, 131, 95, .2);
            background: rgba(32, 131, 95, .08);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(150px, 1fr));
            gap: 12px;
        }

        .field {
            display: grid;
            gap: 6px;
        }

        .field[hidden] {
            display: none;
        }

        .field label {
            font-weight: 700;
            font-size: 12px;
            color: var(--muted);
            text-transform: uppercase;
        }

        .field input,
        .field select {
            width: 100%;
            min-height: 40px;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 8px 10px;
            background: #fff;
            color: var(--text);
        }

        .filters-grid .field input,
        .filters-grid .field select {
            min-height: 38px;
        }

        .filter-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 14px;
            flex-wrap: wrap;
        }

        .toast {
            position: fixed;
            right: 18px;
            bottom: 18px;
            max-width: min(360px, calc(100vw - 36px));
            background: var(--ink);
            color: #fff;
            border-radius: 8px;
            padding: 12px 14px;
            box-shadow: var(--shadow);
            opacity: 0;
            transform: translateY(10px);
            pointer-events: none;
            transition: opacity .2s ease, transform .2s ease;
            z-index: 20;
            font-size: 13px;
        }

        .toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        .empty {
            padding: 24px;
            color: var(--muted);
            text-align: center;
        }

        .split {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(260px, .55fr);
            gap: 16px;
        }

        .report-list {
            display: grid;
            gap: 10px;
        }

        .report-item {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            min-height: 58px;
        }

        .report-item strong {
            display: block;
            font-size: 13px;
        }

        .report-item span {
            color: var(--muted);
            font-size: 12px;
        }

        @media (max-width: 1040px) {
            .workspace,
            .split {
                grid-template-columns: 1fr;
            }

            .metrics-grid {
                grid-template-columns: repeat(2, minmax(150px, 1fr));
            }

            .services {
                grid-template-columns: repeat(3, minmax(120px, 1fr));
            }

            .filters-grid {
                grid-template-columns: repeat(2, minmax(150px, 1fr));
            }
        }

        @media (max-width: 720px) {
            .topbar-inner {
                grid-template-columns: 1fr;
            }

            .actions {
                justify-content: flex-start;
            }

            .tabs {
                width: 100%;
                grid-template-columns: repeat(2, 1fr);
            }

            .metrics-grid,
            .services,
            .form-grid,
            .filters-grid {
                grid-template-columns: 1fr;
            }

            th,
            td {
                padding: 9px 8px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <div class="brand-mark">LA</div>
                <div>
                    <h1>Learning Analytics</h1>
                    <p>Sistema Nacional de Riesgo Academico</p>
                </div>
            </div>
            <div class="actions">
                @if (session('portal_user'))
                    <span class="session-pill">{{ session('portal_user.name') }}</span>
                @endif
                <button class="button" id="refreshButton" type="button">Actualizar</button>
                <a class="button" id="csvLink" href="/api/reports/risk.csv">CSV</a>
                <button class="button primary" data-tab-target="events" type="button">Nuevo evento</button>
                @if (session('portal_user'))
                    <form method="post" action="/logout" style="margin: 0;">
                        @csrf
                        <button class="button" type="submit">Cerrar sesion</button>
                    </form>
                @endif
            </div>
        </div>
    </header>

    <main>
        <nav class="tabs" aria-label="Vistas">
            <button class="tab active" data-tab-target="overview" type="button">Resumen</button>
            <button class="tab" data-tab-target="alerts" type="button">Alertas</button>
            <button class="tab" data-tab-target="events" type="button">Eventos</button>
            <button class="tab" data-tab-target="reports" type="button">Reportes</button>
        </nav>

        <section class="panel active" data-panel="overview">
            <div class="metrics-grid">
                <article class="metric">
                    <label>Estudiantes</label>
                    <strong id="studentsTracked">0</strong>
                    <small>monitoreados</small>
                </article>
                <article class="metric">
                    <label>Riesgo alto</label>
                    <strong id="highRisk">0</strong>
                    <small>alerta prioritaria</small>
                </article>
                <article class="metric">
                    <label>Riesgo medio</label>
                    <strong id="mediumRisk">0</strong>
                    <small>seguimiento docente</small>
                </article>
                <article class="metric">
                    <label>Promedio riesgo</label>
                    <strong id="averageRisk">0</strong>
                    <small>escala 0 a 100</small>
                </article>
            </div>

            <div class="services" id="services"></div>

            <section class="filters-panel">
                <div class="filters-header">
                    <h2>Filtros del dashboard</h2>
                    <span id="filterSummary">Sin filtros activos</span>
                </div>
                <form class="filters-grid" id="filterForm">
                    <div class="field">
                        <label for="filter_q">Buscar</label>
                        <input id="filter_q" name="q" type="search" placeholder="U010, arquitectura, desconexion">
                    </div>
                    <div class="field">
                        <label for="filter_course_id">Curso</label>
                        <select id="filter_course_id" name="course_id">
                            <option value="">Todos</option>
                            <option value="1">Programacion e IA</option>
                            <option value="2">Arquitectura de Software</option>
                            <option value="3">Learning Analytics</option>
                            <option value="4">Estructuras de Datos</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="filter_risk_level">Nivel</label>
                        <select id="filter_risk_level" name="risk_level">
                            <option value="">Todos</option>
                            <option value="high">Alto</option>
                            <option value="medium">Medio</option>
                            <option value="low">Bajo</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="filter_student_id">Estudiante</label>
                        <select id="filter_student_id" name="student_id">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="filter_min_risk_score">Min.</label>
                        <input id="filter_min_risk_score" name="min_risk_score" type="number" min="0" max="100" placeholder="0">
                    </div>
                    <div class="field">
                        <label for="filter_max_risk_score">Max.</label>
                        <input id="filter_max_risk_score" name="max_risk_score" type="number" min="0" max="100" placeholder="100">
                    </div>
                    <div class="filter-actions">
                        <button class="button primary" type="submit">Filtrar</button>
                        <button class="button" id="clearFilters" type="button">Limpiar</button>
                    </div>
                </form>
            </section>

            <div class="workspace">
                <section class="section">
                    <div class="section-header">
                        <h2>Alertas recientes</h2>
                        <span id="snapshotCount">0 registros</span>
                    </div>
                    <div class="section-body" style="padding: 0;">
                        <table>
                            <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Curso</th>
                                <th>Nivel</th>
                                <th>Puntaje</th>
                                <th>Prob. IA</th>
                                <th>Patrones</th>
                                <th>Factores</th>
                            </tr>
                            </thead>
                            <tbody id="snapshotRows"></tbody>
                        </table>
                    </div>
                </section>

                <section class="section">
                    <div class="section-header">
                        <h2>Riesgo por nivel</h2>
                        <span>ultima lectura</span>
                    </div>
                    <div class="section-body">
                        <div class="risk-bars">
                            <div class="risk-row">
                                <strong>Alto</strong>
                                <div class="bar-track"><div class="bar high" id="barHigh"></div></div>
                                <span id="barHighValue">0</span>
                            </div>
                            <div class="risk-row">
                                <strong>Medio</strong>
                                <div class="bar-track"><div class="bar medium" id="barMedium"></div></div>
                                <span id="barMediumValue">0</span>
                            </div>
                            <div class="risk-row">
                                <strong>Bajo</strong>
                                <div class="bar-track"><div class="bar low" id="barLow"></div></div>
                                <span id="barLowValue">0</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </section>

        <section class="panel" data-panel="alerts">
            <section class="section">
                <div class="section-header">
                    <h2>Seguimiento de alertas</h2>
                    <span id="alertsUpdated">sin datos</span>
                </div>
                <div class="section-body" style="padding: 0;">
                    <table>
                        <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Curso</th>
                            <th>Estado</th>
                            <th>Mensaje</th>
                            <th>Fecha</th>
                        </tr>
                        </thead>
                        <tbody id="alertRows"></tbody>
                    </table>
                </div>
            </section>
        </section>

        <section class="panel" data-panel="events">
            <section class="section">
                <div class="section-header">
                    <h2>Evento academico</h2>
                    <span id="eventStatus">listo</span>
                </div>
                <div class="section-body">
                    <form id="eventForm">
                        <div class="form-grid">
                            <div class="field">
                                <label for="source">Fuente</label>
                                <select id="source" name="source">
                                    <option value="tema">TEMA (LMS)</option>
                                    <option value="pair-programming">Sistema Pair Programming</option>
                                    <option value="autograder">Evaluador automatico</option>
                                    <option value="code-repository">Repositorio de codigo</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="event_type">Tipo</label>
                                <select id="event_type" name="event_type">
                                    <option value="grade">Calificacion</option>
                                    <option value="login">Acceso LMS</option>
                                    <option value="late_submission">Entrega tardia</option>
                                    <option value="commit">Commit</option>
                                    <option value="pair_session">Sesion colaborativa</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="student_code">Estudiante</label>
                                <select id="student_code" name="student_code"></select>
                            </div>
                            <div class="field">
                                <label for="institution_code">Institucion</label>
                                <select id="institution_code" name="institution_code">
                                    <option value="UNAB">UNAB</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="course_code">Curso</label>
                                <select id="course_code" name="course_code">
                                    <option value="PROG-IA-01">PROG-IA-01 - Programacion e IA</option>
                                    <option value="ARQ-SW-01">ARQ-SW-01 - Arquitectura de Software</option>
                                    <option value="LA-01">LA-01 - Learning Analytics</option>
                                    <option value="ED-01">ED-01 - Estructuras de Datos</option>
                                </select>
                            </div>
                            <div class="field" id="scoreField">
                                <label for="score" id="scoreLabel">Nota obtenida</label>
                                <input id="score" name="score" type="number" min="0" max="100" value="42">
                            </div>
                            <div class="field" id="maxScoreField">
                                <label for="max_score" id="maxScoreLabel">Nota maxima</label>
                                <input id="max_score" name="max_score" type="number" min="1" max="1000" value="100">
                            </div>
                            <div class="field" id="durationField">
                                <label for="duration_minutes" id="durationLabel">Minutos de actividad</label>
                                <input id="duration_minutes" name="duration_minutes" type="number" min="0" value="30">
                            </div>
                            <div class="field" id="lateField">
                                <label for="late_minutes">Minutos tarde</label>
                                <input id="late_minutes" name="late_minutes" type="number" min="0" value="0">
                            </div>
                            <div class="field" id="commitField" hidden>
                                <label for="commit_count">Commits realizados</label>
                                <input id="commit_count" name="commit_count" type="number" min="1" value="1">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button" type="reset">Restablecer</button>
                            <button class="button primary" id="submitEvent" type="submit">Enviar evento</button>
                        </div>
                    </form>
                </div>
            </section>
        </section>

        <section class="panel" data-panel="reports">
            <div class="split">
                <section class="section">
                    <div class="section-header">
                        <h2>Reporte de riesgo</h2>
                        <span id="reportRowsCount">0 filas</span>
                    </div>
                    <div class="section-body" style="padding: 0;">
                        <table>
                            <thead>
                            <tr>
                                <th>Institucion</th>
                                <th>Curso</th>
                                <th>Estudiante</th>
                                <th>Nivel</th>
                                <th>Prob. IA</th>
                                <th>Patrones</th>
                                <th>Promedio</th>
                                <th>Inactividad</th>
                            </tr>
                            </thead>
                            <tbody id="reportRows"></tbody>
                        </table>
                    </div>
                </section>

                <section class="section">
                    <div class="section-header">
                        <h2>Exportables</h2>
                        <span>MS-05</span>
                    </div>
                    <div class="section-body">
                        <div class="report-list">
                            <div class="report-item">
                                <div>
                                    <strong>Riesgo academico</strong>
                                    <span>JSON institucional</span>
                                </div>
                                <a class="button" href="/api/reports/risk" target="_blank" rel="noreferrer">JSON</a>
                            </div>
                            <div class="report-item">
                                <div>
                                    <strong>Riesgo academico</strong>
                                    <span>Archivo CSV</span>
                                </div>
                                <a class="button primary" href="/api/reports/risk.csv">CSV</a>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </section>
    </main>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
    const state = {
        overview: null,
        report: null,
        filters: {},
    };

    const $ = (selector) => document.querySelector(selector);
    const $$ = (selector) => Array.from(document.querySelectorAll(selector));

    const sourceEvents = {
        tema: ['grade', 'login', 'late_submission'],
        'pair-programming': ['pair_session'],
        autograder: ['grade'],
        'code-repository': ['commit'],
    };

    const eventLabels = {
        grade: 'Calificacion',
        login: 'Acceso LMS',
        late_submission: 'Entrega tardia',
        commit: 'Commit',
        pair_session: 'Sesion colaborativa',
    };

    const courseNames = {
        1: 'Programacion e IA',
        2: 'Arquitectura de Software',
        3: 'Learning Analytics',
        4: 'Estructuras de Datos',
    };

    const firstStudentNames = {
        1: 'Ana Perez',
        2: 'Carlos Rojas',
        3: 'Laura Gomez',
        4: 'Miguel Torres',
        5: 'Sofia Martinez',
        6: 'Daniel Castillo',
        7: 'Valentina Suarez',
        8: 'Juan Medina',
        9: 'Camila Herrera',
        10: 'Andres Vargas',
        11: 'Mariana Ortiz',
        12: 'Felipe Moreno',
        13: 'Natalia Ruiz',
        14: 'Diego Ramirez',
        15: 'Paula Sanchez',
        16: 'Nicolas Castro',
        17: 'Gabriela Leon',
        18: 'Sebastian Vega',
        19: 'Isabella Torres',
        20: 'Tomas Pineda',
    };

    const generatedNames = ['Alejandro', 'Luciana', 'Samuel', 'Daniela', 'Martin', 'Juliana', 'Esteban', 'Manuela', 'Mateo', 'Sara'];
    const generatedSurnames = ['Acosta', 'Baron', 'Caceres', 'Duarte', 'Espinosa', 'Franco', 'Galvis', 'Hernandez', 'Ibarra', 'Jaimes'];
    const demoStudents = Array.from({ length: 100 }, (_, index) => {
        const id = index + 1;
        const fallbackName = `${generatedNames[index % generatedNames.length]} ${generatedSurnames[Math.floor(index / generatedNames.length) % generatedSurnames.length]}`;

        return {
            id,
            code: `U${String(id).padStart(3, '0')}`,
            name: firstStudentNames[id] || fallbackName,
        };
    });

    const studentNames = Object.fromEntries(demoStudents.map((student) => [student.id, student.name]));

    function showToast(message) {
        const toast = $('#toast');
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(showToast.timer);
        showToast.timer = setTimeout(() => toast.classList.remove('show'), 2600);
    }

    function number(value) {
        return Number(value || 0).toLocaleString('es-CO');
    }

    function levelLabel(level) {
        return ({ high: 'Alto', medium: 'Medio', low: 'Bajo' })[level] || level;
    }

    function levelClass(level) {
        return ['high', 'medium', 'low'].includes(level) ? level : 'low';
    }

    function studentCode(id) {
        return `U${String(Number(id || 0)).padStart(3, '0')}`;
    }

    function studentLabel(id) {
        const numericId = Number(id || 0);
        const code = studentCode(numericId);
        const name = studentNames[numericId];

        return name ? `${code} - ${name}` : code;
    }

    function hydrateStudentOptions() {
        $('#student_code').innerHTML = demoStudents
            .map((student) => `<option value="${student.code}">${student.code} - ${student.name}</option>`)
            .join('');

        $('#filter_student_id').innerHTML = '<option value="">Todos</option>' + demoStudents
            .map((student) => `<option value="${student.id}">${student.code} - ${student.name}</option>`)
            .join('');
    }

    function courseLabel(id) {
        return courseNames[Number(id)] || `Curso ${id}`;
    }

    function aiProbability(ai) {
        if (!ai || ai.dropout_probability === null || ai.dropout_probability === undefined) {
            return '-';
        }

        return `${Math.round(Number(ai.dropout_probability) * 100)}%`;
    }

    function patternLabel(ai) {
        const patterns = ai?.dropout_patterns || [];

        if (!patterns.length) {
            return 'Sin patron critico';
        }

        return patterns
            .slice(0, 2)
            .map((pattern) => pattern.name || pattern.code)
            .join(' | ');
    }

    function readFilters() {
        const formData = new FormData($('#filterForm'));
        const filters = {};

        for (const [key, value] of formData.entries()) {
            const normalized = String(value ?? '').trim();

            if (normalized !== '') {
                filters[key] = normalized;
            }
        }

        return filters;
    }

    function filterQueryString() {
        const filters = readFilters();
        const min = Number(filters.min_risk_score ?? 0);
        const max = Number(filters.max_risk_score ?? 100);

        if (filters.min_risk_score && filters.max_risk_score && min > max) {
            throw new Error('El puntaje minimo no puede ser mayor que el maximo');
        }

        state.filters = filters;
        const params = new URLSearchParams(filters);
        const query = params.toString();

        return query ? `?${query}` : '';
    }

    function updateFilterSummary() {
        const filters = state.filters || {};
        const labels = [];

        if (filters.q) {
            labels.push(`Busqueda: ${filters.q}`);
        }

        if (filters.course_id) {
            labels.push(`Curso: ${courseLabel(filters.course_id)}`);
        }

        if (filters.risk_level) {
            labels.push(`Nivel: ${levelLabel(filters.risk_level)}`);
        }

        if (filters.student_id) {
            labels.push(`Estudiante: ${studentLabel(filters.student_id)}`);
        }

        if (filters.min_risk_score || filters.max_risk_score) {
            labels.push(`Puntaje: ${filters.min_risk_score || 0}-${filters.max_risk_score || 100}`);
        }

        $('#filterSummary').textContent = labels.length ? labels.join(' | ') : 'Sin filtros activos';
    }

    function updateEventOptions() {
        const source = $('#source').value;
        const allowed = sourceEvents[source] || [];

        $('#event_type').innerHTML = allowed.length
            ? allowed.map((event) => `<option value="${event}">${eventLabels[event]}</option>`).join('')
            : '<option value="">No aplica</option>';

        $('#event_type').disabled = allowed.length === 0;
        $('#submitEvent').disabled = allowed.length === 0;
        updateEventFields();
    }

    function updateEventFields() {
        const type = $('#event_type').value;
        const showScore = ['grade', 'late_submission'].includes(type);
        const showDuration = ['login', 'pair_session'].includes(type);
        const showLate = type === 'late_submission';
        const showCommit = type === 'commit';

        $('#scoreField').hidden = !showScore;
        $('#maxScoreField').hidden = !showScore;
        $('#durationField').hidden = !showDuration;
        $('#lateField').hidden = !showLate;
        $('#commitField').hidden = !showCommit;

        $('#scoreLabel').textContent = type === 'late_submission' ? 'Nota de la entrega' : 'Nota obtenida';
        $('#maxScoreLabel').textContent = 'Nota maxima';
        $('#durationLabel').textContent = type === 'pair_session' ? 'Minutos en sesion' : 'Minutos conectado al LMS';
    }

    function setTab(name) {
        $$('.tab').forEach((tab) => tab.classList.toggle('active', tab.dataset.tabTarget === name));
        $$('[data-panel]').forEach((panel) => panel.classList.toggle('active', panel.dataset.panel === name));
    }

    function renderServices(data) {
        const services = data.services || [];
        $('#services').innerHTML = services.map((service) => `
            <article class="service">
                <strong><span class="dot ${service.online ? 'ok' : 'offline'}"></span>${service.code}</strong>
                <span>${service.name}</span>
                <span>${service.status}</span>
            </article>
        `).join('');
    }

    function renderOverview(data) {
        state.overview = data;
        const total = Math.max(1, Number(data.students_tracked || 0));
        const snapshots = data.recent_snapshots || [];

        $('#studentsTracked').textContent = number(data.students_tracked);
        $('#highRisk').textContent = number(data.high_risk);
        $('#mediumRisk').textContent = number(data.medium_risk);
        $('#averageRisk').textContent = number(data.average_risk_score);
        $('#snapshotCount').textContent = `${snapshots.length} registros`;

        $('#barHigh').style.width = `${Math.min(100, (data.high_risk || 0) * 100 / total)}%`;
        $('#barMedium').style.width = `${Math.min(100, (data.medium_risk || 0) * 100 / total)}%`;
        $('#barLow').style.width = `${Math.min(100, (data.low_risk || 0) * 100 / total)}%`;
        $('#barHighValue').textContent = number(data.high_risk);
        $('#barMediumValue').textContent = number(data.medium_risk);
        $('#barLowValue').textContent = number(data.low_risk);

        const rows = snapshots.map((snapshot) => `
            <tr>
                <td>${studentLabel(snapshot.student_id)}</td>
                <td>${courseLabel(snapshot.course_id)}</td>
                <td><span class="badge ${levelClass(snapshot.risk_level)}">${levelLabel(snapshot.risk_level)}</span></td>
                <td>${number(snapshot.risk_score)}</td>
                <td>${aiProbability(snapshot.ai_prediction)}</td>
                <td>${patternLabel(snapshot.ai_prediction)}</td>
                <td>${(snapshot.factors || []).join(' | ') || 'Sin factores'}</td>
            </tr>
        `).join('');

        $('#snapshotRows').innerHTML = rows || `<tr><td colspan="7"><div class="empty">Sin snapshots</div></td></tr>`;

        const alertRows = snapshots
            .filter((snapshot) => snapshot.alert)
            .map((snapshot) => `
                <tr>
                    <td>${studentLabel(snapshot.student_id)}</td>
                    <td>${courseLabel(snapshot.course_id)}</td>
                    <td><span class="badge ${levelClass(snapshot.risk_level)}">${snapshot.alert.status || 'open'}</span></td>
                    <td>${snapshot.alert.message || 'Alerta temprana'}</td>
                    <td>${new Date(snapshot.created_at).toLocaleString('es-CO')}</td>
                </tr>
            `).join('');

        $('#alertRows').innerHTML = alertRows || `<tr><td colspan="5"><div class="empty">Sin alertas</div></td></tr>`;
        $('#alertsUpdated').textContent = snapshots[0] ? new Date(snapshots[0].created_at).toLocaleString('es-CO') : 'sin datos';
    }

    function renderReport(data) {
        const rows = data.rows || [];
        state.report = rows;
        $('#reportRowsCount').textContent = `${rows.length} filas`;
        $('#reportRows').innerHTML = rows.map((row) => `
            <tr>
                <td>${Number(row.institution_id) === 1 ? 'UNAB' : row.institution_id}</td>
                <td>${courseLabel(row.course_id)}</td>
                <td>${studentLabel(row.student_id)}</td>
                <td><span class="badge ${levelClass(row.risk_level)}">${levelLabel(row.risk_level)}</span></td>
                <td>${row.dropout_probability ? `${Math.round(Number(row.dropout_probability) * 100)}%` : '-'}</td>
                <td>${row.dropout_patterns || 'Sin patron critico'}</td>
                <td>${row.avg_score ?? '-'}</td>
                <td>${row.inactivity_days ?? '-'}</td>
            </tr>
        `).join('') || `<tr><td colspan="8"><div class="empty">Sin reporte</div></td></tr>`;
    }

    async function loadJson(url, options = {}) {
        const response = await fetch(url, {
            headers: { Accept: 'application/json', ...(options.headers || {}) },
            ...options,
        });
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.message || `HTTP ${response.status}`);
        }
        return data;
    }

    async function refreshAll() {
        $('#refreshButton').disabled = true;
        try {
            const query = filterQueryString();
            $('#csvLink').href = `/api/reports/risk.csv${query}`;

            const [services, overview, report] = await Promise.all([
                loadJson('/api/frontend/services-health'),
                loadJson(`/api/dashboard/overview${query}`),
                loadJson(`/api/reports/risk${query}`),
            ]);
            renderServices(services);
            renderOverview(overview);
            renderReport(report);
            updateFilterSummary();
        } catch (error) {
            showToast(error.message);
        } finally {
            $('#refreshButton').disabled = false;
        }
    }

    async function submitEvent(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const payload = Object.fromEntries(new FormData(form).entries());
        ['score', 'max_score', 'duration_minutes', 'late_minutes', 'commit_count']
            .forEach((key) => payload[key] = Number(payload[key]));

        if (!payload.event_type) {
            showToast('La fuente seleccionada no tiene tipos de evento disponibles');
            return;
        }

        $('#submitEvent').disabled = true;
        $('#eventStatus').textContent = 'enviando';
        try {
            await loadJson('/api/frontend/events', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            $('#eventStatus').textContent = 'enviado';
            showToast('Evento procesado');
            await refreshAll();
            setTab('overview');
        } catch (error) {
            $('#eventStatus').textContent = 'error';
            showToast(error.message);
        } finally {
            $('#submitEvent').disabled = $('#event_type').disabled;
        }
    }

    $$('.tab, [data-tab-target].button').forEach((control) => {
        control.addEventListener('click', () => setTab(control.dataset.tabTarget));
    });
    $('#refreshButton').addEventListener('click', refreshAll);
    $('#filterForm').addEventListener('submit', (event) => {
        event.preventDefault();
        refreshAll();
    });
    $('#clearFilters').addEventListener('click', () => {
        $('#filterForm').reset();
        refreshAll();
    });
    ['filter_course_id', 'filter_risk_level', 'filter_student_id'].forEach((id) => {
        $(`#${id}`).addEventListener('change', refreshAll);
    });
    $('#eventForm').addEventListener('submit', submitEvent);
    $('#source').addEventListener('change', updateEventOptions);
    $('#event_type').addEventListener('change', updateEventFields);

    hydrateStudentOptions();
    updateEventOptions();
    refreshAll();
    setInterval(refreshAll, 30000);
</script>
</body>
</html>
