<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    use HasUuids;

    protected $fillable = [
        'code',
        'name',
        'base_url',
        'keycloak_client_id',
        'status',
    ];

    public function userAccess(): HasMany
    {
        return $this->hasMany(UserApplicationAccess::class);
    }
}
