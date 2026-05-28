<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso Learning Analytics</title>
    <style>
        :root {
            --bg: #f6f7f9;
            --surface: #ffffff;
            --text: #17202a;
            --muted: #607080;
            --line: #d9e0e7;
            --blue: #2364aa;
            --ink: #253044;
            --red: #b42335;
            --shadow: 0 10px 24px rgba(23, 32, 42, .08);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-width: 320px;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.4;
            display: grid;
            place-items: center;
            padding: 24px;
        }

        main {
            width: min(1040px, 100%);
            display: grid;
            grid-template-columns: minmax(260px, .8fr) minmax(300px, 1.2fr);
            gap: 18px;
            align-items: stretch;
        }

        .panel {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .intro {
            padding: 24px;
            display: grid;
            align-content: start;
            gap: 12px;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            background: var(--ink);
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 700;
        }

        h1, h2, p { margin: 0; }
        h1 { font-size: 24px; letter-spacing: 0; }
        h2 { font-size: 17px; letter-spacing: 0; }
        p, li { color: var(--muted); font-size: 14px; }
        ul { margin: 4px 0 0; padding-left: 18px; display: grid; gap: 6px; }

        .forms {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        form {
            padding: 22px;
            display: grid;
            gap: 12px;
            align-content: start;
        }

        form + form { border-left: 1px solid var(--line); }

        label {
            display: grid;
            gap: 6px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        input, select, button {
            font: inherit;
        }

        input, select {
            width: 100%;
            min-height: 40px;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 8px 10px;
            background: #fff;
            color: var(--text);
        }

        button {
            min-height: 40px;
            border: 1px solid var(--blue);
            border-radius: 8px;
            padding: 8px 12px;
            background: var(--blue);
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .hint {
            padding: 10px 12px;
            background: #eef2f6;
            border: 1px solid var(--line);
            border-radius: 8px;
            color: var(--muted);
            font-size: 13px;
        }

        .error {
            color: var(--red);
            font-size: 13px;
            font-weight: 700;
        }

        @media (max-width: 820px) {
            main, .forms {
                grid-template-columns: 1fr;
            }

            form + form {
                border-left: 0;
                border-top: 1px solid var(--line);
            }
        }
    </style>
</head>
<body>
<main>
    <section class="panel intro">
        <div class="brand-mark">LA</div>
        <h1>Learning Analytics</h1>
        <p>Acceso demo por rol para el sistema de alertas tempranas y deteccion de patrones de desercion.</p>
        <ul>
            <li>El profesor gestiona eventos, reportes y alertas.</li>
            <li>El estudiante ve su actividad, recomendaciones y acompanamiento.</li>
            <li>Todos los usuarios demo usan la clave <strong>password-demo</strong>.</li>
        </ul>
    </section>

    <section class="panel forms">
        <form method="post" action="/login">
            @csrf
            <input type="hidden" name="role" value="teacher">
            <h2>Profesor</h2>
            <label>
                Correo
                <input name="email" type="email" value="docente@unab.edu.co" autocomplete="username">
            </label>
            <label>
                Password
                <input name="password" type="password" value="password-demo" autocomplete="current-password">
            </label>
            <button type="submit">Entrar como profesor</button>
            <div class="hint">Panel con reportes, eventos academicos y alertas de estudiantes en riesgo.</div>
        </form>

        <form method="post" action="/login">
            @csrf
            <input type="hidden" name="role" value="student">
            <h2>Estudiante</h2>
            <label>
                Estudiante
                <select name="student_code">
                    @foreach ($students as $student)
                        <option value="{{ $student['code'] }}">{{ $student['code'] }} - {{ $student['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Password
                <input name="password" type="password" value="password-demo" autocomplete="current-password">
            </label>
            <button type="submit">Entrar como estudiante</button>
            <div class="hint">Prueba U001 para riesgo bajo, U002 o U005 para medio, y U006, U010 o U100 para alto.</div>
        </form>
    </section>

    @if ($errors->any())
        <section class="panel intro">
            @foreach ($errors->all() as $error)
                <div class="error">{{ $error }}</div>
            @endforeach
        </section>
    @endif
</main>
</body>
</html>
