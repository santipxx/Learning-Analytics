<?php

namespace App\Http\Controllers;

use App\Models\ProcessedEvent;
use App\Models\StudentMetric;
use App\Services\MetricCalculator;
use App\Services\RiskPublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'service' => 'MS-03 Telemetria Academica',
            'status' => 'ok',
            'capabilities' => ['event_deduplication', 'metric_aggregation', 'risk_publish'],
        ]);
    }

    public function ingest(Request $request, MetricCalculator $calculator, RiskPublisher $publisher): JsonResponse
    {
        $data = $request->validate([
            'event_uuid' => ['required', 'uuid'],
            'source' => ['required', 'string', 'max:80'],
            'event_type' => ['required', 'string', 'max:80'],
            'institution_id' => ['required', 'integer'],
            'course_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'occurred_at' => ['nullable', 'date'],
            'payload' => ['nullable', 'array'],
        ]);

        $event = ProcessedEvent::firstOrCreate(
            ['event_uuid' => $data['event_uuid']],
            $data
        );

        if (! $event->wasRecentlyCreated) {
            return response()->json([
                'status' => 'duplicate_ignored',
                'event_uuid' => $event->event_uuid,
            ]);
        }

        $metric = $calculator->apply($event);

        return response()->json([
            'status' => 'processed',
            'metric' => $metric,
            'risk_delivery' => $publisher->publish($metric),
        ], 202);
    }

    public function metrics(): JsonResponse
    {
        return response()->json([
            'data' => StudentMetric::latest('updated_at')->limit(100)->get(),
        ]);
    }

    public function student(int $studentId): JsonResponse
    {
        return response()->json([
            'data' => StudentMetric::where('student_id', $studentId)
                ->latest('updated_at')
                ->get(),
        ]);
    }

    public function summary(): JsonResponse
    {
        return response()->json([
            'students_tracked' => StudentMetric::distinct('student_id')->count('student_id'),
            'events_processed' => ProcessedEvent::count(),
            'late_submissions' => StudentMetric::sum('late_submission_count'),
            'average_score' => round((float) StudentMetric::avg('avg_score'), 2),
        ]);
    }
}
