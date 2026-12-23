<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyWorkoutPublication extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime', 'withdrawn_at' => 'datetime'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(DailyWorkoutVersion::class, 'daily_workout_version_id');
    }
}
