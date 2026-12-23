<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DailyWorkoutTemplate extends Model
{
    public function latestVersion(): HasOne
    {
        return $this->hasOne(DailyWorkoutVersion::class)->latestOfMany('revision');
    }
}
