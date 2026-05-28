<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportExport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_type',
        'format',
        'filters',
        'rows_count',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
        ];
    }
}
