<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DashboardSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'course_id',
        'student_id',
        'risk_score',
        'risk_level',
        'factors',
        'metrics_snapshot',
        'ai_prediction',
        'alert',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'integer',
            'factors' => 'array',
            'metrics_snapshot' => 'array',
            'ai_prediction' => 'array',
            'alert' => 'array',
        ];
    }
}
