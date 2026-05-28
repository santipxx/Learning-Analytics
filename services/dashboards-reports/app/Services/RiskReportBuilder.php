<?php

namespace App\Services;

use App\Models\DashboardSnapshot;

class RiskReportBuilder
{
    public function rows(array $filters = []): array
    {
        $query = DashboardSnapshot::query()
            ->when($filters['institution_id'] ?? null, fn ($q, $value) => $q->where('institution_id', $value))
            ->when($filters['course_id'] ?? null, fn ($q, $value) => $q->where('course_id', $value))
            ->when($filters['student_id'] ?? null, fn ($q, $value) => $q->where('student_id', $value))
            ->when($filters['risk_level'] ?? null, fn ($q, $value) => $q->where('risk_level', $value))
            ->when($filters['min_risk_score'] ?? null, fn ($q, $value) => $q->where('risk_score', '>=', $value))
            ->when($filters['max_risk_score'] ?? null, fn ($q, $value) => $q->where('risk_score', '<=', $value))
            ->latest();

        $rows = $query->limit(500)->get()->map(function (DashboardSnapshot $snapshot): array {
            $metrics = $snapshot->metrics_snapshot ?? [];
            $ai = $snapshot->ai_prediction ?? [];

            return [
                'institution_id' => $snapshot->institution_id,
                'course_id' => $snapshot->course_id,
                'student_id' => $snapshot->student_id,
                'risk_level' => $snapshot->risk_level,
                'risk_score' => $snapshot->risk_score,
                'dropout_probability' => $ai['dropout_probability'] ?? null,
                'confidence' => $ai['confidence'] ?? null,
                'model_version' => $ai['model_version'] ?? null,
                'dropout_patterns' => $this->formatPatterns($ai['dropout_patterns'] ?? []),
                'dropout_pattern_score' => $ai['dropout_pattern_score'] ?? null,
                'avg_score' => $metrics['avg_score'] ?? null,
                'inactivity_days' => $metrics['inactivity_days'] ?? null,
                'late_submission_count' => $metrics['late_submission_count'] ?? null,
                'factors' => implode(' | ', $snapshot->factors ?? []),
                'created_at' => optional($snapshot->created_at)->toDateTimeString(),
            ];
        });

        $search = strtolower(trim((string) ($filters['q'] ?? '')));

        if ($search !== '') {
            $rows = $rows->filter(fn (array $row): bool => $this->rowMatchesSearch($row, $search))->values();
        }

        return $rows->all();
    }

    public function csv(array $rows): string
    {
        $headers = [
            'institution_id',
            'course_id',
            'student_id',
            'risk_level',
            'risk_score',
            'dropout_probability',
            'confidence',
            'model_version',
            'dropout_patterns',
            'dropout_pattern_score',
            'avg_score',
            'inactivity_days',
            'late_submission_count',
            'factors',
            'created_at',
        ];

        $lines = [implode(',', $headers)];

        foreach ($rows as $row) {
            $lines[] = implode(',', array_map([$this, 'escape'], $row));
        }

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    private function escape(mixed $value): string
    {
        $string = (string) $value;

        if (str_contains($string, ',') || str_contains($string, '"') || str_contains($string, PHP_EOL)) {
            return '"'.str_replace('"', '""', $string).'"';
        }

        return $string;
    }

    private function formatPatterns(array $patterns): string
    {
        if ($patterns === []) {
            return '';
        }

        return collect($patterns)
            ->map(fn (array $pattern): string => ($pattern['name'] ?? $pattern['code'] ?? 'Patron sin nombre').' ['.($pattern['severity'] ?? 'n/a').']')
            ->implode(' | ');
    }

    private function rowMatchesSearch(array $row, string $search): bool
    {
        $studentCode = sprintf('u%03d', (int) $row['student_id']);
        $studentName = strtolower($this->studentName((int) $row['student_id']));
        $courseCode = match ((int) $row['course_id']) {
            1 => 'prog-ia-01 programacion ia',
            2 => 'arq-sw-01 arquitectura software',
            3 => 'la-01 learning analytics',
            4 => 'ed-01 estructuras datos',
            default => 'curso '.$row['course_id'],
        };
        $haystack = strtolower(implode(' ', [
            $studentCode,
            $studentName,
            $row['student_id'],
            $courseCode,
            $row['risk_level'],
            $row['dropout_patterns'],
            $row['factors'],
        ]));

        return str_contains($haystack, $search);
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
