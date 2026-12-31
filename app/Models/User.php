<?php

namespace App\Models;

use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail, CanResetPassword
{
    use CanResetPasswordTrait, HasFactory, HasUuids, MustVerifyEmailTrait, Notifiable, SoftDeletes;

    protected $fillable = [
        'yota_id',
        'keycloak_sub',
        'full_name',
        'email',
        'password',
        'phone',
        'avatar_url',
        'photo_uploaded_at',
        'birth_date',
        'gender',
        'address',
        'account_status',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'photo_uploaded_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasUploadedProfilePhoto(): bool
    {
        return $this->photo_uploaded_at !== null && ! empty($this->avatar_url);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function roleAssignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }

    public function applicationAccess(): HasMany
    {
        return $this->hasMany(UserApplicationAccess::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }
}
