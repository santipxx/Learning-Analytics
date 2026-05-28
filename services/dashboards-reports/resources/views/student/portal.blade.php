<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Estudiante</title>
    <style>
        :root {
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

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-width: 320px;
            background: var(--bg);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.4;
        }

        button { font: inherit; }

        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--line);
        }

        .topbar-inner, main {
            width: min(1280px, 100%);
            margin: 0 auto;
            padding: 16px 20px;
        }

        .topbar-inner {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            align-items: center;
        }

        .brand {
            display: flex;
            gap: 12px;
            align-items: center;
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
        }

        h1, h2, h3, p { margin: 0; }
        h1 { font-size: 19px; letter-spacing: 0; }
        h2 { font-size: 16px; letter-spacing: 0; }
        h3 { font-size: 14px; letter-spacing: 0; }
        p, span, small { color: var(--muted); }

        .button {
            min-height: 38px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--text);
            border-radius: 8px;
            padding: 8px 12px;
            cursor: pointer;
            font-weight: 700;
        }

        main {
            display: grid;
            gap: 16px;
            padding-bottom: 36px;
        }

        .metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(150px, 1fr));
            gap: 12px;
        }

        .metric, .section, .alert-box {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        .metric {
            min-height: 110px;
            padding: 14px;
            display: grid;
            align-content: space-between;
            gap: 10px;
        }

        .metric label {
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .metric strong {
            font-size: 32px;
            line-height: 1;
        }

        .grid {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(300px, .8fr);
            gap: 16px;
            align-items: start;
        }

        .section-header {
            min-height: 54px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: center;
        }

        .section-body {
            padding: 16px;
        }

        .alert-box {
            padding: 14px 16px;
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 12px;
            align-items: start;
        }

        .pulse {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--amber);
            margin-top: 4px;
            animation: pulse 1.1s ease-in-out infinite;
        }

        .pulse.high { background: var(--red); }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.55); opacity: .38; }
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th, td {
            padding: 10px 12px;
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

        .recommendations {
            display: grid;
            gap: 10px;
        }

        .recommendation {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 12px;
            display: grid;
            gap: 5px;
        }

        .badge {
            display: inline-flex;
            min-height: 26px;
            border-radius: 6px;
            padding: 4px 8px;
            font-weight: 700;
            font-size: 12px;
            align-items: center;
            justify-content: center;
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

        @media (max-width: 900px) {
            .metrics, .grid {
                grid-template-columns: 1fr;
            }

            .topbar-inner {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
@php
    $latest = $portal['latest'];
    $metrics = $latest?->metrics_snapshot ?? [];
    $ai = $latest?->ai_prediction ?? [];
    $riskLevel = $latest?->risk_level ?? 'low';
    $riskScore = $latest?->risk_score ?? 0;
    $probability = isset($ai['dropout_probability']) ? round($ai['dropout_probability'] * 100) : 0;
    $patterns = collect($ai['dropout_patterns'] ?? [])->pluck('name')->take(3)->implode(' | ');
@endphp

<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <div class="brand-mark">LA</div>
            <div>
                <h1>Portal estudiante</h1>
                <p>{{ $user['external_id'] }} - {{ $user['name'] }}</p>
            </div>
        </div>
        <form method="post" action="/logout">
            @csrf
            <button class="button" type="submit">Cerrar sesion</button>
        </form>
    </div>
</header>

<main>
    @if ($portal['alert'])
        <section class="alert-box">
            <div class="pulse {{ $portal['alert']['level'] }}"></div>
            <div>
                <h2>{{ $portal['alert']['title'] }}</h2>
                <p>{{ $portal['alert']['message'] }}</p>
            </div>
        </section>
    @endif

    <section class="metrics">
        <article class="metric">
            <label>Riesgo academico</label>
            <strong><span class="badge {{ $riskLevel }}">{{ ['high' => 'Alto', 'medium' => 'Medio', 'low' => 'Bajo'][$riskLevel] ?? $riskLevel }}</span></strong>
            <small>No representa sancion ni expulsion.</small>
        </article>
        <article class="metric">
            <label>Probabilidad IA</label>
            <strong>{{ $probability }}%</strong>
            <small>Calculada con actividad academica.</small>
        </article>
        <article class="metric">
            <label>Promedio</label>
            <strong>{{ $metrics['avg_score'] ?? '-' }}</strong>
            <small>{{ $portal['course_name'] }}</small>
        </article>
        <article class="metric">
            <label>Inactividad</label>
            <strong>{{ $metrics['inactivity_days'] ?? 0 }}</strong>
            <small>dias sin actividad relevante.</small>
        </article>
    </section>

    <section class="grid">
        <section class="section">
            <div class="section-header">
                <h2>Eventos y actividad registrada</h2>
                <span>{{ $metrics['total_events'] ?? 0 }} eventos agregados</span>
            </div>
            <div class="section-body" style="padding: 0;">
                <table>
                    <thead>
                    <tr>
                        <th>Fuente</th>
                        <th>Tipo</th>
                        <th>Detalle</th>
                        <th>Indicador</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($portal['events'] as $event)
                        <tr>
                            <td>{{ $event['source'] }}</td>
                            <td>{{ $event['type'] }}</td>
                            <td>{{ $event['detail'] }}</td>
                            <td>{{ $event['value'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="section">
            <div class="section-header">
                <h2>Apoyos sugeridos</h2>
                <span>{{ $portal['teacher_name'] }}</span>
            </div>
            <div class="section-body recommendations">
                @foreach ($portal['recommendations'] as $recommendation)
                    <article class="recommendation">
                        <small>{{ $recommendation['area'] }}</small>
                        <h3>{{ $recommendation['title'] }}</h3>
                        <p>{{ $recommendation['detail'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    </section>

    <section class="section">
        <div class="section-header">
            <h2>Patrones detectados</h2>
            <span>{{ $patterns ?: 'sin patron critico' }}</span>
        </div>
        <div class="section-body">
            <p>{{ $patterns ? 'Estos patrones ayudan a orientar acompanamiento temprano.' : 'Tu actividad no muestra patrones criticos de desercion en la ultima lectura.' }}</p>
        </div>
    </section>
</main>
</body>
</html>
