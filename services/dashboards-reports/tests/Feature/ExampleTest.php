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
            ->assertJsonPath('service', 'MS-05 Dashboards y Reportes');
    }

    public function test_dashboard_frontend_loads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Acceso demo por rol')
            ->assertSee('U100');

        $this->withSession([
            'portal_user' => [
                'name' => 'Docente Demo',
                'email' => 'docente@unab.edu.co',
                'role' => 'teacher',
            ],
        ])
            ->get('/teacher')
            ->assertOk()
            ->assertSee('Learning Analytics')
            ->assertSee('length: 100');
    }

    public function test_teacher_can_login_against_users_service(): void
    {
        Http::fake([
            '*/api/auth/login' => Http::response([
                'user' => [
                    'id' => 1,
                    'name' => 'Docente Demo',
                    'email' => 'docente@unab.edu.co',
                    'role' => 'teacher',
                    'external_id' => null,
                ],
                'token' => 'demo-token',
            ]),
        ]);

        $this->post('/login', [
            'role' => 'teacher',
            'email' => 'docente@unab.edu.co',
            'password' => 'password-demo',
        ])->assertRedirect('/teacher');
    }

    public function test_student_portal_shows_alert_and_support_recommendations(): void
    {
        $this->postJson('/api/dashboard/snapshots', [
            'institution_id' => 1,
            'course_id' => 4,
            'student_id' => 10,
            'risk_score' => 92,
            'risk_level' => 'high',
            'factors' => ['Patron de desercion: Desconexion sostenida.'],
            'metrics_snapshot' => [
                'total_events' => 4,
                'graded_count' => 2,
                'avg_score' => 35,
                'access_count' => 0,
                'submission_count' => 2,
                'late_submission_count' => 2,
                'repository_commit_count' => 0,
                'pair_session_count' => 0,
                'inactivity_days' => 20,
            ],
            'ai_prediction' => [
                'dropout_probability' => 0.92,
                'confidence' => 0.75,
                'model_version' => 'predictive-risk-v2-dropout-patterns-100',
                'dropout_patterns' => [
                    ['code' => 'desconexion_sostenida', 'name' => 'Desconexion sostenida', 'severity' => 'high'],
                ],
                'dropout_pattern_score' => 100,
            ],
            'alert' => [
                'severity' => 'high',
                'message' => 'Alerta temprana',
                'status' => 'open',
            ],
        ])->assertCreated();

        $this->withSession([
            'portal_user' => [
                'name' => 'Andres Vargas',
                'email' => 'u010@unab.edu.co',
                'role' => 'student',
                'external_id' => 'U010',
                'academic_student_id' => 10,
            ],
        ])
            ->get('/student')
            ->assertOk()
            ->assertSee('Acompanamiento sugerido')
            ->assertSee('psicologa Mariana Rojas')
            ->assertSee('Eventos y actividad registrada');
    }

    public function test_dashboard_filters_overview_and_reports(): void
    {
        foreach ([
            ['student_id' => 1, 'course_id' => 1, 'risk_level' => 'low', 'risk_score' => 12],
            ['student_id' => 2, 'course_id' => 2, 'risk_level' => 'medium', 'risk_score' => 58],
            ['student_id' => 100, 'course_id' => 4, 'risk_level' => 'high', 'risk_score' => 96],
        ] as $snapshot) {
            $this->postJson('/api/dashboard/snapshots', [
                'institution_id' => 1,
                'course_id' => $snapshot['course_id'],
                'student_id' => $snapshot['student_id'],
                'risk_score' => $snapshot['risk_score'],
                'risk_level' => $snapshot['risk_level'],
                'factors' => ['Factor demo'],
                'metrics_snapshot' => ['avg_score' => 50, 'inactivity_days' => 10],
                'ai_prediction' => [
                    'dropout_probability' => $snapshot['risk_score'] / 100,
                    'dropout_patterns' => [
                        ['name' => 'Desconexion sostenida', 'severity' => 'high'],
                    ],
                    'dropout_pattern_score' => 80,
                ],
            ])->assertCreated();
        }

        $this->getJson('/api/dashboard/overview?course_id=4&risk_level=high')
            ->assertOk()
            ->assertJsonPath('students_tracked', 1)
            ->assertJsonPath('recent_snapshots.0.student_id', 100);

        $this->getJson('/api/reports/risk?q=sara')
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.student_id', 100);

        $this->getJson('/api/reports/risk?min_risk_score=50&max_risk_score=60')
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.student_id', 2);
    }

    public function test_frontend_can_check_service_health(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'ok'], 200),
        ]);

        $this->getJson('/api/frontend/services-health')
            ->assertOk()
            ->assertJsonCount(5, 'services')
            ->assertJsonPath('services.0.status', 'ok');
    }

    public function test_frontend_can_send_demo_event(): void
    {
        Http::fake([
            '*' => Http::response(['delivery' => ['status' => 'delivered']], 202),
        ]);

        $this->postJson('/api/frontend/events', [
            'source' => 'tema',
            'event_type' => 'grade',
            'institution_code' => 'UNAB',
            'course_code' => 'PROG-IA-01',
            'student_code' => 'U001',
            'score' => 42,
            'max_score' => 100,
            'duration_minutes' => 30,
            'late_minutes' => 0,
        ])
            ->assertAccepted()
            ->assertJsonPath('accepted', true);
    }

    public function test_frontend_rejects_events_that_do_not_match_the_source(): void
    {
        $this->postJson('/api/frontend/events', [
            'source' => 'tema',
            'event_type' => 'commit',
            'institution_code' => 'UNAB',
            'course_code' => 'PROG-IA-01',
            'student_code' => 'U002',
            'commit_count' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('accepted', false);
    }

    public function test_frontend_can_send_repository_event(): void
    {
        Http::fake([
            '*' => Http::response(['delivery' => ['status' => 'delivered']], 202),
        ]);

        $this->postJson('/api/frontend/events', [
            'source' => 'code-repository',
            'event_type' => 'commit',
            'institution_code' => 'UNAB',
            'course_code' => 'ARQ-SW-01',
            'student_code' => 'U003',
            'commit_count' => 2,
        ])
            ->assertAccepted()
            ->assertJsonPath('accepted', true);
    }

    public function test_snapshot_feeds_overview_and_report(): void
    {
        $this->postJson('/api/dashboard/snapshots', [
            'institution_id' => 1,
            'course_id' => 1,
            'student_id' => 1,
            'risk_score' => 82,
            'risk_level' => 'high',
            'factors' => ['Promedio inferior a 60%.'],
            'metrics_snapshot' => ['avg_score' => 42, 'inactivity_days' => 8],
            'ai_prediction' => [
                'dropout_probability' => 0.82,
                'confidence' => 0.75,
                'model_version' => 'predictive-risk-v1-logistic-academic',
                'dropout_patterns' => [
                    ['name' => 'Desconexion sostenida', 'severity' => 'high'],
                ],
                'dropout_pattern_score' => 80,
            ],
        ])->assertCreated();

        $this->getJson('/api/dashboard/overview')
            ->assertOk()
            ->assertJsonPath('high_risk', 1);

        $this->getJson('/api/reports/risk')
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.dropout_probability', 0.82)
            ->assertJsonPath('rows.0.dropout_pattern_score', 80);
    }
}
