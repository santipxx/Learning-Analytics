<?php

namespace App\Services;

class RiskEngine
{
    private const MODEL_VERSION = 'predictive-risk-v2-dropout-patterns-100';

    public function evaluate(array $metrics): array
    {
        $features = $this->features($metrics);
        $patterns = $this->detectDropoutPatterns($features, $metrics);
        $patternPressure = $this->patternPressure($patterns);
        $contributions = [
            'rendimiento_bajo' => 2.30 * $features['low_grade'],
            'inactividad' => 2.05 * $features['inactivity'],
            'entregas_tardias' => 1.65 * $features['late_ratio'],
            'baja_frecuencia_lms' => 1.10 * $features['low_access'],
            'baja_actividad_codigo' => 0.45 * $features['repository_gap'],
            'baja_colaboracion' => 0.40 * $features['collaboration_gap'],
            'pocos_eventos' => 0.35 * $features['sparse_history'],
            'presion_patrones_desercion' => 0.85 * $patternPressure,
        ];

        $logit = -2.55 + array_sum($contributions);
        $probability = round($this->sigmoid($logit), 4);
        $score = (int) round($probability * 100);
        $factors = $this->explain($features, $patterns);

        return [
            'risk_score' => $score,
            'risk_level' => match (true) {
                $probability >= 0.70 => 'high',
                $probability >= 0.40 => 'medium',
                default => 'low',
            },
            'factors' => $factors,
            'dropout_probability' => $probability,
            'confidence' => $this->confidence($metrics),
            'model_version' => self::MODEL_VERSION,
            'prediction_features' => $features,
            'model_contributions' => array_map(fn (float $value): float => round($value, 4), $contributions),
            'dropout_patterns' => $patterns,
            'dropout_pattern_score' => (int) round($patternPressure * 100),
        ];
    }

    public function metadata(): array
    {
        return [
            'model_version' => self::MODEL_VERSION,
            'type' => 'logistic_regression_baseline',
            'target' => 'academic_dropout_risk_probability',
            'training_profile' => [
                'dataset' => 'synthetic_learning_analytics_profiles',
                'samples' => 100,
                'purpose' => 'calibracion inicial para detectar patrones de desercion en demo academica',
            ],
            'risk_levels' => [
                'low' => 'probability < 0.40',
                'medium' => '0.40 <= probability < 0.70',
                'high' => 'probability >= 0.70',
            ],
            'features' => [
                'low_grade',
                'inactivity',
                'late_ratio',
                'low_access',
                'repository_gap',
                'collaboration_gap',
                'sparse_history',
                'dropout_pattern_pressure',
            ],
            'dropout_patterns' => [
                'deterioro_academico_con_inactividad',
                'desconexion_sostenida',
                'entregas_tardias_recurrentes',
                'aislamiento_tecnico_colaborativo',
                'historial_digital_insuficiente',
                'trayectoria_academica_descendente',
            ],
        ];
    }

    private function features(array $metrics): array
    {
        $avgScore = (float) ($metrics['avg_score'] ?? 0);
        $inactivityDays = (int) ($metrics['inactivity_days'] ?? 0);
        $submissions = max(1, (int) ($metrics['submission_count'] ?? 0));
        $lateSubmissions = (int) ($metrics['late_submission_count'] ?? 0);
        $accessCount = (int) ($metrics['access_count'] ?? 0);
        $commits = (int) ($metrics['repository_commit_count'] ?? 0);
        $pairSessions = (int) ($metrics['pair_session_count'] ?? 0);
        $totalEvents = (int) ($metrics['total_events'] ?? 0);

        return [
            'low_grade' => $avgScore > 0 ? round(max(0, 70 - $avgScore) / 70, 4) : 0.25,
            'inactivity' => round(min(1, $inactivityDays / 14), 4),
            'late_ratio' => round(min(1, $lateSubmissions / $submissions), 4),
            'low_access' => round(max(0, 3 - $accessCount) / 3, 4),
            'repository_gap' => $commits === 0 ? 1.0 : 0.0,
            'collaboration_gap' => $pairSessions === 0 ? 1.0 : 0.0,
            'sparse_history' => round(max(0, 5 - $totalEvents) / 5, 4),
        ];
    }

    private function detectDropoutPatterns(array $features, array $metrics): array
    {
        $patterns = [];
        $avgScore = round((float) ($metrics['avg_score'] ?? 0), 2);
        $inactivityDays = (int) ($metrics['inactivity_days'] ?? 0);
        $accessCount = (int) ($metrics['access_count'] ?? 0);
        $submissions = (int) ($metrics['submission_count'] ?? 0);
        $lateSubmissions = (int) ($metrics['late_submission_count'] ?? 0);
        $totalEvents = (int) ($metrics['total_events'] ?? 0);

        if ($features['low_grade'] >= 0.25 && $features['inactivity'] >= 0.50) {
            $patterns[] = [
                'code' => 'deterioro_academico_con_inactividad',
                'name' => 'Deterioro academico con inactividad',
                'severity' => 'high',
                'evidence' => "Promedio {$avgScore}% e inactividad de {$inactivityDays} dias.",
            ];
        }

        if ($features['inactivity'] >= 0.70 && $features['low_access'] >= 0.66) {
            $patterns[] = [
                'code' => 'desconexion_sostenida',
                'name' => 'Desconexion sostenida',
                'severity' => 'high',
                'evidence' => "{$inactivityDays} dias sin actividad relevante y {$accessCount} accesos recientes.",
            ];
        }

        if ($features['late_ratio'] >= 0.50 && $submissions >= 2) {
            $patterns[] = [
                'code' => 'entregas_tardias_recurrentes',
                'name' => 'Entregas tardias recurrentes',
                'severity' => 'medium',
                'evidence' => "{$lateSubmissions} de {$submissions} entregas registradas son tardias.",
            ];
        }

        if ($features['repository_gap'] > 0 && $features['collaboration_gap'] > 0 && $totalEvents >= 3) {
            $patterns[] = [
                'code' => 'aislamiento_tecnico_colaborativo',
                'name' => 'Aislamiento tecnico y colaborativo',
                'severity' => 'medium',
                'evidence' => 'No hay commits ni sesiones pair programming registradas.',
            ];
        }

        if ($features['sparse_history'] >= 0.60 && $features['low_access'] >= 0.66) {
            $patterns[] = [
                'code' => 'historial_digital_insuficiente',
                'name' => 'Historial digital insuficiente',
                'severity' => 'medium',
                'evidence' => "{$totalEvents} eventos totales y baja frecuencia de acceso.",
            ];
        }

        if ($features['low_grade'] >= 0.15 && $features['late_ratio'] > 0 && $features['low_access'] >= 0.33) {
            $patterns[] = [
                'code' => 'trayectoria_academica_descendente',
                'name' => 'Trayectoria academica descendente',
                'severity' => 'medium',
                'evidence' => 'Combina bajo rendimiento, entregas tardias y baja actividad en TEMA.',
            ];
        }

        return $patterns;
    }

    private function patternPressure(array $patterns): float
    {
        if ($patterns === []) {
            return 0.0;
        }

        $weights = [
            'high' => 1.0,
            'medium' => 0.65,
            'low' => 0.35,
        ];

        $score = array_reduce(
            $patterns,
            fn (float $carry, array $pattern): float => $carry + ($weights[$pattern['severity']] ?? 0.35),
            0.0
        );

        return round(min(1, $score / 2.5), 4);
    }

    private function explain(array $features, array $patterns): array
    {
        $factors = [];

        if ($features['low_grade'] >= 0.15) {
            $factors[] = 'Modelo IA: rendimiento academico por debajo del umbral esperado.';
        }

        if ($features['inactivity'] >= 0.50) {
            $factors[] = 'Modelo IA: inactividad prolongada detectada.';
        } elseif ($features['inactivity'] >= 0.20) {
            $factors[] = 'Modelo IA: inactividad reciente relevante.';
        }

        if ($features['late_ratio'] >= 0.50) {
            $factors[] = 'Modelo IA: proporcion alta de entregas tardias.';
        } elseif ($features['late_ratio'] > 0) {
            $factors[] = 'Modelo IA: existen entregas tardias.';
        }

        if ($features['low_access'] >= 0.60) {
            $factors[] = 'Modelo IA: baja frecuencia de acceso al LMS.';
        }

        if ($features['repository_gap'] > 0) {
            $factors[] = 'Modelo IA: baja actividad registrada en repositorios de codigo.';
        }

        if ($features['collaboration_gap'] > 0) {
            $factors[] = 'Modelo IA: baja evidencia de colaboracion en sesiones pair programming.';
        }

        if ($features['sparse_history'] >= 0.60) {
            $factors[] = 'Modelo IA: historial academico aun limitado, se recomienda seguimiento.';
        }

        foreach ($patterns as $pattern) {
            if (($pattern['severity'] ?? null) !== 'low') {
                $factors[] = 'Patron de desercion: '.$pattern['name'].'.';
            }
        }

        return $factors ?: ['Modelo IA: comportamiento academico dentro de rangos esperados.'];
    }

    private function confidence(array $metrics): float
    {
        $events = (int) ($metrics['total_events'] ?? 0);
        $graded = (int) ($metrics['graded_count'] ?? 0);
        $submissions = (int) ($metrics['submission_count'] ?? 0);
        $activitySignals = min(1, ($events + $graded + $submissions) / 12);

        return round(0.55 + (0.40 * $activitySignals), 4);
    }

    private function sigmoid(float $value): float
    {
        return 1 / (1 + exp(-$value));
    }
}
