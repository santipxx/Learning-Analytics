<?php

namespace App\Services;

class EventNormalizer
{
    private const EVENT_ALIASES = [
        'login' => 'lms.login',
        'access' => 'lms.login',
        'submission' => 'assignment.submitted',
        'late_submission' => 'assignment.late',
        'grade' => 'quiz.graded',
        'commit' => 'repository.commit',
        'pair_session' => 'pair.session',
    ];

    public function normalizeType(string $type): string
    {
        $key = strtolower(trim($type));

        return self::EVENT_ALIASES[$key] ?? $key;
    }

    public function normalizePayload(array $payload): array
    {
        return [
            'score' => isset($payload['score']) ? (float) $payload['score'] : null,
            'max_score' => isset($payload['max_score']) ? (float) $payload['max_score'] : 100.0,
            'duration_seconds' => isset($payload['duration_seconds']) ? (int) $payload['duration_seconds'] : null,
            'late_minutes' => isset($payload['late_minutes']) ? (int) $payload['late_minutes'] : 0,
            'commit_count' => isset($payload['commit_count']) ? (int) $payload['commit_count'] : null,
            'raw' => $payload,
        ];
    }
}
