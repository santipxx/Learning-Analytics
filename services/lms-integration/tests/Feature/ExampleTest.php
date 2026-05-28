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
            ->assertJsonPath('service', 'MS-02 Captura e Integracion LMS');
    }

    public function test_event_is_normalized_and_published_to_telemetry(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'accepted'], 202),
        ]);

        $this->postJson('/api/events', [
            'source' => 'tema',
            'external_event_id' => 'evt-test-1',
            'event_type' => 'grade',
            'institution_id' => 1,
            'course_id' => 1,
            'student_id' => 1,
            'payload' => ['score' => 45, 'max_score' => 100],
        ])
            ->assertAccepted()
            ->assertJsonPath('data.event_type', 'quiz.graded')
            ->assertJsonPath('delivery.status', 'delivered');

        Http::assertSentCount(1);
    }
}
