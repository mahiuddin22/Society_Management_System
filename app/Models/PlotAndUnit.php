<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlotAndUnit extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected $table = 'plot_and_units';

    public function plot(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Plot::class, 'plot_id');
    }

    public function member(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function collectors(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collector_plot', 'plot_and_unit_id', 'collector_id')
            ->withTimestamps();
    }

    public function holdingAssignmentKey(): string
    {
        if ($this->holding_no === null || trim((string) $this->holding_no) === '') {
            return 'plot:' . $this->id;
        }

        return json_encode([$this->road_id, (string) $this->holding_no], JSON_THROW_ON_ERROR);
    }

    public static function expandHoldingAssignments(array $plotIds): array
    {
        if (! $plotIds) {
            return [];
        }

        $selected = static::whereKey($plotIds)->get(['id', 'road_id', 'holding_no']);
        $keys = $selected->map(fn ($plot) => $plot->holdingAssignmentKey())->flip();

        return static::whereIn('road_id', $selected->pluck('road_id')->filter(fn ($id) => $id !== null)->unique())
            ->orWhereIn('id', $selected->pluck('id'))
            ->get(['id', 'road_id', 'holding_no'])
            ->filter(fn ($plot) => $keys->has($plot->holdingAssignmentKey()))
            ->pluck('id')->all();
    }

    public function scopeForCollector($query, $collectorId)
    {
        return $query->where(function ($q) use ($collectorId) {
            $q->whereHas('collectors', fn ($c) => $c->whereKey($collectorId))
                ->orWhereHas('road.collectors', fn ($c) => $c->whereKey($collectorId));
        });
    }

    public function road()
    {
        return $this->belongsTo(Road::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function plotType()
    {
        return $this->belongsTo(PlotType::class);
    }
    
    public function bills(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function hasMissingFlatNumbers(): bool
    {
        $slug = $this->plotType?->slug ?? '';
        if (in_array($slug, ['empty-plot', 'under-construction'], true)) {
            return false;
        }

        $tagCount = collect(explode(',', (string) $this->flat_numbers))
            ->map(fn ($f) => trim($f))
            ->filter()
            ->unique()
            ->count();

        return $tagCount === 0 || $tagCount < (int) $this->occupied_flat;
    }

    public function missingFlats(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(MissingFlat::class);
    }
}
