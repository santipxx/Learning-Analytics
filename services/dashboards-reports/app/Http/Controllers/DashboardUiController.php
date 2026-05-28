<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class DashboardUiController extends Controller
{
    public function index(): View
    {
        return view('dashboard');
    }

    public function servicesHealth(): JsonResponse
    {
        $services = [
            ['code' => 'MS-01', 'name' => 'Usuarios', 'url' => env('USERS_SERVICE_URL', 'http://127.0.0.1:18101')],
            ['code' => 'MS-02', 'name' => 'Captura LMS', 'url' => env('LMS_SERVICE_URL', 'http://127.0.0.1:18102')],
            ['code' => 'MS-03', 'name' => 'Telemetria', 'url' => env('TELEMETRY_SERVICE_URL', 'http://127.0.0.1:18103')],
            ['code' => 'MS-04', 'name' => 'Riesgo', 'url' => env('RISK_SERVICE_URL', 'http://127.0.0.1:18104')],
            ['code' => 'MS-05', 'name' => 'Dashboards', 'url' => env('APP_URL', 'http://127.0.0.1:18105')],
        ];

        $statuses = collect($services)->map(function (array $service): array {
            if ($service['code'] === 'MS-05') {
                return [
                    ...$service,
                    'online' => true,
                    'status' => 'ok',
                    'http_status' => 200,
                ];
            }

            try {
                $response = Http::timeout(2)->get(rtrim($service['url'], '/').'/api/health');

                return [
                    ...$service,
                    'online' => $response->ok(),
                    'status' => $response->ok() ? 'ok' : 'degraded',
                    'http_status' => $response->status(),
                ];
            } catch (ConnectionException) {
                return [
                    ...$service,
                    'online' => false,
                    'status' => 'offline',
                    'http_status' => null,
                ];
            }
        });

        return response()->json(['services' => $statuses]);
    }

    public function simulateEvent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source' => ['required', 'in:tema,pair-programming,autograder,code-repository'],
            'event_type' => ['required', 'in:grade,login,late_submission,commit,pair_session'],
            'institution_code' => ['required', 'in:UNAB'],
            'course_code' => ['required', 'in:PROG-IA-01,ARQ-SW-01,LA-01,ED-01'],
            'student_code' => ['required', 'regex:/^U\d{3}$/'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'max_score' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'duration_minutes' => ['nullable', 'integer', 'min:0'],
            'late_minutes' => ['nullable', 'integer', 'min:0'],
            'commit_count' => ['nullable', 'integer', 'min:1'],
        ]);

        $courseMap = [
            'PROG-IA-01' => 1,
            'ARQ-SW-01' => 2,
            'LA-01' => 3,
            'ED-01' => 4,
        ];

        $allowedEventsBySource = [
            'tema' => ['grade', 'login', 'late_submission'],
            'pair-programming' => ['pair_session'],
            'autograder' => ['grade'],
            'code-repository' => ['commit'],
        ];

        if (! in_array($data['event_type'], $allowedEventsBySource[$data['source']], true)) {
            return response()->json([
                'accepted' => false,
                'message' => 'Ese tipo de evento no corresponde a la fuente seleccionada.',
            ], 422);
        }

        $studentId = (int) substr($data['student_code'], 1);
        $durationSeconds = isset($data['duration_minutes']) ? ((int) $data['duration_minutes']) * 60 : null;

        $payload = [
            'source' => $data['source'],
            'event_type' => $data['event_type'],
            'institution_id' => 1,
            'course_id' => $courseMap[$data['course_code']],
            'student_id' => $studentId,
            'occurred_at' => now()->toISOString(),
            'payload' => [
                'score' => $data['score'] ?? null,
                'max_score' => $data['max_score'] ?? 100,
                'duration_seconds' => $durationSeconds,
                'late_minutes' => $data['late_minutes'] ?? 0,
                'commit_count' => $data['commit_count'] ?? null,
                'institution_code' => $data['institution_code'],
                'course_code' => $data['course_code'],
                'student_code' => $data['student_code'],
            ],
        ];

        $lmsUrl = rtrim(env('LMS_SERVICE_URL', 'http://127.0.0.1:18102'), '/');

        try {
            $response = Http::timeout(5)->post($lmsUrl.'/api/events', $payload);

            return response()->json([
                'accepted' => $response->successful(),
                'http_status' => $response->status(),
                'response' => $response->json(),
            ], $response->successful() ? 202 : 502);
        } catch (ConnectionException $exception) {
            return response()->json([
                'accepted' => false,
                'message' => 'MS-02 no respondio.',
                'error' => $exception->getMessage(),
            ], 502);
        }
    }
}
