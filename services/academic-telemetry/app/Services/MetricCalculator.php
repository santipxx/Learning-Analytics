<?php

namespace App\Services;

use App\Models\ProcessedEvent;
use App\Models\StudentMetric;
use Illuminate\Support\Carbon;

class MetricCalculator
{
    public function apply(ProcessedEvent $event): StudentMetric
    {
        $metric = StudentMetric::firstOrNew([
            'student_id' => $event->student_id,
            'course_id' => $event->course_id,
        ]);

        $this->initializeCounters($metric);

        $metric->institution_id = $event->institution_id;
        $metric->total_events = (int) $metric->total_events + 1;
        $metric->last_activity_at = $event->occurred_at ?? now();
        $metric->inactivity_days = (int) floor(Carbon::parse($metric->last_activity_at)->diffInDays(now()));

        match ($event->event_type) {
            'lms.login' => $metric->access_count = (int) $metric->access_count + 1,
            'assignment.submitted' => $metric->submission_count = (int) $metric->submission_count + 1,
            'assignment.late' => $this->registerLateSubmission($metric),
            'repository.commit' => $this->registerRepositoryCommit($metric, $event->payload ?? []),
            'pair.session' => $metric->pair_session_count = (int) $metric->pair_session_count + 1,
            'quiz.graded' => $this->registerGrade($metric, $event->payload ?? []),
            default => null,
        };

        $metric->save();

        return $metric;
    }

    private function initializeCounters(StudentMetric $metric): void
    {
        foreach ([
            'total_events',
            'access_count',
            'submission_count',
            'late_submission_count',
            'repository_commit_count',
            'pair_session_count',
            'graded_count',
            'score_total',
            'avg_score',
            'inactivity_days',
        ] as $field) {
            if ($metric->{$field} === null) {
                $metric->{$field} = 0;
            }
        }
    }

    private function registerLateSubmission(StudentMetric $metric): void
    {
        $metric->submission_count = (int) $metric->submission_count + 1;
        $metric->late_submission_count = (int) $metric->late_submission_count + 1;
    }

    private function registerRepositoryCommit(StudentMetric $metric, array $payload): void
    {
        $commitCount = (int) ($payload['commit_count'] ?? $payload['raw']['commit_count'] ?? 1);

        $metric->repository_commit_count = (int) $metric->repository_commit_count + max(1, $commitCount);
    }

    private function registerGrade(StudentMetric $metric, array $payload): void
    {
        $score = isset($payload['score']) ? (float) $payload['score'] : null;
        $maxScore = isset($payload['max_score']) && (float) $payload['max_score'] > 0
            ? (float) $payload['max_score']
            : 100.0;

        if ($score === null) {
            return;
        }

        $percentage = min(100, max(0, ($score / $maxScore) * 100));
        $metric->graded_count = (int) $metric->graded_count + 1;
        $metric->score_total = (float) $metric->score_total + $percentage;
        $metric->avg_score = round($metric->score_total / max(1, (int) $metric->graded_count), 2);
    }
}
