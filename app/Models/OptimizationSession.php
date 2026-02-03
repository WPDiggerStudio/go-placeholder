<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptimizationSession extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'account_id',
        'user_id',
        'guest_token',
        'settings',
        'share_token',
        'share_expires_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'share_expires_at' => 'datetime',
    ];

    public function assets()
    {
        return $this->hasMany(OptimizationAsset::class, 'session_id');
    }
}
