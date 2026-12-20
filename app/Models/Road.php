<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Road extends Model
{
    use HasFactory;
    protected $fillable = [
        'number',
    ];

    public function plotAndUnits()
    {
        return $this->hasMany(PlotAndUnit::class);
    }

    public function collectors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collector_road', 'road_id', 'collector_id')
            ->withTimestamps();
    }
}
