<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Payment;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Karim007\LaravelBkashTokenize\Facade\BkashPaymentTokenize;
use Karim007\LaravelBkashTokenize\Facade\BkashRefundTokenize;

class BkashTokenizePaymentController extends Controller
{
    public function __construct(protected BillingService $billingService)
    {
    }

    public function index()
    {
        return view('bkashT::bkash-payment');
    }

    public function createPayment(Request $request)
    {
        $validated = $request->validate([
            'bill_id' => ['required', 'integer', 'exists:bills,id'],
        ]);

        $bill = Bill::with('plotAndUnit')->findOrFail($validated['bill_id']);
        $user = auth()->user();

        if ($user->role === 'member') {
            $ownsUnit = $bill->plotAndUnit && (
                (int) $bill->plotAndUnit->user_id === (int) $user->id ||
                ($user->uid && $bill->plotAndUnit->unique_id === $user->uid)
            );
            abort_unless($ownsUnit, 403);
        }

        if ($bill->due_balance <= 0) {
            return redirect()->back()->with('error-alert2', 'This bill is already paid.');
        }

        $inv = uniqid('BK-');
        $payload = [
            'intent' => 'sale',
            'mode' => '0011',
            'payerReference' => $inv,
            'currency' => 'BDT',
            'amount' => $bill->due_balance,
            'merchantInvoiceNumber' => $inv,
            'callbackURL' => config('bkash.callbackURL'),
        ];

        $response = BkashPaymentTokenize::cPayment(json_encode($payload));

        if (isset($response['bkashURL'], $response['paymentID'])) {
            session([
                "bkash_payment_{$response['paymentID']}" => [
                    'bill_id' => $bill->id,
                    'user_id' => $user->id,
                    'amount' => $bill->due_balance,
                ],
            ]);
            return redirect()->away($response['bkashURL']);
        }

        return redirect()->back()->with('error-alert2', $response['statusMessage'] ?? 'Unable to initiate bKash payment.');
    }

    public function callBack(Request $request)
    {
        if ($request->status == 'success') {
            $response = BkashPaymentTokenize::executePayment($request->paymentID);
            if (!$response) {
                $response = BkashPaymentTokenize::queryPayment($request->paymentID);
            }

            if (isset($response['statusCode']) && $response['statusCode'] == '0000' && ($response['transactionStatus'] ?? '') == 'Completed') {
                $meta = session()->pull("bkash_payment_{$request->paymentID}");
                $trxId = $response['trxID'] ?? null;

                if ($meta && isset($meta['bill_id']) && $trxId && !Payment::where('transaction_ref', $trxId)->exists()) {
                    $bill = Bill::find($meta['bill_id']);
                    if ($bill && $bill->due_balance > 0) {
                        $amount = min((float) ($response['amount'] ?? $meta['amount']), $bill->due_balance);
                        if ($amount > 0) {
                            $this->billingService->recordPayment($bill, [
                                'amount' => $amount,
                                'method' => 'bKash',
                                'transaction_ref' => $trxId,
                                'payment_date' => now()->toDateString(),
                                'notes' => 'Online bKash payment (' . $request->paymentID . ')',
                            ], $meta['user_id'] ?? auth()->id());
                        }
                    }
                }

                return BkashPaymentTokenize::success('Thank you for your payment', $trxId);
            }

            return BkashPaymentTokenize::failure($response['statusMessage'] ?? 'Payment failed');
        }

        if ($request->status == 'cancel') {
            return BkashPaymentTokenize::cancel('Your payment is canceled');
        }

        return BkashPaymentTokenize::failure('Your transaction is failed');
    }

    public function searchTnx($trxID)
    {
        return BkashPaymentTokenize::searchTransaction($trxID);
    }

    public function refund(Request $request)
    {
        $validated = $request->validate([
            'paymentID' => ['required', 'string'],
            'trxID' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
        ]);

        return BkashRefundTokenize::refund(
            $validated['paymentID'],
            $validated['trxID'],
            $validated['amount'],
            $validated['reason'],
            $validated['sku'] ?? 'society-bill'
        );
    }

    public function refundStatus(Request $request)
    {
        $validated = $request->validate([
            'paymentID' => ['required', 'string'],
            'trxID' => ['required', 'string'],
        ]);

        return BkashRefundTokenize::refundStatus($validated['paymentID'], $validated['trxID']);
    }
}
