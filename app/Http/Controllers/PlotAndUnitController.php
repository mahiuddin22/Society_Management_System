<?php

#TODO:: Need to work on User 

namespace App\Http\Controllers;

use App\Http\Requests\StorePlotAndUnitRequest;
use App\Http\Requests\UpdatePlotAndUnitRequest;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use App\Imports\MembersImport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\PlotAndUnit;
use App\Models\PlotType;
use App\Models\Road;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class PlotAndUnitController extends Controller
{
    public function index(Request $request)
    {
        $query = PlotAndUnit::with(['road', 'plotType', 'user'])->orderByDesc('id');

        if (auth()->user()?->role === 'collector') {
            $query->whereHas('road', function ($roadQuery) {
                $roadQuery->where('collector_id', auth()->id());
            });
        }

        // 1. Keyword Search: Holding No, Contact Name, Phone, or UID
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('holding_no', 'LIKE', "%{$search}%")
                    ->orWhere('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('unique_id', 'LIKE', "%{$search}%");
            });
        }

        // Road Filter (by road number from input or datalist)
        if ($request->filled('road_number')) {
            $roadNum = trim($request->road_number);
            $query->whereHas('road', function ($q) use ($roadNum) {
                $q->where('number', 'LIKE', "%{$roadNum}%");
            });
        }

        // 3. Plot Type Filter
        if ($request->filled('plot_type_id')) {
            $query->where('plot_type_id', $request->plot_type_id);
        }

        // 4. Collection Mode Filter
        if ($request->filled('collection_type')) {
            $query->where('collection_type', $request->collection_type);
        }

        // 5. Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $plotAndUnits = $query->paginate(30)->withQueryString();

        // Auxiliary data for filter dropdowns & metric cards
        $plotTypes = PlotType::withCount('plotAndUnits')->get();
        $roadsQuery = Road::orderBy('number');
        if (auth()->user()?->role === 'collector') {
            $roadsQuery->where('collector_id', auth()->id());
        }
        $roads = $roadsQuery->get();

        $pageTitle = 'Plot Management';

        return view('admin.plot_and_units.index', compact('plotAndUnits', 'plotTypes', 'roads', 'pageTitle'));
    }

    public function create()
    {
        $plotTypes  = PlotType::whereStatus('Active')->get(['id', 'name', 'slug', 'fees']);
        $rates      = $plotTypes->pluck('amount', 'id')->toArray();
        $roads      = Road::get();
        $pageTitle  = '';
        return view('admin.plot_and_units.create', compact('plotTypes', 'rates', 'roads', 'pageTitle'));
    }

    public function store(StorePlotAndUnitRequest $request)
    {
        $validated = $request->validated();
        $road = Road::find($validated['road']);

        try {
            $plotAndUnit = DB::transaction(function () use ($validated, $road) {
                $plotAndUnit = PlotAndUnit::create([
                    'plot_type_id'    => $validated['plot_type'],
                    'road_id'         => $validated['road'],
                    'holding_no'      => $validated['holding_no'],
                    'building_name'   => $validated['building_name'] ?? null,
                    'total_flat'      => $validated['total_flat'] ?? 0,
                    'occupied_flat'   => $validated['occupied_flat'] ?? 0,
                    'flat_numbers'    => $validated['flat_numbers'] ?? null,
                    'collection_type' => $validated['collection_type'] ?? null,

                    // Contact Representative
                    'name'            => $validated['name'] ?? 'N/A',
                    'flat_no'         => $validated['flat_no'] ?? null,
                    'phone'           => $validated['phone'] ?? 'N/A',
                    'email'           => $validated['email'] ?? null,
                    'unique_id'       => 'UTR03'
                        . '-'
                        . $road->number
                        . $validated['holding_no']
                        . '-'
                        . match (true) {
                            ($validated['occupied_flat'] == 0 || $validated['occupied_flat'] == null) && $validated['plot_type'] == 2 => 'CONS',
                            ($validated['occupied_flat'] == 0 || $validated['occupied_flat'] == null) && $validated['plot_type'] == 1 => 'EMT',
                            default => $validated['flat_no'],
                        },

                    // Financials
                    'collection_rate' => $validated['collection_rate'] ?? 0,
                    'discount'        => $validated['discount'] ?? 0,
                    'total_amount'    => $validated['collection_amount'] ?? 0,
                    'status'          => $validated['status'],
                ]);

                User::updateOrCreate(
                    ['phone' => $validated['phone']],
                    [
                        'role'  => 'member',
                        'name'  => $validated['name'],
                        'email' => $validated['email'],
                        'password' => Hash::make(Str::random(10)),
                        'phone' => $validated['phone'],
                        'uid' => 'UTR03'
                            . '-'
                            . $road->number
                            . $validated['holding_no']
                            . '-'
                            . match (true) {
                                ($validated['occupied_flat'] == 0 || $validated['occupied_flat'] == null) && $validated['plot_type'] == 2 => 'CONS',
                                ($validated['occupied_flat'] == 0 || $validated['occupied_flat'] == null) && $validated['plot_type'] == 1 => 'EMT',
                                default => $validated['flat_no'],
                            },
                    ]
                );

                return $plotAndUnit;
            });
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.plot-and-units.show', $plotAndUnit->id)->with('success', 'Building updated successfully.');
        // return redirect()->route('admin.plot-and-units.index')->with('success', 'Data created successfully.');
    }

    public function edit(int $id)
    {
        $pageTitle = '';
        $plotAndUnit = PlotAndUnit::findOrFail($id);
        $plotTypes   = PlotType::where('status', 'Active')->get(['id', 'name', 'slug', 'fees']);
        $rates       = $plotTypes->pluck('fees', 'id')->toArray();
        $roads       = Road::all();

        return view('admin.plot_and_units.edit', compact('plotAndUnit', 'plotTypes', 'rates', 'roads', 'pageTitle'));
    }

    public function update(UpdatePlotAndUnitRequest $request, int $id)
    {

        #TODO::Some infomation can't update when payment cycle started.

        $validated = $request->validated();
        $plotAndUnit = PlotAndUnit::findOrFail($id);
        $road = Road::find($validated['road']);

        try {
            DB::transaction(function () use ($validated, $plotAndUnit, $road) {
                $plotAndUnit->update([
                    'plot_type_id'    => $validated['plot_type'],
                    'road_id'         => $validated['road'],
                    'holding_no'      => $validated['holding_no'],
                    'building_name'   => $validated['building_name'] ?? null,
                    'total_flat'      => $validated['total_flat'] ?? 0,
                    'occupied_flat'   => $validated['occupied_flat'] ?? 0,
                    'flat_numbers'    => $validated['flat_numbers'] ?? null,
                    'collection_type' => $validated['collection_type'] ?? null,

                    // Contact Representative
                    'name'            => $validated['name'],
                    'flat_no'         => $validated['flat_no'] ?? null,
                    'phone'           => $validated['phone'],
                    'email'           => $validated['email'] ?? null,
                    'unique_id'       => 'UTR03'
                        . '-'
                        . $road->number
                        . $validated['holding_no']
                        . '-'
                        . match (true) {
                            ($validated['occupied_flat'] == 0 || $validated['occupied_flat'] == null) && $validated['plot_type'] == 2 => 'CONS',
                            ($validated['occupied_flat'] == 0 || $validated['occupied_flat'] == null) && $validated['plot_type'] == 1 => 'EMT',
                            default => $validated['flat_no'],
                        },

                    // Financials
                    'collection_rate' => $validated['collection_rate'] ?? 0,
                    'discount'        => $validated['discount'] ?? 0,
                    'total_amount'    => $validated['collection_amount'] ?? 0,
                    'status'          => $validated['status'],
                ]);

                // Sync User record
                User::updateOrCreate(
                    ['phone' => $validated['phone']],
                    [
                        'role'  => 'member',
                        'name'  => $validated['name'],
                        'password' => Hash::make(Str::random(10)),
                        'email' => $validated['email'] ?? null,
                        'phone' => $validated['phone'],
                        'uid' => 'UTR03'
                            . '-'
                            . $road->number
                            . $validated['holding_no']
                            . '-'
                            . match (true) {
                                ($validated['occupied_flat'] == 0 || $validated['occupied_flat'] == null) && $validated['plot_type'] == 2 => 'CONS',
                                ($validated['occupied_flat'] == 0 || $validated['occupied_flat'] == null) && $validated['plot_type'] == 1 => 'EMT',
                                default => $validated['flat_no'],
                            },
                    ]
                );
            });
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.plot-and-units.show', $id)->with('success', 'Building updated successfully.');
    }

    public function show(int $id)
    {
        $plotAndUnit = PlotAndUnit::with(['road', 'plotType'])
            ->when(auth()->user()?->role === 'collector', function ($query) {
                $query->whereHas('road', function ($roadQuery) {
                    $roadQuery->where('collector_id', auth()->id());
                });
            })
            ->findOrFail($id);
        return view('admin.plot_and_units.view', compact('plotAndUnit'));
    }

    public function destroy(int $id)
    {
        $plotAndUnit = PlotAndUnit::findOrFail($id);
        $user = User::where('phone', $plotAndUnit->phone)->first();
        if ($user) {
            $user->delete();
        }
        $plotAndUnit->delete();
        return redirect()->route('admin.plot-and-units.index')->with('success', 'Data deleted successfully.');
    }

    public function bulkUpload()
    {
        $pageTitle = 'Bulk Upload';
        return view('admin.plot_and_units.bulk-upload', compact('pageTitle'));
    }

    public function bulkUploadStore(Request $request)
    {
        $request->validate([
            'file'   => 'required|file|mimes:xlsx,xls,csv|max:30720',
            'job_id' => 'required|uuid',
        ]);

        $jobId = $request->input('job_id');
        $file = $request->file('file');
        $directory = storage_path('app/imports');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $fileName = time() . '_' . $file->getClientOriginalName();
        $file->move($directory, $fileName);
        $fullPath = $directory . DIRECTORY_SEPARATOR . $fileName;

        // Quick row count using PhpSpreadsheet (total row count for accurate % calculation)
        $totalRows = 0;
        $activeSheetIndex = 0;
        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
            $activeSheetIndex = $spreadsheet->getActiveSheetIndex();
            $totalRows = max(0, $spreadsheet->getActiveSheet()->getHighestDataRow() - 1);
        } catch (\Exception $e) {
            $totalRows = 1000; // fallback estimate
        }

        // Initialize progress state in cache
        Cache::put("import_progress_{$jobId}", [
            'total'      => $totalRows,
            'processed'  => 0,
            'success'    => 0,
            'skipped'    => 0,
            'errors'     => [],
            'status'     => 'processing',
            'percentage' => 0,
        ], 600);

        try {
            Excel::import(new \App\Imports\MembersImport($jobId, $activeSheetIndex), $fullPath);

            // Fetch final stats
            $finalProgress = Cache::get("import_progress_{$jobId}", []);
            $finalProgress['percentage'] = 100;
            $finalProgress['status']     = 'completed';
            Cache::put("import_progress_{$jobId}", $finalProgress, 600);

            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }

            return response()->json([
                'status' => 'completed',
                'data'   => $finalProgress,
            ]);
        } catch (\Exception $e) {
            $errData = Cache::get("import_progress_{$jobId}", []);
            $errData['status'] = 'failed';
            $errData['errors'][] = $e->getMessage();
            Cache::put("import_progress_{$jobId}", $errData, 300);

            return response()->json([
                'status'  => 'failed',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getBulkUploadProgress(Request $request)
    {
        $jobId = $request->get('job_id');
        $progress = Cache::get("import_progress_{$jobId}", [
            'percentage' => 0,
            'status'     => 'starting',
            'processed'  => 0,
            'total'      => 0,
            'success'    => 0,
            'skipped'    => 0,
            'errors'     => []
        ]);

        return response()->json($progress);
    }
}
