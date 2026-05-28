<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboxEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_event_id',
        'destination',
        'status',
        'attempts',
        'last_error',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
        ];
    }

    public function academicEvent(): BelongsTo
    {
        return $this->belongsTo(AcademicEvent::class);
    }
}
