<?php

namespace App\Http\Controllers;

use App\Models\DashboardSnapshot;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function loginForm(): View|RedirectResponse
    {
        $user = session('portal_user');

        if (($user['role'] ?? null) === 'teacher') {
            return redirect('/teacher');
        }

        if (($user['role'] ?? null) === 'student') {
            return redirect('/student');
        }

        return view('auth.login', [
            'students' => $this->demoStudents(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:teacher,student'],
            'email' => ['nullable', 'email'],
            'student_code' => ['nullable', 'regex:/^U\d{3}$/'],
            'password' => ['required', 'string'],
        ]);

        $email = $data['role'] === 'student'
            ? strtolower((string) $data['student_code']).'@unab.edu.co'
            : (string) $data['email'];

        if ($email === '@unab.edu.co' || $email === '') {
            return back()->withErrors(['email' => 'Selecciona un usuario valido.'])->withInput();
        }

        $usersUrl = rtrim(env('USERS_SERVICE_URL', 'http://127.0.0.1:18101'), '/');

        try {
            $response = Http::timeout(5)->post($usersUrl.'/api/auth/login', [
                'email' => $email,
                'password' => $data['password'],
            ]);
        } catch (ConnectionException $exception) {
            return back()->withErrors(['email' => 'MS-01 no respondio para validar el login.'])->withInput();
        }

        if (! $response->successful()) {
            return back()->withErrors(['email' => 'Credenciales invalidas o usuario no disponible.'])->withInput();
        }

        $payload = $response->json();
        $user = $payload['user'] ?? [];

        if (($user['role'] ?? null) !== $data['role']) {
            return back()->withErrors(['role' => 'El usuario no corresponde al tipo de acceso seleccionado.'])->withInput();
        }

        $externalId = $user['external_id'] ?? $data['student_code'] ?? null;

        session([
            'portal_user' => [
                'id' => $user['id'] ?? null,
                'name' => $user['name'] ?? $email,
                'email' => $user['email'] ?? $email,
                'role' => $user['role'],
                'external_id' => $externalId,
                'academic_student_id' => $externalId ? (int) substr((string) $externalId, 1) : null,
                'token' => $payload['token'] ?? null,
            ],
        ]);

        return redirect($data['role'] === 'student' ? '/student' : '/teacher');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('portal_user');
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function teacher(): View|RedirectResponse
    {
        $user = session('portal_user');

        if (($user['role'] ?? null) !== 'teacher') {
            return redirect('/login');
        }

        return view('dashboard', [
            'portalTitle' => 'Panel docente',
        ]);
    }

    public function student(): View|RedirectResponse
    {
        $user = session('portal_user');

        if (($user['role'] ?? null) !== 'student') {
            return redirect('/login');
        }

        $studentId = (int) ($user['academic_student_id'] ?? 0);

        return view('student.portal', [
            'user' => $user,
            'portal' => $this->studentPortalData($studentId),
        ]);
    }

    private function studentPortalData(int $studentId): array
    {
        $latest = DashboardSnapshot::where('student_id', $studentId)->latest()->first();
        $history = DashboardSnapshot::where('student_id', $studentId)->latest()->limit(12)->get();
        $metrics = $latest?->metrics_snapshot ?? [];
        $ai = $latest?->ai_prediction ?? [];

        return [
            'latest' => $latest,
            'history' => $history,
            'events' => $this->eventSummary($metrics),
            'alert' => $this->studentAlert($latest),
            'recommendations' => $this->recommendations($latest, $metrics, $ai),
            'course_name' => $this->courseName((int) ($latest?->course_id ?? 0)),
            'teacher_name' => $this->teacherName((int) ($latest?->course_id ?? 0)),
        ];
    }

    private function eventSummary(array $metrics): array
    {
        return [
            ['source' => 'TEMA', 'type' => 'Calificaciones', 'detail' => (int) ($metrics['graded_count'] ?? 0).' notas registradas', 'value' => 'Promedio '.($metrics['avg_score'] ?? '-').'%'],
            ['source' => 'TEMA', 'type' => 'Accesos', 'detail' => (int) ($metrics['access_count'] ?? 0).' ingresos a la plataforma', 'value' => (int) ($metrics['inactivity_days'] ?? 0).' dias inactivo'],
            ['source' => 'TEMA', 'type' => 'Entregas tardias', 'detail' => (int) ($metrics['late_submission_count'] ?? 0).' entregas fuera de tiempo', 'value' => (int) ($metrics['submission_count'] ?? 0).' entregas totales'],
            ['source' => 'Repositorio', 'type' => 'Commits', 'detail' => (int) ($metrics['repository_commit_count'] ?? 0).' commits registrados', 'value' => 'Git/GitHub'],
            ['source' => 'Pair Programming', 'type' => 'Sesiones colaborativas', 'detail' => (int) ($metrics['pair_session_count'] ?? 0).' sesiones', 'value' => (int) ($metrics['total_events'] ?? 0).' eventos totales'],
        ];
    }

    private function studentAlert(?DashboardSnapshot $snapshot): ?array
    {
        if (! $snapshot || ! in_array($snapshot->risk_level, ['medium', 'high'], true)) {
            return null;
        }

        return [
            'level' => $snapshot->risk_level,
            'title' => 'Acompanamiento sugerido',
            'message' => 'Detectamos senales academicas que conviene revisar contigo. No es una sancion: es una alerta temprana para ofrecer apoyo.',
        ];
    }

    private function recommendations(?DashboardSnapshot $snapshot, array $metrics, array $ai): array
    {
        if (! $snapshot) {
            return [
                ['area' => 'Academico', 'title' => 'Sin informacion suficiente', 'detail' => 'Aun no hay eventos academicos para generar acompanamiento personalizado.'],
            ];
        }

        $patterns = collect($ai['dropout_patterns'] ?? [])->pluck('code')->all();
        $courseId = (int) $snapshot->course_id;
        $teacher = $this->teacherName($courseId);
        $course = $this->courseName($courseId);
        $recommendations = [];

        if (in_array($snapshot->risk_level, ['medium', 'high'], true)) {
            $recommendations[] = [
                'area' => 'Academico',
                'title' => 'Asesoria con '.$teacher,
                'detail' => 'Sesion de refuerzo en '.$course.' para revisar actividades pendientes, dudas de clase y plan de recuperacion.',
            ];
        }

        if ((int) ($metrics['late_submission_count'] ?? 0) > 0) {
            $recommendations[] = [
                'area' => 'Habitos de estudio',
                'title' => 'Plan corto de entregas',
                'detail' => 'Organizar fechas limite, dividir entregas en tareas pequenas y hacer seguimiento semanal con el docente.',
            ];
        }

        if (($metrics['repository_commit_count'] ?? 0) === 0 || in_array('aislamiento_tecnico_colaborativo', $patterns, true)) {
            $recommendations[] = [
                'area' => 'Tecnico',
                'title' => 'Monitoria de repositorio',
                'detail' => 'Practica guiada de Git, commits y trabajo colaborativo con un monitor del curso.',
            ];
        }

        if (
            in_array('desconexion_sostenida', $patterns, true)
            || in_array('deterioro_academico_con_inactividad', $patterns, true)
            || (int) ($metrics['inactivity_days'] ?? 0) >= 10
        ) {
            $recommendations[] = [
                'area' => 'Bienestar',
                'title' => 'Cita con la psicologa Mariana Rojas',
                'detail' => 'Espacio confidencial de orientacion si existen dificultades emocionales, familiares o de casa que esten afectando el estudio.',
            ];
        }

        if ($recommendations === []) {
            $recommendations[] = [
                'area' => 'Seguimiento',
                'title' => 'Mantener habitos actuales',
                'detail' => 'Tu actividad esta dentro de rangos esperados. Continua revisando TEMA y participando en las actividades del curso.',
            ];
        }

        return $recommendations;
    }

    private function demoStudents(): array
    {
        $students = [];

        for ($id = 1; $id <= 100; $id++) {
            $students[] = [
                'id' => $id,
                'code' => sprintf('U%03d', $id),
                'name' => $this->studentName($id),
            ];
        }

        return $students;
    }

    private function studentName(int $id): string
    {
        $known = [
            1 => 'Ana Perez',
            2 => 'Carlos Rojas',
            3 => 'Laura Gomez',
            4 => 'Miguel Torres',
            5 => 'Sofia Martinez',
            6 => 'Daniel Castillo',
            7 => 'Valentina Suarez',
            8 => 'Juan Medina',
            9 => 'Camila Herrera',
            10 => 'Andres Vargas',
            11 => 'Mariana Ortiz',
            12 => 'Felipe Moreno',
            13 => 'Natalia Ruiz',
            14 => 'Diego Ramirez',
            15 => 'Paula Sanchez',
            16 => 'Nicolas Castro',
            17 => 'Gabriela Leon',
            18 => 'Sebastian Vega',
            19 => 'Isabella Torres',
            20 => 'Tomas Pineda',
        ];

        if (isset($known[$id])) {
            return $known[$id];
        }

        $names = ['Alejandro', 'Luciana', 'Samuel', 'Daniela', 'Martin', 'Juliana', 'Esteban', 'Manuela', 'Mateo', 'Sara'];
        $surnames = ['Acosta', 'Baron', 'Caceres', 'Duarte', 'Espinosa', 'Franco', 'Galvis', 'Hernandez', 'Ibarra', 'Jaimes'];

        return $names[($id - 1) % count($names)].' '.$surnames[(int) floor(($id - 1) / count($names)) % count($surnames)];
    }

    private function courseName(int $courseId): string
    {
        return [
            1 => 'Programacion e IA',
            2 => 'Arquitectura de Software',
            3 => 'Learning Analytics',
            4 => 'Estructuras de Datos',
        ][$courseId] ?? 'Curso sin asignar';
    }

    private function teacherName(int $courseId): string
    {
        return [
            1 => 'profesor Camilo Restrepo',
            2 => 'profesora Laura Mendez',
            3 => 'profesor Daniel Ortega',
            4 => 'profesora Paula Rios',
        ][$courseId] ?? 'docente del curso';
    }
}
