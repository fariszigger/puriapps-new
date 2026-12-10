<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'status',
        'code',
        'office_branch',
        'is_online',
        'last_activity_at',
        'disbursement_target',
    ];

    /**
     * Get the user's role name from Spatie (for display).
     */
    public function getRoleNameAttribute(): string
    {
        return $this->roles->first()?->name ?? '-';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_activity_at' => 'datetime',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /**
     * Get the GPS trackers assigned to the user.
     */
    public function gpsTrackers()
    {
        return $this->hasMany(GpsTracker::class);
    }

    /**
     * Get the customer visits assigned to the user.
     */
    public function customerVisits()
    {
        return $this->hasMany(CustomerVisit::class);
    }

    /**
     * Get the credit disbursements associated with the user.
     */
    public function creditDisbursements()
    {
        return $this->hasMany(CreditDisbursement::class);
    }

    /**
     * Get the mobile device tokens for push notifications.
     */
    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }

    /**
     * Get the evaluations (v2) created by the user.
     */
    public function evaluationsV2()
    {
        return $this->hasMany(EvaluationV2::class);
    }
}
