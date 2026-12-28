<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('road_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('plot_type_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('holding_no', 20);
            $table->string('building_name', 100)->nullable();
            $table->unsignedSmallInteger('total_flat')->default(0);
            $table->enum('status', ['Active', 'Inactive', 'Hold', 'Archived'])->default('Active');
            $table->timestamps();

            $table->unique(['road_id', 'holding_no'], 'uniq_plots_road_holding');
        });

        Schema::table('plot_and_units', function (Blueprint $table) {
            $table->foreignId('plot_id')
                ->nullable()
                ->after('id')
                ->constrained('plots')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->after('plot_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('is_custom_rate')
                ->default(false)
                ->after('collection_rate');
        });

        $this->backfillExistingData();
    }

    public function down(): void
    {
        Schema::table('plot_and_units', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('plot_id');
            $table->dropColumn('is_custom_rate');
        });

        Schema::dropIfExists('plots');
    }

    private function backfillExistingData(): void
    {
        $now = now();
        $plotTypes = DB::table('plot_types')->get()->keyBy('id');

        // 1. Deduplicate member users by non-empty phone (keep lowest ID)
        $duplicatePhones = DB::table('users')
            ->where('role', 'member')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->select('phone', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('phone')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicatePhones as $dup) {
            $dupIds = DB::table('users')
                ->where('role', 'member')
                ->where('phone', $dup->phone)
                ->where('id', '!=', $dup->keep_id)
                ->pluck('id');

            if ($dupIds->isNotEmpty()) {
                DB::table('member_login_otps')->whereIn('user_id', $dupIds)->delete();
                DB::table('users')->whereIn('id', $dupIds)->delete();
            }
        }

        $usersByUid = DB::table('users')->whereNotNull('uid')->pluck('id', 'uid');
        $usersByPhone = DB::table('users')
            ->where('role', 'member')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->pluck('id', 'phone');

        // 2. Create Plot records per unique (road_id, holding_no) and link plot_and_units
        $units = DB::table('plot_and_units')->orderBy('id')->get();
        $plotIdCache = [];

        foreach ($units as $unit) {
            $holding = trim((string) $unit->holding_no);
            $key = $unit->road_id . '|' . strtolower($holding);
            $plotType = $plotTypes->get($unit->plot_type_id);
            $slug = $plotType?->slug ?? '';
            $isEmptyPlot = ($slug === 'empty-plot');

            if (!isset($plotIdCache[$key])) {
                $plotId = DB::table('plots')->insertGetId([
                    'road_id' => $unit->road_id,
                    'plot_type_id' => $unit->plot_type_id,
                    'holding_no' => $holding,
                    'building_name' => $unit->building_name,
                    'total_flat' => (int) ($unit->total_flat ?? 0),
                    'status' => $isEmptyPlot ? 'Hold' : ($unit->status ?: 'Active'),
                    'created_at' => $unit->created_at ?? $now,
                    'updated_at' => $now,
                ]);
                $plotIdCache[$key] = $plotId;
            } else {
                $plotId = $plotIdCache[$key];
                $existingPlot = DB::table('plots')->where('id', $plotId)->first();
                $updates = [];
                if (empty($existingPlot->building_name) && !empty($unit->building_name)) {
                    $updates['building_name'] = $unit->building_name;
                }
                if ((int) ($unit->total_flat ?? 0) > (int) $existingPlot->total_flat) {
                    $updates['total_flat'] = (int) $unit->total_flat;
                }
                if (!empty($updates)) {
                    $updates['updated_at'] = $now;
                    DB::table('plots')->where('id', $plotId)->update($updates);
                }
            }

            // Link user_id
            $userId = $usersByUid->get($unit->unique_id);
            if (!$userId && !empty($unit->phone)) {
                $userId = $usersByPhone->get($unit->phone);
            }

            // Normalize rate / total_amount / is_custom_rate
            $occupied = (int) ($unit->occupied_flat ?? 0);
            $rate = (float) $unit->collection_rate;
            $discount = (float) $unit->discount;
            $totalAmount = (float) $unit->total_amount;

            if ($totalAmount <= 0 && $rate > 0) {
                $totalAmount = max(0, $rate - $discount);
            }

            $billingUnits = ($slug === 'under-construction') ? 1 : ($occupied > 0 ? $occupied : 1);

            // If Excel imported total into collection_rate for multi-flat rows, convert to per-unit rate
            if ($occupied > 1 && $slug !== 'under-construction' && abs($rate - $totalAmount) < 0.01 && $rate > 0) {
                $rate = round(($totalAmount + $discount) / $occupied, 2);
            }

            $stdFees = (float) ($plotType?->fees ?? 0);
            $expectedStdTotal = $isEmptyPlot ? 0.0 : max(0.0, ($stdFees * $billingUnits) - $discount);
            $isCustomRate = !$isEmptyPlot && abs($totalAmount - $expectedStdTotal) > 0.01;

            $collectionType = $unit->collection_type;
            if ($occupied > 1) {
                $collectionType = 'Group';
            } elseif ($occupied <= 1 && !$collectionType) {
                $collectionType = 'Individual';
            }

            DB::table('plot_and_units')->where('id', $unit->id)->update([
                'plot_id' => $plotId,
                'user_id' => $userId,
                'collection_rate' => $rate,
                'total_amount' => $isEmptyPlot ? 0.00 : $totalAmount,
                'collection_type' => $collectionType,
                'is_custom_rate' => $isCustomRate,
                'status' => $isEmptyPlot ? 'Hold' : $unit->status,
            ]);

            // Fix unpaid bills that were inflated by double-multiplication
            if (!$isEmptyPlot) {
                $gross = $totalAmount + $discount;
                DB::table('bills')
                    ->where('plot_and_unit_id', $unit->id)
                    ->where('paid_amount', '<=', 0)
                    ->where('gross_amount', '>', $gross + 0.01)
                    ->update([
                        'billing_units' => $billingUnits,
                        'rate_snapshot' => $rate,
                        'gross_amount' => $gross,
                        'net_amount' => $totalAmount,
                        'status' => $totalAmount == 0 ? 'Paid' : 'Unpaid',
                        'updated_at' => $now,
                    ]);
            }
        }
    }
};
