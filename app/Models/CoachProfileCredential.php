<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoachProfileCredential extends Model
{
    protected $fillable = ['coach_profile_id', 'title', 'issuer', 'issued_on', 'file_path', 'original_name', 'review_status'];

    protected $casts = ['issued_on' => 'date'];

    public function coachProfile()
    {
        return $this->belongsTo(CoachProfile::class);
    }
}
