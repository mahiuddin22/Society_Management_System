<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\SmsGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendPaymentConfirmationSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $paymentId)
    {
    }

    public function handle(SmsGateway $gateway): void
    {
        $payment = Payment::with('bill.plotAndUnit')->find($this->paymentId);
        $plot = $payment?->bill?->plotAndUnit;

        if (! $plot || ! trim((string) $plot->phone)) {
            Log::warning('Payment confirmation SMS skipped: no recipient', ['payment_id' => $this->paymentId]);
            return;
        }

        $message = "Payment received: Tk {$payment->amount} for bill {$payment->bill->bill_number}, holding {$plot->holding_no}. Receipt: {$payment->payment_number}. Thank you.";
        $gateway->send((string) $plot->phone, $message);
    }
}
