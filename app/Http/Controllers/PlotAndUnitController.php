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
use App\Models\Plot;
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
            $query->forCollector(auth()->id());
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

        // Road Filter (exact road match, normalizing leading zero e.g. 7 -> 07)
        if ($request->filled('road_number')) {
            $roadNum = trim((string) preg_replace('/^road\s*/i', '', trim($request->road_number)));
            $candidates = [strtolower($roadNum)];
            if (ctype_digit($roadNum)) {
                $unpadded = ltrim($roadNum, '0') ?: '0';
                $candidates[] = $unpadded;
                $candidates[] = str_pad($unpadded, 2, '0', STR_PAD_LEFT);
            }
            $candidates = array_values(array_unique($candidates));

            $query->whereHas('road', function ($q) use ($candidates) {
                $q->whereIn(DB::raw('LOWER(TRIM(number))'), $candidates);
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

        // 6. Custom Rate Filter
        if ($request->boolean('custom_rate')) {
            $query->where('is_custom_rate', true);
        }

        // 7. Invalid / Missing Phone Filter
        if ($request->boolean('invalid_phone')) {
            $query->where(function ($q) {
                $q->whereNull('phone')
                    ->orWhere('phone', '')
                    ->orWhere('phone', 'N/A');
                if (DB::getDriverName() === 'mysql') {
                    $q->orWhereRaw("phone NOT REGEXP '^01[3-9][0-9]{8}$'");
                }
            });
        }

        $plotAndUnits = $query->paginate(30)->withQueryString();

        // Auxiliary data for filter dropdowns & metric cards
        $plotTypes = PlotType::withCount('plotAndUnits')->get();
        $roadsQuery = Road::orderBy('number');
        if (auth()->user()?->role === 'collector') {
            $roadsQuery->whereIn('id', PlotAndUnit::forCollector(auth()->id())->select('road_id'));
        }
        $roads = $roadsQuery->get();

        $pageTitle = 'Units & Members';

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
        $road = Road::findOrFail($validated['road']);
        $plotType = PlotType::findOrFail($validated['plot_type']);

        try {
            $plotAndUnit = DB::transaction(function () use ($validated, $road, $plotType) {
                $slug = $plotType->slug;
                $isEmptyPlot = ($slug === 'empty-plot');
                $status = $isEmptyPlot ? 'Hold' : $validated['status'];
                $occupied = (int) ($validated['occupied_flat'] ?? 0);
                $collectionType = $occupied > 1 ? 'Group' : ($validated['collection_type'] ?? 'Individual');
                $rate = (float) ($validated['collection_rate'] ?? 0);
                $discount = (float) ($validated['discount'] ?? 0);
                $totalAmount = $isEmptyPlot ? 0.00 : (float) ($validated['collection_amount'] ?? 0);
                $billingUnits = ($slug === 'under-construction') ? 1 : ($occupied > 0 ? $occupied : 1);
                $expectedStd = $isEmptyPlot ? 0.00 : max(0.00, ((float) $plotType->fees * $billingUnits) - $discount);
                $isCustomRate = !$isEmptyPlot && abs($totalAmount - $expectedStd) > 0.01;

                $plot = Plot::firstOrCreate(
                    [
                        'road_id' => $validated['road'],
                        'holding_no' => $validated['holding_no'],
                    ],
                    [
                        'plot_type_id' => $validated['plot_type'],
                        'building_name' => $validated['building_name'] ?? null,
                        'total_flat' => $validated['total_flat'] ?? 0,
                        'status' => $status,
                    ]
                );

                if (($validated['total_flat'] ?? 0) > $plot->total_flat) {
                    $plot->update(['total_flat' => $validated['total_flat']]);
                }

                $uniqueId = $this->buildUniqueId($road->number, $validated['holding_no'], $validated['flat_no'] ?? null, $slug);
                $user = $this->resolveOrCreateMemberUser(
                    $validated['phone'],
                    $validated['name'],
                    $validated['email'] ?? null,
                    $uniqueId
                );

                return PlotAndUnit::create([
                    'plot_id'         => $plot->id,
                    'user_id'         => $user?->id,
                    'plot_type_id'    => $validated['plot_type'],
                    'road_id'         => $validated['road'],
                    'holding_no'      => $validated['holding_no'],
                    'building_name'   => $validated['building_name'] ?? $plot->building_name,
                    'total_flat'      => $validated['total_flat'] ?? 0,
                    'occupied_flat'   => $occupied,
                    'flat_numbers'    => $validated['flat_numbers'] ?? null,
                    'collection_type' => $collectionType,

                    // Contact Representative
                    'name'            => $validated['name'] ?? 'N/A',
                    'flat_no'         => $validated['flat_no'] ?? null,
                    'phone'           => $validated['phone'] ?? 'N/A',
                    'email'           => $validated['email'] ?? null,
                    'unique_id'       => $uniqueId,

                    // Financials
                    'collection_rate' => $rate,
                    'is_custom_rate'  => $isCustomRate,
                    'discount'        => $discount,
                    'total_amount'    => $totalAmount,
                    'status'          => $status,
                ]);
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
        $road = Road::findOrFail($validated['road']);
        $plotType = PlotType::findOrFail($validated['plot_type']);

        try {
            DB::transaction(function () use ($validated, $plotAndUnit, $road, $plotType) {
                $slug = $plotType->slug;
                $isEmptyPlot = ($slug === 'empty-plot');
                $status = $isEmptyPlot ? 'Hold' : $validated['status'];
                $occupied = (int) ($validated['occupied_flat'] ?? 0);
                $collectionType = $occupied > 1 ? 'Group' : ($validated['collection_type'] ?? 'Individual');
                $rate = (float) ($validated['collection_rate'] ?? 0);
                $discount = (float) ($validated['discount'] ?? 0);
                $totalAmount = $isEmptyPlot ? 0.00 : (float) ($validated['collection_amount'] ?? 0);
                $billingUnits = ($slug === 'under-construction') ? 1 : ($occupied > 0 ? $occupied : 1);
                $expectedStd = $isEmptyPlot ? 0.00 : max(0.00, ((float) $plotType->fees * $billingUnits) - $discount);
                $isCustomRate = !$isEmptyPlot && abs($totalAmount - $expectedStd) > 0.01;

                $plot = Plot::firstOrCreate(
                    [
                        'road_id' => $validated['road'],
                        'holding_no' => $validated['holding_no'],
                    ],
                    [
                        'plot_type_id' => $validated['plot_type'],
                        'building_name' => $validated['building_name'] ?? null,
                        'total_flat' => $validated['total_flat'] ?? 0,
                        'status' => $status,
                    ]
                );

                $uniqueId = $this->buildUniqueId($road->number, $validated['holding_no'], $validated['flat_no'] ?? null, $slug, $plotAndUnit->id);
                $user = $this->resolveOrCreateMemberUser(
                    $validated['phone'],
                    $validated['name'],
                    $validated['email'] ?? null,
                    $uniqueId
                );

                $plotAndUnit->update([
                    'plot_id'         => $plot->id,
                    'user_id'         => $user?->id,
                    'plot_type_id'    => $validated['plot_type'],
                    'road_id'         => $validated['road'],
                    'holding_no'      => $validated['holding_no'],
                    'building_name'   => $validated['building_name'] ?? null,
                    'total_flat'      => $validated['total_flat'] ?? 0,
                    'occupied_flat'   => $occupied,
                    'flat_numbers'    => $validated['flat_numbers'] ?? null,
                    'collection_type' => $collectionType,

                    // Contact Representative
                    'name'            => $validated['name'],
                    'flat_no'         => $validated['flat_no'] ?? null,
                    'phone'           => $validated['phone'],
                    'email'           => $validated['email'] ?? null,
                    'unique_id'       => $uniqueId,

                    // Financials
                    'collection_rate' => $rate,
                    'is_custom_rate'  => $isCustomRate,
                    'discount'        => $discount,
                    'total_amount'    => $totalAmount,
                    'status'          => $status,
                ]);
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
                $query->forCollector(auth()->id());
            })
            ->findOrFail($id);
        return view('admin.plot_and_units.view', compact('plotAndUnit'));
    }

    public function destroy(int $id)
    {
        $plotAndUnit = PlotAndUnit::findOrFail($id);
        $userId = $plotAndUnit->user_id;
        $plotAndUnit->delete();

        if ($userId) {
            $user = User::where('id', $userId)->where('role', 'member')->first();
            if ($user && !$user->plotAndUnits()->exists()) {
                $user->delete();
            }
        }

        return redirect()->route('admin.plot-and-units.index')->with('success', 'Data deleted successfully.');
    }

    private function buildUniqueId(string $roadNumber, string $holdingNo, ?string $flatNo, string $slug, ?int $ignoreId = null): string
    {
        $suffix = match ($slug) {
            'empty-plot' => 'EMT',
            'under-construction' => 'CONS',
            default => $flatNo ? preg_replace('/[^A-Za-z0-9]/', '', $flatNo) : 'MAIN',
        };
        $cleanHolding = preg_replace('/[^A-Za-z0-9]/', '', $holdingNo);
        $base = substr("UTR03-{$roadNumber}-{$cleanHolding}-{$suffix}", 0, 24);
        $final = $base;
        $counter = 2;

        while (PlotAndUnit::where('unique_id', $final)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $tag = '-' . $counter++;
            $final = substr($base, 0, 30 - strlen($tag)) . $tag;
        }

        return $final;
    }

    private function resolveOrCreateMemberUser(?string $phone, string $name, ?string $email, string $uniqueId): ?User
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return null;
        }

        $user = User::where('phone', $phone)->first();
        if ($user) {
            return $user;
        }

        return User::create([
            'role' => 'member',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'uid' => $uniqueId,
            'password' => Hash::make(Str::random(32)),
        ]);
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
