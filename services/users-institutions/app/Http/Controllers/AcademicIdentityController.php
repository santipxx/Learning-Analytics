<?php

namespace App\Http\Controllers;

use App\Models\AcademicProgram;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicIdentityController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'service' => 'MS-01 Usuarios e Instituciones',
            'status' => 'ok',
            'capabilities' => ['sanctum_tokens', 'institutions', 'programs', 'courses', 'enrollments'],
        ]);
    }

    public function catalog(): JsonResponse
    {
        return response()->json([
            'institutions' => Institution::with(['programs.courses', 'courses.teacher'])
                ->withCount(['programs', 'courses', 'users'])
                ->latest()
                ->get(),
        ]);
    }

    public function institutions(): JsonResponse
    {
        return response()->json([
            'data' => Institution::withCount(['programs', 'courses', 'users'])->latest()->get(),
        ]);
    }

    public function storeInstitution(Request $request): JsonResponse
    {
        $institution = Institution::create($request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:40', 'unique:institutions,code'],
            'city' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:160'],
        ]));

        return response()->json(['data' => $institution], 201);
    }

    public function storeProgram(Request $request): JsonResponse
    {
        $program = AcademicProgram::create($request->validate([
            'institution_id' => ['required', 'integer', 'exists:institutions,id'],
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:40'],
            'level' => ['nullable', 'string', 'max:80'],
        ]));

        return response()->json(['data' => $program->load('institution')], 201);
    }

    public function storeCourse(Request $request): JsonResponse
    {
        $course = Course::create($request->validate([
            'institution_id' => ['required', 'integer', 'exists:institutions,id'],
            'program_id' => ['nullable', 'integer', 'exists:academic_programs,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:40'],
            'term' => ['nullable', 'string', 'max:40'],
        ]));

        return response()->json(['data' => $course->load(['institution', 'program', 'teacher'])], 201);
    }

    public function students(): JsonResponse
    {
        return response()->json([
            'data' => User::where('role', 'student')
                ->with(['institution', 'enrollments.course'])
                ->latest()
                ->get(),
        ]);
    }

    public function storeStudent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'institution_id' => ['required', 'integer', 'exists:institutions,id'],
            'external_id' => ['nullable', 'string', 'max:80'],
        ]);

        $student = User::create([
            ...$data,
            'password' => $data['password'] ?? 'learning-analytics-demo',
            'role' => 'student',
        ]);

        return response()->json(['data' => $student->load('institution')], 201);
    }

    public function enroll(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'status' => ['nullable', 'in:active,completed,dropped'],
        ]);

        $enrollment = Enrollment::updateOrCreate(
            ['student_id' => $data['student_id'], 'course_id' => $data['course_id']],
            ['status' => $data['status'] ?? 'active']
        );

        return response()->json(['data' => $enrollment->load(['student', 'course'])], 201);
    }

    public function seedDemo(): JsonResponse
    {
        $result = DB::transaction(function (): array {
            $institution = Institution::firstOrCreate(
                ['code' => 'UNAB'],
                ['name' => 'Universidad Autonoma de Bucaramanga', 'city' => 'Bucaramanga', 'contact_email' => 'analytics@unab.edu.co']
            );

            $program = AcademicProgram::firstOrCreate(
                ['institution_id' => $institution->id, 'code' => 'ING-SW'],
                ['name' => 'Ingenieria de Software', 'level' => 'Pregrado']
            );

            $teacher = User::firstOrCreate(
                ['email' => 'docente@unab.edu.co'],
                ['name' => 'Docente Demo', 'password' => 'password-demo', 'role' => 'teacher', 'institution_id' => $institution->id]
            );

            $courseDefinitions = [
                'PROG-IA-01' => 'Programacion e Inteligencia Artificial',
                'ARQ-SW-01' => 'Arquitectura de Software',
                'LA-01' => 'Learning Analytics',
                'ED-01' => 'Estructuras de Datos',
            ];

            $courses = [];
            foreach ($courseDefinitions as $code => $name) {
                $courses[$code] = Course::firstOrCreate(
                    ['institution_id' => $institution->id, 'code' => $code],
                    ['program_id' => $program->id, 'teacher_id' => $teacher->id, 'name' => $name, 'term' => '2026-1']
                );
            }

            $studentDefinitions = $this->demoStudentDefinitions();

            $students = [];
            $enrollments = [];

            foreach ($studentDefinitions as $definition) {
                $student = User::firstOrCreate(
                    ['email' => strtolower($definition['code']).'@unab.edu.co'],
                    [
                        'name' => $definition['name'],
                        'password' => 'password-demo',
                        'role' => 'student',
                        'institution_id' => $institution->id,
                        'external_id' => $definition['code'],
                    ]
                );

                $student->update([
                    'name' => $definition['name'],
                    'role' => 'student',
                    'institution_id' => $institution->id,
                    'external_id' => $definition['code'],
                ]);

                $enrollments[] = Enrollment::firstOrCreate(
                    ['student_id' => $student->id, 'course_id' => $courses[$definition['course']]->id],
                    ['status' => 'active']
                );

                $students[] = $student->fresh(['institution', 'enrollments.course']);
            }

            return [
                'institution' => $institution,
                'teacher' => $teacher,
                'program' => $program,
                'courses' => array_values($courses),
                'students' => $students,
                'enrollments_count' => count($enrollments),
            ];
        });

        return response()->json(['data' => $result], 201);
    }

    private function demoStudentDefinitions(): array
    {
        $definitions = [
            ['code' => 'U001', 'name' => 'Ana Perez', 'course' => 'PROG-IA-01'],
            ['code' => 'U002', 'name' => 'Carlos Rojas', 'course' => 'PROG-IA-01'],
            ['code' => 'U003', 'name' => 'Laura Gomez', 'course' => 'ARQ-SW-01'],
            ['code' => 'U004', 'name' => 'Miguel Torres', 'course' => 'ARQ-SW-01'],
            ['code' => 'U005', 'name' => 'Sofia Martinez', 'course' => 'LA-01'],
            ['code' => 'U006', 'name' => 'Daniel Castillo', 'course' => 'ED-01'],
            ['code' => 'U007', 'name' => 'Valentina Suarez', 'course' => 'PROG-IA-01'],
            ['code' => 'U008', 'name' => 'Juan Medina', 'course' => 'ARQ-SW-01'],
            ['code' => 'U009', 'name' => 'Camila Herrera', 'course' => 'LA-01'],
            ['code' => 'U010', 'name' => 'Andres Vargas', 'course' => 'ED-01'],
            ['code' => 'U011', 'name' => 'Mariana Ortiz', 'course' => 'PROG-IA-01'],
            ['code' => 'U012', 'name' => 'Felipe Moreno', 'course' => 'ARQ-SW-01'],
            ['code' => 'U013', 'name' => 'Natalia Ruiz', 'course' => 'LA-01'],
            ['code' => 'U014', 'name' => 'Diego Ramirez', 'course' => 'ED-01'],
            ['code' => 'U015', 'name' => 'Paula Sanchez', 'course' => 'PROG-IA-01'],
            ['code' => 'U016', 'name' => 'Nicolas Castro', 'course' => 'ARQ-SW-01'],
            ['code' => 'U017', 'name' => 'Gabriela Leon', 'course' => 'LA-01'],
            ['code' => 'U018', 'name' => 'Sebastian Vega', 'course' => 'ED-01'],
            ['code' => 'U019', 'name' => 'Isabella Torres', 'course' => 'PROG-IA-01'],
            ['code' => 'U020', 'name' => 'Tomas Pineda', 'course' => 'ARQ-SW-01'],
        ];

        $courses = ['PROG-IA-01', 'ARQ-SW-01', 'LA-01', 'ED-01'];

        for ($number = 21; $number <= 100; $number++) {
            $definitions[] = [
                'code' => sprintf('U%03d', $number),
                'name' => $this->demoStudentName($number),
                'course' => $courses[($number - 1) % count($courses)],
            ];
        }

        return $definitions;
    }

    private function demoStudentName(int $number): string
    {
        $names = ['Alejandro', 'Luciana', 'Samuel', 'Daniela', 'Martin', 'Juliana', 'Esteban', 'Manuela', 'Mateo', 'Sara'];
        $surnames = ['Acosta', 'Baron', 'Caceres', 'Duarte', 'Espinosa', 'Franco', 'Galvis', 'Hernandez', 'Ibarra', 'Jaimes'];

        return $names[($number - 1) % count($names)].' '.$surnames[(int) floor(($number - 1) / count($names)) % count($surnames)];
    }
}
