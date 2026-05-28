<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_identifies_the_service(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('service', 'MS-01 Usuarios e Instituciones');
    }

    public function test_demo_seed_creates_academic_catalog(): void
    {
        $this->postJson('/api/demo/seed')
            ->assertCreated()
            ->assertJsonPath('data.institution.code', 'UNAB')
            ->assertJsonCount(100, 'data.students');

        $this->getJson('/api/catalog')
            ->assertOk()
            ->assertJsonCount(1, 'institutions');

        $students = $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonCount(100, 'data')
            ->json('data');

        $this->assertContains('U100', collect($students)->pluck('external_id')->all());
    }

    public function test_demo_teacher_can_login_with_sanctum_token(): void
    {
        $this->postJson('/api/demo/seed')->assertCreated();

        $this->postJson('/api/auth/login', [
            'email' => 'docente@unab.edu.co',
            'password' => 'password-demo',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'teacher')
            ->assertJsonStructure(['token']);
    }
}
