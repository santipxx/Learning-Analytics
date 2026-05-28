<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\RiskPrediction;
use Illuminate\Support\Facades\Http;
use Throwable;

class DashboardPublisher
{
    public function publish(RiskPrediction $prediction, ?Alert $alert): array
    {
        $destination = rtrim((string) env('DASHBOARD_SERVICE_URL', ''), '/');

        if ($destination === '') {
            return ['status' => 'pending', 'reason' => 'dashboard_url_missing'];
        }

        try {
            $response = Http::timeout(3)->post($destination.'/api/dashboard/snapshots', [
                'institution_id' => $prediction->institution_id,
                'course_id' => $prediction->course_id,
                'student_id' => $prediction->student_id,
                'risk_score' => $prediction->risk_score,
                'risk_level' => $prediction->risk_level,
                'factors' => $prediction->factors,
                'metrics_snapshot' => $prediction->metrics_snapshot,
                'ai_prediction' => [
                    'dropout_probability' => $prediction->dropout_probability,
                    'confidence' => $prediction->confidence,
                    'model_version' => $prediction->model_version,
                    'features' => $prediction->prediction_features,
                    'contributions' => $prediction->model_contributions,
                    'dropout_patterns' => $prediction->dropout_patterns,
                    'dropout_pattern_score' => $prediction->dropout_pattern_score,
                ],
                'alert' => $alert ? [
                    'severity' => $alert->severity,
                    'message' => $alert->message,
                    'status' => $alert->status,
                ] : null,
            ]);

            return [
                'status' => $response->successful() ? 'delivered' : 'failed',
                'http_status' => $response->status(),
            ];
        } catch (Throwable $exception) {
            return ['status' => 'failed', 'error' => $exception->getMessage()];
        }
    }
}
