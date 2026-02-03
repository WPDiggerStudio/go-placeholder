<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptimizationVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id',
        'variant_key',
        'settings',
        'output_path',
        'output_size',
    ];

    protected $casts = [
        'settings' => 'array',
    ];

    public function asset()
    {
        return $this->belongsTo(OptimizationAsset::class, 'asset_id');
    }
}
