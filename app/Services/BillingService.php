<?php

namespace App\Services;

use App\Jobs\SendPaymentConfirmationSms;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\PlotAndUnit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    /**
     * Generate bills for all active holdings for a specific month.
     */
    public function generateMonthlyBills(string $month, string $dueDate): array
    {
        $properties = PlotAndUnit::with('plotType')
            ->where('status', 'Active')
            ->whereHas('plotType', fn ($q) => $q->where('slug', '!=', 'empty-plot'))
            ->get();

        $generated = 0;
        $skipped   = 0;

        foreach ($properties as $property) {
            // Skip if bill already exists for this month
            $exists = Bill::where('plot_and_unit_id', $property->id)
                ->where('billing_month', $month)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            $this->createBillForProperty($property, $month, $dueDate);
            $generated++;
        }

        return [
            'total_active' => $properties->count(),
            'generated'    => $generated,
            'skipped'      => $skipped,
        ];
    }

    /**
     * Create single snapshot bill for a holding following plot type rules.
     */
    public function createBillForProperty(PlotAndUnit $property, string $month, string $dueDate): Bill
    {
        return DB::transaction(function () use ($property, $month, $dueDate) {
            $slug = $property->plotType?->slug ?? '';
            if ($slug === 'empty-plot') {
                throw new \RuntimeException('Empty plot is not billable.');
            }

            // Business Rules:
            // Under-Construction -> strictly 1 billing unit
            // Regular Properties -> occupied flats count (fallback to 1 if empty)
            $billingUnits = ($slug === 'under-construction')
                ? 1
                : ($property->occupied_flat > 0 ? (int) $property->occupied_flat : 1);

            $rate     = (float) $property->collection_rate;
            $discount = (float) $property->discount;

            if ($property->is_custom_rate && (float) $property->total_amount > 0) {
                $netAmount   = (float) $property->total_amount;
                $grossAmount = $netAmount + $discount;
            } else {
                $grossAmount = $rate * $billingUnits;
                $netAmount   = max(0.00, $grossAmount - $discount);
            }

            // Convert YYYY-MM (e.g. 2026-09) -> MMYYYY (e.g. 092026)
            $monthYear = Carbon::parse($month)->format('mY');

            // Preserve slashes in holding number (e.g. 09/B) without converting to dash
            $cleanHolding = strtoupper(preg_replace('/[^A-Za-z0-9\/]/', '', $property->holding_no ?: '00'));

            // Bill number format: BIL-MMYYYY-Holding-Random
            // Output example: BIL-092026-09/B-XC2Z
            $billNumber = sprintf(
                'BIL-%s-%s-%s',
                $monthYear,
                $cleanHolding,
                strtoupper(Str::random(4))
            );

            return Bill::create([
                'plot_and_unit_id'  => $property->id,
                'bill_number'       => $billNumber,
                'billing_month'     => $month,
                'due_date'          => $dueDate,
                'plot_type_name'    => $property->plotType?->name ?? 'Standard',
                'billing_units'     => $billingUnits,
                'rate_snapshot'     => $rate,
                'discount_snapshot' => $discount,
                'gross_amount'      => $grossAmount,
                'net_amount'        => $netAmount,
                'paid_amount'       => 0.00,
                'status'            => $netAmount == 0 ? 'Paid' : 'Unpaid',
            ]);

            
        });
    }

    /**
     * Record a payment and update bill status.
     */
    public function recordPayment(Bill $bill, array $data, ?int $userId = null): Payment
    {
        return DB::transaction(function () use ($bill, $data, $userId) {
            $lockedBill = Bill::whereKey($bill->id)->lockForUpdate()->firstOrFail();
            $paymentAmount = (float) $data['amount'];
            $remaining = max(0.0, (float) $lockedBill->net_amount - (float) $lockedBill->paid_amount);

            if ($paymentAmount <= 0 || $paymentAmount > $remaining + 0.01) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount exceeds remaining due of ৳' . number_format($remaining, 2) . '.',
                ]);
            }

            // Auto-generate transaction_ref if missing
            $trxRef = !empty($data['transaction_ref'])
                ? trim($data['transaction_ref'])
                : 'TRX-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

            $payment = Payment::create([
                'bill_id'         => $lockedBill->id,
                'payment_number'  => 'REC-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'amount'          => $paymentAmount,
                'payment_date'    => $data['payment_date'] ?? now()->toDateString(),
                'method'          => $data['method'] ?? 'Cash',
                'transaction_ref' => $trxRef,
                'received_by'     => $userId,
                'notes'           => $data['notes'] ?? null,
            ]);

            $newPaid = (float) $lockedBill->paid_amount + $paymentAmount;
            $lockedBill->paid_amount = $newPaid;

            if ($newPaid >= (float) $lockedBill->net_amount - 0.01) {
                $lockedBill->status = 'Paid';
            } elseif ($newPaid > 0) {
                $lockedBill->status = 'Partial';
            }
            $lockedBill->save();

            SendPaymentConfirmationSms::dispatch($payment->id)->afterCommit();

            return $payment;
        });
    }


    /**
     * Mark unpaid/partial bills past due_date as Overdue.
     */
    public function markOverdueBills(): int
    {
        return Bill::whereIn('status', ['Unpaid', 'Partial'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => 'Overdue']);
    }

    public function sendSMS(Bill $bill, string $message): bool
    {
        try {
            app(SmsGateway::class)->send((string) $bill->plotAndUnit?->phone, $message);
            Bill::where('id', $bill->id)->update(['sms_sent' => true]);
            return true;
        } catch (\Throwable $e) {
            \Log::error('Bill SMS failed', ['bill_id' => $bill->id, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
