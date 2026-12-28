<?php

namespace App\Imports;

use App\Models\Plot;
use App\Models\PlotAndUnit;
use App\Models\PlotType;
use App\Models\Road;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MembersImport implements ToCollection, WithHeadingRow, WithChunkReading, WithMultipleSheets
{
    protected string $jobId;
    protected int $sheetIndex;
    protected array $roadCache = [];
    protected array $roadExactCache = [];
    protected array $plotTypeCache = [];
    protected array $plotCache = [];
    protected array $existingUnits = [];
    protected array $processedInThisRun = [];
    protected array $usedUniqueIds = [];
    protected array $usersByPhone = [];

    public function __construct(string $jobId, int $sheetIndex = 0)
    {
        $this->jobId = $jobId;
        $this->sheetIndex = $sheetIndex;

        Road::all(['id', 'number'])->each(function ($r) {
            $exact = strtolower(trim($r->number));
            $stripped = strtolower(trim((string) preg_replace('/^road\s*/i', '', $r->number)));
            $this->roadExactCache[$exact] = $r->id;
            $this->roadExactCache[$stripped] = $r->id;

            $cleaned = (string) preg_replace('/[^0-9]/', '', $r->number);
            if ($cleaned !== '' && !isset($this->roadCache[$cleaned])) {
                $this->roadCache[$cleaned] = $r->id;
            }
        });

        PlotType::all(['id', 'name', 'slug', 'fees'])->each(function ($pt) {
            $this->plotTypeCache[strtolower(trim($pt->name))] = $pt;
        });

        Plot::all(['id', 'road_id', 'holding_no'])->each(function ($p) {
            $this->plotCache[$p->road_id . '|' . $this->normalizeHolding((string) $p->holding_no)] = $p->id;
        });

        PlotAndUnit::query()->get(['id', 'road_id', 'holding_no', 'flat_no', 'unique_id', 'phone', 'user_id'])->each(function ($u) {
            $this->usedUniqueIds[(string) $u->unique_id] = true;
            $unitKey = $this->unitKey((int) $u->road_id, (string) $u->holding_no, $u->flat_no);
            $this->existingUnits[$unitKey] = [
                'id'      => $u->id,
                'phone'   => (string) ($u->phone ?? ''),
                'user_id' => $u->user_id,
            ];
        });

        User::where('role', 'member')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get(['id', 'phone'])
            ->each(function ($u) {
                $this->usersByPhone[(string) $u->phone] = $u->id;
            });
    }

    /** Import only the worksheet used by the row counter. */
    public function sheets(): array
    {
        return [$this->sheetIndex => $this];
    }

    public function collection(Collection $rows)
    {
        $progress = Cache::get("import_progress_{$this->jobId}", [
            'total'      => 0,
            'processed'  => 0,
            'success'    => 0,
            'skipped'    => 0,
            'errors'     => [],
            'status'     => 'processing',
            'percentage' => 0,
        ]);

        $now = now();

        DB::transaction(function () use ($rows, &$progress, $now) {
            $records = [];

            foreach ($rows as $row) {
                $progress['processed']++;

                $holdingNo   = trim((string) ($row['holding_no'] ?? $row['holding'] ?? ''));
                $contactName = trim((string) ($row['contact_person_name'] ?? $row['name'] ?? ''));

                if ($holdingNo === '' && $contactName === '') {
                    $progress['skipped']++;
                    continue;
                }

                $rawRoad = (string) ($row['road'] ?? '');
                $roadId = $this->resolveRoadId($rawRoad);

                $rawFlatNo = $row['person_flat_no'] ?? null;
                if ($rawFlatNo === null || trim((string) $rawFlatNo) === '') {
                    $rawFlatNo = $row['flat_numbers'] ?? null;
                }
                $flatNo = ($rawFlatNo === null || trim((string) $rawFlatNo) === '')
                    ? null
                    : trim((string) $rawFlatNo);

                // Skip duplicate (road_id, holding_no, flat_no) within the same import file
                $unitKey = $this->unitKey($roadId, $holdingNo, $flatNo);
                if (isset($this->processedInThisRun[$unitKey])) {
                    $progress['skipped']++;
                    continue;
                }

                $rawPlotType = trim((string) ($row['plot_type'] ?? ''));

                try {
                    $plotType = $this->resolvePlotType($rawPlotType);
                    $slug = $plotType->slug;
                    $isEmptyPlot = ($slug === 'empty-plot');

                    $rawPhone = (string) ($row['person_phone'] ?? $row['phone'] ?? '');
                    $phone    = $this->formatPhoneNumber($rawPhone);
                    $email    = !empty($row['person_email']) ? substr(trim((string) $row['person_email']), 0, 254) : null;

                    $totalFlat    = isset($row['total_flat']) && is_numeric($row['total_flat']) ? (int) $row['total_flat'] : 0;
                    $excelOccupied = isset($row['occupied_flat']) && is_numeric($row['occupied_flat']) ? (int) $row['occupied_flat'] : 0;
                    $excelCollectionType = strtolower(trim((string) ($row['collection_type'] ?? '')));
                    $flatNumbers  = !empty($row['flat_numbers']) ? trim((string) $row['flat_numbers']) : null;
                    $flatTags     = $flatNumbers
                        ? collect(explode(',', $flatNumbers))->map(fn ($f) => strtoupper(trim($f)))->filter()->unique()->values()
                        : collect();

                    if ($isEmptyPlot) {
                        $occupiedFlat = 0;
                    } elseif ($flatTags->isNotEmpty()) {
                        if ($excelCollectionType === 'group' && $excelOccupied > 1 && $flatTags->count() <= 1) {
                            $occupiedFlat = $excelOccupied;
                        } else {
                            $occupiedFlat = $flatTags->count();
                        }
                        $flatNumbers = $flatTags->implode(',');
                    } elseif ($flatNo !== null) {
                        $occupiedFlat = ($excelCollectionType === 'group' && $excelOccupied > 1) ? $excelOccupied : 1;
                    } elseif ($slug === 'under-construction') {
                        $occupiedFlat = 1;
                    } else {
                        $occupiedFlat = $excelOccupied;
                    }

                    $collectionType = $occupiedFlat > 1 ? 'Group' : 'Individual';
                    $collectionRate = isset($row['collection_rate']) && is_numeric($row['collection_rate']) ? (float) $row['collection_rate'] : 0.00;
                    $discount       = isset($row['discount']) && is_numeric($row['discount']) ? (float) $row['discount'] : 0.00;

                    $hasCollectionAmount = isset($row['collection_amount']) && is_numeric($row['collection_amount']);
                    $totalAmount = $isEmptyPlot
                        ? 0.00
                        : ($hasCollectionAmount
                            ? (float) $row['collection_amount']
                            : max(0.00, ($collectionRate * max(1, $occupiedFlat)) - $discount));

                    // If Excel put the row total into collection_rate for multi-flat rows, normalize per-unit rate
                    if (!$isEmptyPlot && $occupiedFlat > 1 && $slug !== 'under-construction' && $hasCollectionAmount && abs($collectionRate - $totalAmount) < 0.01 && $collectionRate > 0) {
                        $collectionRate = round(($totalAmount + $discount) / $occupiedFlat, 2);
                    }

                    $billingUnits = ($slug === 'under-construction') ? 1 : ($occupiedFlat > 0 ? $occupiedFlat : 1);
                    $expectedStd = $isEmptyPlot ? 0.00 : max(0.00, ((float) $plotType->fees * $billingUnits) - $discount);
                    $isCustomRate = !$isEmptyPlot && abs($totalAmount - $expectedStd) > 0.01;

                    $status = $isEmptyPlot ? 'Hold' : 'Active';
                    $roadNumberClean = (string) preg_replace('/[^0-9]/', '', $rawRoad);
                    $uniqueId = substr($this->generateUniqueId($roadNumberClean ?: '0', $holdingNo, $flatNo, $rawPlotType), 0, 30);

                    $plotId = $this->resolvePlotId(
                        $roadId,
                        $plotType->id,
                        $holdingNo,
                        !empty($row['building_name']) ? substr(trim((string) $row['building_name']), 0, 100) : null,
                        $totalFlat,
                        $status
                    );

                    $displayName = substr($contactName ?: ($flatNo ? "Resident {$flatNo}" : "Holding {$holdingNo}"), 0, 100);
                    $this->processedInThisRun[$unitKey] = true;

                    if (isset($this->existingUnits[$unitKey])) {
                        $existing = $this->existingUnits[$unitKey];
                        $effectivePhone = ($phone !== '' && $phone !== null) ? $phone : $existing['phone'];
                        $userId = ($effectivePhone !== '')
                            ? $this->resolveUserId($uniqueId, $displayName, $email, $effectivePhone)
                            : $existing['user_id'];

                        DB::table('plot_and_units')
                            ->where('id', $existing['id'])
                            ->update([
                                'plot_id'         => $plotId,
                                'user_id'         => $userId,
                                'plot_type_id'    => $plotType->id,
                                'building_name'   => !empty($row['building_name']) ? substr(trim((string) $row['building_name']), 0, 100) : null,
                                'name'            => $displayName,
                                'flat_no'         => $flatNo ? substr($flatNo, 0, 30) : null,
                                'phone'           => $effectivePhone,
                                'email'           => $email,
                                'total_flat'      => $totalFlat,
                                'occupied_flat'   => $occupiedFlat,
                                'flat_numbers'    => $flatNumbers,
                                'collection_type' => $collectionType,
                                'collection_rate' => $collectionRate,
                                'is_custom_rate'  => $isCustomRate,
                                'discount'        => $discount,
                                'total_amount'    => $totalAmount,
                                'status'          => $status,
                                'import_batch_id' => $this->jobId,
                                'updated_at'      => $now,
                            ]);
                    } else {
                        $userId = $this->resolveUserId($uniqueId, $displayName, $email, $phone ?: '');

                        $records[] = [
                            'plot_id'         => $plotId,
                            'user_id'         => $userId,
                            'road_id'         => $roadId,
                            'plot_type_id'    => $plotType->id,
                            'unique_id'       => $uniqueId,
                            'holding_no'      => substr($holdingNo, 0, 20),
                            'building_name'   => !empty($row['building_name']) ? substr(trim((string) $row['building_name']), 0, 100) : null,
                            'name'            => $displayName,
                            'flat_no'         => $flatNo ? substr($flatNo, 0, 30) : null,
                            'phone'           => $phone ?? '',
                            'email'           => $email,
                            'total_flat'      => $totalFlat,
                            'occupied_flat'   => $occupiedFlat,
                            'flat_numbers'    => $flatNumbers,
                            'collection_type' => $collectionType,
                            'collection_rate' => $collectionRate,
                            'is_custom_rate'  => $isCustomRate,
                            'discount'        => $discount,
                            'total_amount'    => $totalAmount,
                            'status'          => $status,
                            'import_batch_id' => $this->jobId,
                            'created_at'      => $now,
                            'updated_at'      => $now,
                        ];
                    }

                    $progress['success']++;
                } catch (\Exception $e) {
                    $progress['skipped']++;
                    if (count($progress['errors']) < 25) {
                        $progress['errors'][] = "Row {$progress['processed']} (Holding: {$holdingNo}): " . $e->getMessage();
                    }
                }
            }

            if (!empty($records)) {
                DB::table('plot_and_units')->insert($records);
            }
        });

        $total = $progress['total'] ?: 1;
        $progress['percentage'] = min(99, round(($progress['processed'] / $total) * 100));

        Cache::put("import_progress_{$this->jobId}", $progress, 600);
    }

    public function chunkSize(): int
    {
        return 300;
    }

    protected function normalizeHolding(string $holdingNo): string
    {
        $clean = strtolower(trim($holdingNo));
        return preg_replace('/^0+(?=\d)/', '', $clean) ?? $clean;
    }

    protected function unitKey(int $roadId, string $holdingNo, ?string $flatNo): string
    {
        $holding = $this->normalizeHolding($holdingNo);
        $flat = $flatNo !== null && trim($flatNo) !== '' ? strtoupper(trim($flatNo)) : '__WHOLE__';
        return "{$roadId}|{$holding}|{$flat}";
    }

    protected function resolvePlotId(int $roadId, int $plotTypeId, string $holdingNo, ?string $buildingName, int $totalFlat, string $status): int
    {
        $key = $roadId . '|' . $this->normalizeHolding($holdingNo);
        if (isset($this->plotCache[$key])) {
            return $this->plotCache[$key];
        }

        $plot = Plot::firstOrCreate(
            ['road_id' => $roadId, 'holding_no' => substr(trim($holdingNo), 0, 20)],
            [
                'plot_type_id'  => $plotTypeId,
                'building_name' => $buildingName,
                'total_flat'    => $totalFlat,
                'status'        => $status,
            ]
        );

        $this->plotCache[$key] = $plot->id;
        return $plot->id;
    }

    protected function resolveUserId(string $uniqueId, string $name, ?string $email, string $phone): ?int
    {
        if ($phone !== '' && isset($this->usersByPhone[$phone])) {
            return $this->usersByPhone[$phone];
        }

        $user = User::create([
            'uid'      => $uniqueId,
            'role'     => 'member',
            'name'     => $name,
            'email'    => $email,
            'phone'    => $phone,
            'password' => Hash::make(Str::random(32)),
        ]);

        if ($phone !== '') {
            $this->usersByPhone[$phone] = $user->id;
        }

        return $user->id;
    }

    protected function resolveRoadId(string $rawRoad): int
    {
        $exact = strtolower(trim($rawRoad));
        if (isset($this->roadExactCache[$exact])) {
            return $this->roadExactCache[$exact];
        }

        $stripped = strtolower(trim((string) preg_replace('/^road\s*/i', '', $rawRoad)));
        if ($stripped !== '' && isset($this->roadExactCache[$stripped])) {
            return $this->roadExactCache[$stripped];
        }

        $roadNum = trim((string) preg_replace('/^road\s*/i', '', $rawRoad));
        if ($roadNum === '') {
            $roadNum = '1';
        }

        $road = Road::firstOrCreate(['number' => $roadNum]);
        $this->roadExactCache[$exact] = $road->id;
        $this->roadExactCache[strtolower($roadNum)] = $road->id;

        return $road->id;
    }

    protected function resolvePlotType(string $rawPlotType): PlotType
    {
        $rawClean = trim($rawPlotType);
        $key = strtolower($rawClean);

        if (isset($this->plotTypeCache[$key])) {
            return $this->plotTypeCache[$key];
        }

        if (str_contains($key, 'commercial building') || $key === 'commercial') {
            $name = 'Commercial';
        } elseif (str_contains($key, 'owner made building') || $key === 'owner') {
            $name = 'Owner';
        } elseif (str_contains($key, 'empty')) {
            $name = 'Empty Plot';
        } elseif (str_contains($key, 'construction')) {
            $name = 'Under Construction';
        } elseif (str_contains($key, 'apartment')) {
            $name = 'Apartment';
        } else {
            $name = $rawClean ?: 'Apartment';
        }

        $slug = Str::slug($name);

        $plotType = PlotType::firstOrCreate(
            ['name' => $name],
            ['slug' => $slug, 'status' => 'Active', 'fees' => 0]
        );

        $this->plotTypeCache[$key] = $plotType;
        $this->plotTypeCache[strtolower($name)] = $plotType;

        return $plotType;
    }

    protected function formatPhoneNumber(?string $phone): ?string
    {
        if (empty($phone)) {
            return '';
        }

        $clean = preg_replace('/[^0-9]/', '', (string) $phone);

        if (empty($clean)) {
            return '';
        }

        if (strlen($clean) === 10 && str_starts_with($clean, '1')) {
            $clean = '0' . $clean;
        }

        if (strlen($clean) === 13 && str_starts_with($clean, '880')) {
            $clean = substr($clean, 2);
        }

        return $clean;
    }

    protected function generateUniqueId(string $roadNum, string $holdingNo, ?string $flatNo, string $plotType): string
    {
        $roadPad = str_pad($roadNum, 2, '0', STR_PAD_LEFT);
        $cleanHolding = preg_replace('/[^A-Za-z0-9]/', '', $holdingNo);

        $suffix = 'MAIN';
        if (str_contains(strtolower($plotType), 'empty')) {
            $suffix = 'EMT';
        } elseif (str_contains(strtolower($plotType), 'construction')) {
            $suffix = 'CONS';
        } elseif ($flatNo) {
            $suffix = preg_replace('/[^A-Za-z0-9]/', '', $flatNo);
        }

        $base = "UTR03-{$roadPad}-{$cleanHolding}-{$suffix}";
        $base = substr($base, 0, 24);

        $final = $base;
        $suffixNumber = 2;

        while (isset($this->usedUniqueIds[$final])) {
            $suffixTag = '-' . $suffixNumber++;
            $final = substr($base, 0, 30 - strlen($suffixTag)) . $suffixTag;
        }

        $this->usedUniqueIds[$final] = true;

        return $final;
    }
}
