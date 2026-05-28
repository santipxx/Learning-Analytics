<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_identifies_the_service(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('service', 'MS-04 Riesgo y Alertas')
            ->assertJsonPath('capabilities.0', 'predictive_ai');
    }

    public function test_model_metadata_is_available(): void
    {
        $this->getJson('/api/risk/model')
            ->assertOk()
            ->assertJsonPath('type', 'logistic_regression_baseline')
            ->assertJsonPath('target', 'academic_dropout_risk_probability')
            ->assertJsonPath('training_profile.samples', 100);
    }

    public function test_high_risk_metrics_create_alert(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'accepted'], 201),
        ]);

        $this->postJson('/api/risk/evaluate', [
            'institution_id' => 1,
            'course_id' => 1,
            'student_id' => 1,
            'metrics' => [
                'avg_score' => 42,
                'inactivity_days' => 8,
                'submission_count' => 2,
                'late_submission_count' => 2,
                'access_count' => 0,
                'repository_commit_count' => 0,
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('prediction.risk_level', 'high')
            ->assertJsonPath('prediction.model_version', 'predictive-risk-v2-dropout-patterns-100')
            ->assertJsonPath('prediction.dropout_patterns.0.code', 'deterioro_academico_con_inactividad')
            ->assertJsonPath('alert.severity', 'high')
            ->assertJsonPath('dashboard_delivery.status', 'delivered');

        $this->getJson('/api/alerts')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        Http::assertSentCount(1);
    }
}
