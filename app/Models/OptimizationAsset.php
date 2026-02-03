<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptimizationAsset extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'site_id',
        'original_name',
        'original_mime',
        'original_size',
        'original_ext',
        'original_path',
        'original_checksum',
        'width',
        'height',
        'output_format',
        'output_path',
        'output_size',
        'savings_percent',
        'status',
        'error_code',
        'error_message',
        'attempts',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public function session()
    {
        return $this->belongsTo(OptimizationSession::class, 'session_id');
    }

    public function site()
    {
        return $this->belongsTo(OptimizationSite::class, 'site_id');
    }

    public function variants()
    {
        return $this->hasMany(OptimizationVariant::class, 'asset_id');
    }
}
