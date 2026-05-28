<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'course_id',
        'student_id',
        'total_events',
        'access_count',
        'submission_count',
        'late_submission_count',
        'repository_commit_count',
        'pair_session_count',
        'graded_count',
        'score_total',
        'avg_score',
        'last_activity_at',
        'inactivity_days',
    ];

    protected function casts(): array
    {
        return [
            'score_total' => 'float',
            'avg_score' => 'float',
            'last_activity_at' => 'datetime',
        ];
    }

    public function toRiskPayload(): array
    {
        return [
            'institution_id' => $this->institution_id,
            'course_id' => $this->course_id,
            'student_id' => $this->student_id,
            'metrics' => [
                'total_events' => $this->total_events,
                'access_count' => $this->access_count,
                'submission_count' => $this->submission_count,
                'late_submission_count' => $this->late_submission_count,
                'repository_commit_count' => $this->repository_commit_count,
                'pair_session_count' => $this->pair_session_count,
                'avg_score' => $this->avg_score,
                'inactivity_days' => $this->inactivity_days,
                'last_activity_at' => optional($this->last_activity_at)->toISOString(),
            ],
        ];
    }
}
