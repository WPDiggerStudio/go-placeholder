<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptimizationSite extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'url',
        'public_key',
        'secret_hash',
        'status',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(OptimizationAccount::class, 'account_id');
    }

    public function assets()
    {
        return $this->hasMany(OptimizationAsset::class, 'site_id');
    }
}
