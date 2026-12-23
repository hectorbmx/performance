<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CoachProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'coach_profiles';

    protected $fillable = [
        'user_id',
        'display_name',
        'phone',
        'headline',
        'bio',
        'specialties',
        'city',
        'state',
        'service_mode',
        'years_experience',
        'photo_path',
        'facebook_url',
        'instagram_url',
        'youtube_url',
        'whatsapp_phone',
        'is_demo',
        'wants_directory_listing',
        'directory_status',
        'stripe_account_id',
        'stripe_charges_enabled',
        'stripe_payouts_enabled',
        'stripe_details_submitted',
        'stripe_onboarding_completed_at',
        'status',
        'suspended_at',
        'suspension_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'suspended_at' => 'datetime',
        'specialties' => 'array',
        'years_experience' => 'integer',
        'wants_directory_listing' => 'boolean',
        'is_demo' => 'boolean',
        'stripe_charges_enabled' => 'boolean',
        'stripe_payouts_enabled' => 'boolean',
        'stripe_details_submitted' => 'boolean',
        'stripe_onboarding_completed_at' => 'datetime',
    ];

    // --- Relaciones ---

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function credentials()
    {
        return $this->hasMany(CoachProfileCredential::class)->latest();
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
