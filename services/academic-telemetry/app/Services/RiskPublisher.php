<?php

namespace App\Services;

use App\Models\StudentMetric;
use Illuminate\Support\Facades\Http;
use Throwable;

class RiskPublisher
{
    public function publish(StudentMetric $metric): array
    {
        $destination = rtrim((string) env('RISK_SERVICE_URL', ''), '/');

        if ($destination === '') {
            return ['status' => 'pending', 'reason' => 'risk_url_missing'];
        }

        try {
            $response = Http::timeout(3)->post($destination.'/api/risk/evaluate', $metric->toRiskPayload());

            return [
                'status' => $response->successful() ? 'delivered' : 'failed',
                'http_status' => $response->status(),
            ];
        } catch (Throwable $exception) {
            return ['status' => 'failed', 'error' => $exception->getMessage()];
        }
    }
}
