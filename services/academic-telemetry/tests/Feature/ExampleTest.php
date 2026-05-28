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
            ->assertJsonPath('service', 'MS-03 Telemetria Academica');
    }

    public function test_event_updates_student_metrics(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'accepted'], 201),
        ]);

        $this->postJson('/api/telemetry/events', [
            'event_uuid' => '11111111-1111-4111-8111-111111111111',
            'source' => 'tema',
            'event_type' => 'quiz.graded',
            'institution_id' => 1,
            'course_id' => 1,
            'student_id' => 1,
            'payload' => ['score' => 55, 'max_score' => 100],
        ])
            ->assertAccepted()
            ->assertJsonPath('metric.avg_score', 55)
            ->assertJsonPath('risk_delivery.status', 'delivered');

        $this->getJson('/api/telemetry/summary')
            ->assertOk()
            ->assertJsonPath('events_processed', 1);

        Http::assertSentCount(1);
    }

    public function test_repository_event_uses_commit_count_payload(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'accepted'], 201),
        ]);

        $this->postJson('/api/telemetry/events', [
            'event_uuid' => '22222222-2222-4222-8222-222222222222',
            'source' => 'code-repository',
            'event_type' => 'repository.commit',
            'institution_id' => 1,
            'course_id' => 1,
            'student_id' => 1,
            'payload' => ['commit_count' => 5],
        ])
            ->assertAccepted()
            ->assertJsonPath('metric.repository_commit_count', 5);
    }
}
