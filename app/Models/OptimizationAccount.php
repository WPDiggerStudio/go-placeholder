<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptimizationAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'plan',
        'limits',
    ];

    protected $casts = [
        'limits' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sites()
    {
        return $this->hasMany(OptimizationSite::class, 'account_id');
    }

    public function sessions()
    {
        return $this->hasMany(OptimizationSession::class, 'account_id');
    }
}
