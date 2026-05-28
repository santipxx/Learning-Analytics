<?php

namespace App\Http\Controllers;

use App\Models\AcademicEvent;
use App\Models\OutboxEvent;
use App\Services\EventNormalizer;
use App\Services\TelemetryPublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventCaptureController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'service' => 'MS-02 Captura e Integracion LMS',
            'status' => 'ok',
            'capabilities' => ['webhooks', 'normalization', 'outbox', 'telemetry_publish'],
        ]);
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => AcademicEvent::latest()->limit(100)->get(),
            'outbox_pending' => OutboxEvent::where('status', 'pending')->count(),
        ]);
    }

    public function store(Request $request, EventNormalizer $normalizer, TelemetryPublisher $publisher): JsonResponse
    {
        $data = $request->validate([
            'source' => ['required', 'string', 'max:80'],
            'external_event_id' => ['nullable', 'string', 'max:120'],
            'event_type' => ['required', 'string', 'max:80'],
            'institution_id' => ['required', 'integer'],
            'course_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'occurred_at' => ['nullable', 'date'],
            'payload' => ['nullable', 'array'],
        ]);

        $payload = $data['payload'] ?? [];
        $event = AcademicEvent::create([
            ...$data,
            'event_uuid' => (string) Str::uuid(),
            'source' => strtolower($data['source']),
            'event_type' => $normalizer->normalizeType($data['event_type']),
            'occurred_at' => $data['occurred_at'] ?? now(),
            'payload' => $payload,
            'normalized_payload' => $normalizer->normalizePayload($payload),
        ]);

        return response()->json([
            'data' => $event,
            'delivery' => $publisher->publish($event),
        ], 202);
    }

    public function replay(TelemetryPublisher $publisher): JsonResponse
    {
        return response()->json([
            'results' => $publisher->replayPending(),
        ]);
    }
}
