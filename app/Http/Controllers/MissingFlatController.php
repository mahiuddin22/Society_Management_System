<?php

namespace App\Http\Controllers;

use App\Models\MissingFlat;
use App\Models\PlotAndUnit;
use App\Exports\ReportExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class MissingFlatController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->visiblePlots()->with(['road', 'missingFlats', 'plot'])
            ->whereIn('id', function ($sub) {
                $sub->selectRaw('MIN(id)')
                    ->from('plot_and_units')
                    ->whereNotNull('plot_id')
                    ->groupBy('plot_id');
            })
            ->whereHas('plot', function ($pq) {
                $pq->whereRaw('plots.total_flat > COALESCE((SELECT SUM(u.occupied_flat) FROM plot_and_units u WHERE u.plot_id = plots.id), 0)');
            });
        if ($request->filled('road_id')) {
            $query->where('road_id', $request->integer('road_id'));
        }
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(fn ($q) => $q->where('holding_no', 'like', "%{$search}%")
                ->orWhere('building_name', 'like', "%{$search}%"));
        }
        $query->orderBy('road_id')->orderBy('holding_no');
        $export = strtolower((string) $request->query('export'));
        if (in_array($export, ['csv', 'xlsx'], true)) {
            $rows = (clone $query)->get()->map(function ($plot) {
                $plotTotal = (int) ($plot->plot?->total_flat ?? $plot->total_flat ?? 0);
                $plotOccupied = $plot->plot_id
                    ? (int) PlotAndUnit::where('plot_id', $plot->plot_id)->sum('occupied_flat')
                    : (int) ($plot->occupied_flat ?? 0);
                return [
                    $plot->road?->number,
                    $plot->holding_no,
                    $plot->building_name,
                    $plotTotal,
                    $plotOccupied,
                    max(0, $plotTotal - $plotOccupied),
                    $plot->missingFlats->pluck('flat_number')->implode(', '),
                    $plot->missingFlats->first(fn ($flat) => filled($flat->note))?->note,
                ];
            })->all();
            $headings = ['Road', 'Holding', 'Building', 'Total Flats', 'Occupied', 'Missing', 'Missing Unit Numbers', 'Important Note'];
            $format = $export === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX;
            return Excel::download(new ReportExport($headings, $rows), 'missing-flats.'.($export === 'csv' ? 'csv' : 'xlsx'), $format);
        }
        $plots = $query->paginate(30)->withQueryString();
        $plotSums = PlotAndUnit::whereIn('plot_id', $plots->getCollection()->pluck('plot_id')->filter())
            ->select('plot_id', DB::raw('SUM(occupied_flat) as occupied_sum'))
            ->groupBy('plot_id')
            ->pluck('occupied_sum', 'plot_id');
        $plots->getCollection()->each(function ($unit) use ($plotSums) {
            if ($unit->plot) {
                $unit->total_flat = (int) $unit->plot->total_flat;
                $unit->occupied_flat = (int) ($plotSums[$unit->plot_id] ?? $unit->occupied_flat);
            }
        });
        $roads = $this->visiblePlots()->with('road')->get()->pluck('road')->filter()->unique('id')->sortBy('number');

        return view('admin.missing_flats.index', compact('plots', 'roads'));
    }

    public function create(Request $request)
    {
        $plots = $this->visiblePlots()->with(['road', 'missingFlats', 'plot'])
            ->whereIn('id', function ($sub) {
                $sub->selectRaw('MIN(id)')
                    ->from('plot_and_units')
                    ->whereNotNull('plot_id')
                    ->groupBy('plot_id');
            })
            ->whereHas('plot', function ($pq) {
                $pq->whereRaw('plots.total_flat > COALESCE((SELECT SUM(u.occupied_flat) FROM plot_and_units u WHERE u.plot_id = plots.id), 0)');
            })
            ->orderBy('road_id')->orderBy('holding_no')->get();

        return view('admin.missing_flats.create', [
            'plots' => $plots,
            'selectedPlotId' => $request->query('plot'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'plot_and_unit_id' => ['required', 'integer', 'exists:plot_and_units,id'],
            'flat_numbers' => ['required', 'array', 'min:1'],
            'flat_numbers.*' => ['required', 'string', 'max:30'],
            'missing_flat_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $flatNumbers = collect($validated['flat_numbers'])
            ->map(fn ($number) => strtoupper(trim($number)))
            ->filter()->unique()->values();

        if ($flatNumbers->isEmpty()) {
            throw ValidationException::withMessages(['flat_numbers' => 'Add at least one flat number.']);
        }

        DB::transaction(function () use ($validated, $flatNumbers) {
            $plot = $this->visiblePlots()->with('plot')->whereKey($validated['plot_and_unit_id'])->lockForUpdate()->firstOrFail();
            $plotTotal = (int) ($plot->plot?->total_flat ?? $plot->total_flat);
            $plotOccupied = $plot->plot_id
                ? (int) PlotAndUnit::where('plot_id', $plot->plot_id)->sum('occupied_flat')
                : (int) $plot->occupied_flat;
            $missingCount = max(0, $plotTotal - $plotOccupied);
            $existing = MissingFlat::where('plot_and_unit_id', $plot->id)->pluck('flat_number');
            $availableToRegister = max(0, $missingCount - $existing->count());

            if ($flatNumbers->count() > $availableToRegister) {
                throw ValidationException::withMessages([
                    'flat_numbers' => "This plot has room to register {$availableToRegister} more missing flat number(s).",
                ]);
            }

            $duplicates = $flatNumbers->intersect($existing->map(fn ($number) => strtoupper($number)));
            if ($duplicates->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'flat_numbers' => 'Already registered: '.$duplicates->implode(', '),
                ]);
            }

            foreach ($flatNumbers as $flatNumber) {
                MissingFlat::create([
                    'plot_and_unit_id' => $plot->id,
                    'flat_number' => $flatNumber,
                    'note' => $validated['missing_flat_note'] ?? null,
                ]);
            }
        });

        return redirect()->route('admin.missing-flats.index')->with('success', 'Missing flat numbers added successfully.');
    }

    public function edit(PlotAndUnit $plot)
    {
        abort_unless($this->visiblePlots()->whereKey($plot->id)->exists(), 404);
        $plot->load(['road', 'missingFlats']);
        return view('admin.missing_flats.create', [
            'plots' => collect([$plot]),
            'selectedPlotId' => $plot->id,
            'editing' => true,
        ]);
    }

    public function update(Request $request, PlotAndUnit $plot)
    {
        abort_unless($this->visiblePlots()->whereKey($plot->id)->exists(), 404);
        $validated = $request->validate([
            'flat_numbers' => ['nullable', 'array'],
            'flat_numbers.*' => ['required', 'string', 'max:30'],
            'missing_flat_note' => ['nullable', 'string', 'max:5000'],
        ]);
        $flatNumbers = collect($validated['flat_numbers'] ?? [])->map(fn ($n) => strtoupper(trim($n)))->filter()->unique()->values();

        DB::transaction(function () use ($plot, $flatNumbers, $validated) {
            $lockedPlot = $this->visiblePlots()->with('plot')->whereKey($plot->id)->lockForUpdate()->firstOrFail();
            $plotTotal = (int) ($lockedPlot->plot?->total_flat ?? $lockedPlot->total_flat);
            $plotOccupied = $lockedPlot->plot_id
                ? (int) PlotAndUnit::where('plot_id', $lockedPlot->plot_id)->sum('occupied_flat')
                : (int) $lockedPlot->occupied_flat;
            $missingCount = max(0, $plotTotal - $plotOccupied);
            if ($flatNumbers->count() > $missingCount) {
                throw ValidationException::withMessages(['flat_numbers' => "This plot has only {$missingCount} missing flat(s)."]);
            }
            MissingFlat::where('plot_and_unit_id', $lockedPlot->id)->delete();
            foreach ($flatNumbers as $flatNumber) {
                MissingFlat::create([
                    'plot_and_unit_id' => $lockedPlot->id,
                    'flat_number' => $flatNumber,
                    'note' => $validated['missing_flat_note'] ?? null,
                ]);
            }
        });

        return redirect()->route('admin.missing-flats.index')->with('success', 'Missing flat units updated successfully.');
    }

    private function visiblePlots()
    {
        $query = PlotAndUnit::query();

        if (auth()->user()?->role === 'collector') {
            $query->forCollector(auth()->id());
        }

        return $query;
    }
}
