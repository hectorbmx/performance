<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyWorkoutResult extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'workout_date' => 'date',
        'value_number' => 'decimal:3',
        'value_time_seconds' => 'integer',
        'recorded_at' => 'datetime',
    ];

    public function value(): string|int|null
    {
        return match ($this->result_type) {
            'time' => $this->value_time_seconds,
            'note' => $this->value_text,
            default => $this->value_number,
        };
    }
}
