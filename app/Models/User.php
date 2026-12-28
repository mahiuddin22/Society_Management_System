<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uid',
        'name',
        'role',
        'email',
        'phone',
        'username',
        'profile_image',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function deleteWithAssignments(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $roads = Road::where('collector_id', $this->id)->orderBy('id')->lockForUpdate()->get();
            foreach ($roads as $road) {
                $replacement = \Illuminate\Support\Facades\DB::table('collector_road')
                    ->where('road_id', $road->id)
                    ->where('collector_id', '<>', $this->id)
                    ->orderBy('collector_id')
                    ->value('collector_id');
                $road->collector_id = $replacement;
                $road->save();
            }

            // Foreign keys remove only this user's assignment rows.
            $this->delete();
        });
    }

    public function plotAndUnits()
    {
        return $this->hasMany(PlotAndUnit::class, 'user_id');
    }

    public function assignedPlots()
    {
        return $this->belongsToMany(PlotAndUnit::class, 'collector_plot', 'collector_id', 'plot_and_unit_id')
            ->withTimestamps();
    }

    public function assignedRoads()
    {
        return $this->belongsToMany(Road::class, 'collector_road', 'collector_id', 'road_id')
            ->withTimestamps();
    }
}
