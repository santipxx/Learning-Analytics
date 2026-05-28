<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'course_id',
        'student_id',
        'risk_score',
        'risk_level',
        'dropout_probability',
        'confidence',
        'model_version',
        'factors',
        'prediction_features',
        'model_contributions',
        'dropout_patterns',
        'dropout_pattern_score',
        'metrics_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'integer',
            'dropout_probability' => 'float',
            'confidence' => 'float',
            'factors' => 'array',
            'prediction_features' => 'array',
            'model_contributions' => 'array',
            'dropout_patterns' => 'array',
            'dropout_pattern_score' => 'integer',
            'metrics_snapshot' => 'array',
        ];
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }
}
