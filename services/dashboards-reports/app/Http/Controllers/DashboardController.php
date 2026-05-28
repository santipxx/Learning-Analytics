<?php

namespace App\Http\Controllers;

use App\Models\DashboardSnapshot;
use App\Models\ReportExport;
use App\Services\RiskReportBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'service' => 'MS-05 Dashboards y Reportes',
            'status' => 'ok',
            'capabilities' => ['snapshots', 'overview', 'risk_reports', 'csv_export'],
        ]);
    }

    public function storeSnapshot(Request $request): JsonResponse
    {
        $data = $request->validate([
            'institution_id' => ['required', 'integer'],
            'course_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'risk_score' => ['required', 'integer', 'min:0', 'max:100'],
            'risk_level' => ['required', 'in:low,medium,high'],
            'factors' => ['nullable', 'array'],
            'metrics_snapshot' => ['nullable', 'array'],
            'ai_prediction' => ['nullable', 'array'],
            'alert' => ['nullable', 'array'],
        ]);

        return response()->json([
            'data' => DashboardSnapshot::create($data),
        ], 201);
    }

    public function overview(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $latestSnapshotIds = DashboardSnapshot::select(DB::raw('MAX(id) as id'))
            ->groupBy('student_id')
            ->pluck('id');

        $snapshots = DashboardSnapshot::whereIn('id', $latestSnapshotIds)
            ->when($filters['institution_id'] ?? null, fn ($q, $value) => $q->where('institution_id', $value))
            ->when($filters['course_id'] ?? null, fn ($q, $value) => $q->where('course_id', $value))
            ->when($filters['student_id'] ?? null, fn ($q, $value) => $q->where('student_id', $value))
            ->when($filters['risk_level'] ?? null, fn ($q, $value) => $q->where('risk_level', $value))
            ->when($filters['min_risk_score'] ?? null, fn ($q, $value) => $q->where('risk_score', '>=', $value))
            ->when($filters['max_risk_score'] ?? null, fn ($q, $value) => $q->where('risk_score', '<=', $value))
            ->latest()
            ->get();

        $snapshots = $this->filterBySearch($snapshots, $filters['q'] ?? null);

        return response()->json([
            'filters' => $filters,
            'students_tracked' => $snapshots->unique('student_id')->count(),
            'high_risk' => $snapshots->where('risk_level', 'high')->count(),
            'medium_risk' => $snapshots->where('risk_level', 'medium')->count(),
            'low_risk' => $snapshots->where('risk_level', 'low')->count(),
            'average_risk_score' => round((float) $snapshots->avg('risk_score'), 2),
            'recent_snapshots' => $snapshots->values(),
        ]);
    }

    public function student(int $studentId): JsonResponse
    {
        return response()->json([
            'data' => DashboardSnapshot::where('student_id', $studentId)->latest()->get(),
        ]);
    }

    public function report(Request $request, RiskReportBuilder $builder): JsonResponse
    {
        $filters = $this->filters($request);
        $rows = $builder->rows($filters);

        ReportExport::create([
            'report_type' => 'risk',
            'format' => 'json',
            'filters' => $filters,
            'rows_count' => count($rows),
        ]);

        return response()->json([
            'filters' => $filters,
            'rows' => $rows,
        ]);
    }

    public function reportCsv(Request $request, RiskReportBuilder $builder): Response
    {
        $filters = $this->filters($request);
        $rows = $builder->rows($filters);

        ReportExport::create([
            'report_type' => 'risk',
            'format' => 'csv',
            'filters' => $filters,
            'rows_count' => count($rows),
        ]);

        return response($builder->csv($rows), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="risk-report.csv"',
        ]);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'institution_id' => ['nullable', 'integer'],
            'course_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'risk_level' => ['nullable', 'in:low,medium,high'],
            'min_risk_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'max_risk_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);
    }

    private function filterBySearch($snapshots, ?string $search)
    {
        $needle = strtolower(trim((string) $search));

        if ($needle === '') {
            return $snapshots;
        }

        return $snapshots
            ->filter(function (DashboardSnapshot $snapshot) use ($needle): bool {
                $studentCode = sprintf('u%03d', $snapshot->student_id);
                $studentName = strtolower($this->studentName((int) $snapshot->student_id));
                $courseCode = match ((int) $snapshot->course_id) {
                    1 => 'prog-ia-01 programacion ia',
                    2 => 'arq-sw-01 arquitectura software',
                    3 => 'la-01 learning analytics',
                    4 => 'ed-01 estructuras datos',
                    default => 'curso '.$snapshot->course_id,
                };
                $factors = strtolower(implode(' ', $snapshot->factors ?? []));
                $patterns = strtolower(json_encode($snapshot->ai_prediction['dropout_patterns'] ?? []));

                return str_contains($studentCode, $needle)
                    || str_contains($studentName, $needle)
                    || str_contains((string) $snapshot->student_id, $needle)
                    || str_contains($courseCode, $needle)
                    || str_contains(strtolower($snapshot->risk_level), $needle)
                    || str_contains($factors, $needle)
                    || str_contains($patterns, $needle);
            })
            ->values();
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
}
