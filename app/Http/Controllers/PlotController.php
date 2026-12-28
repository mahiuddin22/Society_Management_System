<?php

namespace App\Http\Controllers;

use App\Models\Plot;
use App\Models\PlotType;
use App\Models\Road;
use Illuminate\Http\Request;

class PlotController extends Controller
{
    public function index(Request $request)
    {
        $query = Plot::with(['road', 'plotType', 'units.plotType'])
            ->withCount('units')
            ->withSum('units as occupied_sum', 'occupied_flat')
            ->withSum('units as monthly_total_sum', 'total_amount');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('holding_no', 'like', "%{$search}%")
                    ->orWhere('building_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('road_id')) {
            $query->where('road_id', $request->integer('road_id'));
        }

        if ($request->filled('plot_type_id')) {
            $query->where('plot_type_id', $request->integer('plot_type_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->boolean('missing_only')) {
            $query->whereRaw('total_flat > COALESCE((SELECT SUM(occupied_flat) FROM plot_and_units WHERE plot_and_units.plot_id = plots.id), 0)');
        }

        $plots = $query->orderBy('road_id')->orderBy('holding_no')->paginate(30)->withQueryString();

        $summary = [
            'total_plots' => Plot::count(),
            'active_plots' => Plot::where('status', 'Active')->count(),
            'hold_plots' => Plot::where('status', 'Hold')->count(),
            'missing_plots' => Plot::whereRaw('total_flat > COALESCE((SELECT SUM(occupied_flat) FROM plot_and_units WHERE plot_and_units.plot_id = plots.id), 0)')->count(),
            'total_flats' => (int) Plot::sum('total_flat'),
        ];

        $roads = Road::orderBy('number')->get();
        $plotTypes = PlotType::orderBy('name')->get();
        $pageTitle = 'Plots Overview';

        return view('admin.plots.index', compact('plots', 'summary', 'roads', 'plotTypes', 'pageTitle'));
    }

    public function show(Plot $plot)
    {
        $plot->load(['road', 'plotType', 'units.user']);
        $pageTitle = 'Plot Details';

        return view('admin.plots.show', compact('plot', 'pageTitle'));
    }
}
