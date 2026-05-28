<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_uuid',
        'source',
        'external_event_id',
        'event_type',
        'institution_id',
        'course_id',
        'student_id',
        'occurred_at',
        'payload',
        'normalized_payload',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'payload' => 'array',
            'normalized_payload' => 'array',
        ];
    }

    public function outboxEvents(): HasMany
    {
        return $this->hasMany(OutboxEvent::class);
    }

    public function toTelemetryPayload(): array
    {
        return [
            'event_uuid' => $this->event_uuid,
            'source' => $this->source,
            'external_event_id' => $this->external_event_id,
            'event_type' => $this->event_type,
            'institution_id' => $this->institution_id,
            'course_id' => $this->course_id,
            'student_id' => $this->student_id,
            'occurred_at' => optional($this->occurred_at)->toISOString(),
            'payload' => $this->normalized_payload ?? $this->payload ?? [],
        ];
    }
}
