<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyWorkoutVersion extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['content' => 'array', 'created_at' => 'datetime'];

    public function publications(): HasMany
    {
        return $this->hasMany(DailyWorkoutPublication::class, 'daily_workout_version_id');
    }
}
