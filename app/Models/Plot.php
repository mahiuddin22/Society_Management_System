<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plot extends Model
{
    use HasFactory;

    protected $fillable = [
        'road_id',
        'plot_type_id',
        'holding_no',
        'building_name',
        'total_flat',
        'status',
    ];

    public function road(): BelongsTo
    {
        return $this->belongsTo(Road::class);
    }

    public function plotType(): BelongsTo
    {
        return $this->belongsTo(PlotType::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(PlotAndUnit::class, 'plot_id');
    }

    public function getOccupiedFlatTotalAttribute(): int
    {
        return (int) $this->units()->sum('occupied_flat');
    }

    public function getMissingFlatCountAttribute(): int
    {
        return max(0, (int) $this->total_flat - $this->occupied_flat_total);
    }
}
