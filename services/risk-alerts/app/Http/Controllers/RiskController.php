<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\RiskPrediction;
use App\Services\DashboardPublisher;
use App\Services\RiskEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiskController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'service' => 'MS-04 Riesgo y Alertas',
            'status' => 'ok',
            'capabilities' => ['predictive_ai', 'risk_probability', 'early_alerts', 'dashboard_publish'],
        ]);
    }

    public function evaluate(Request $request, RiskEngine $engine, DashboardPublisher $publisher): JsonResponse
    {
        $data = $request->validate([
            'institution_id' => ['required', 'integer'],
            'course_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'metrics' => ['required', 'array'],
        ]);

        $result = $engine->evaluate($data['metrics']);

        $prediction = RiskPrediction::create([
            ...$data,
            'risk_score' => $result['risk_score'],
            'risk_level' => $result['risk_level'],
            'dropout_probability' => $result['dropout_probability'],
            'confidence' => $result['confidence'],
            'model_version' => $result['model_version'],
            'factors' => $result['factors'],
            'prediction_features' => $result['prediction_features'],
            'model_contributions' => $result['model_contributions'],
            'dropout_patterns' => $result['dropout_patterns'],
            'dropout_pattern_score' => $result['dropout_pattern_score'],
            'metrics_snapshot' => $data['metrics'],
        ]);

        $alert = null;
        if (in_array($prediction->risk_level, ['medium', 'high'], true)) {
            $alert = Alert::create([
                'risk_prediction_id' => $prediction->id,
                'institution_id' => $prediction->institution_id,
                'course_id' => $prediction->course_id,
                'student_id' => $prediction->student_id,
                'severity' => $prediction->risk_level,
                'message' => 'Alerta temprana: estudiante con riesgo '.$prediction->risk_level.' en el curso '.$prediction->course_id.'.',
                'status' => 'open',
            ]);
        }

        return response()->json([
            'prediction' => $prediction,
            'alert' => $alert,
            'dashboard_delivery' => $publisher->publish($prediction, $alert),
        ], 201);
    }

    public function predictions(): JsonResponse
    {
        return response()->json([
            'data' => RiskPrediction::with('alerts')->latest()->limit(100)->get(),
        ]);
    }

    public function alerts(): JsonResponse
    {
        return response()->json([
            'data' => Alert::with('prediction')->latest()->limit(100)->get(),
        ]);
    }

    public function model(RiskEngine $engine): JsonResponse
    {
        return response()->json($engine->metadata());
    }

    public function resolve(Alert $alert): JsonResponse
    {
        $alert->update([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        return response()->json(['data' => $alert]);
    }
}
