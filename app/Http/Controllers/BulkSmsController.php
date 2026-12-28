<?php

namespace App\Http\Controllers;

use App\Jobs\SendBulkSmsJob;
use App\Models\Bulksms;
use App\Models\Bill;
use App\Models\Draft;
use App\Models\PlotAndUnit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\SmsGateway;
use Illuminate\Support\Facades\Log;

class BulkSmsController extends Controller
{
    public function index(Request $request)
    {
        try {
            $apiKey = config('services.sms.apikey');
            $secretKey = config('services.sms.secretkey');

            if (!$apiKey || !$secretKey) {
                throw new \RuntimeException('SMS balance API credentials are not configured.');
            }

            $ch = curl_init('https://sms.covex.com.bd:2765/api/v3/balance');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode([
                    'apikey' => $apiKey,
                    'secretkey' => $secretKey,
                    'clienttransid' => '123456',
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
            ]);

            $responseBody = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($responseBody === false) {
                throw new \RuntimeException('SMS balance request failed: ' . $curlError);
            }

            if ($httpStatus < 200 || $httpStatus >= 300) {
                throw new \RuntimeException('SMS balance provider returned HTTP ' . $httpStatus);
            }

            $balanceResponse = json_decode($responseBody, true);
            if (!is_array($balanceResponse)) {
                throw new \RuntimeException('SMS balance provider returned invalid JSON.');
            }

            $statusInfo = $balanceResponse['statusInfo'] ?? [];
            $statusInfo = is_array($statusInfo) ? $statusInfo : [];
            $balanceStatus = $statusInfo['statusCode'] ?? null;
            $availableBalance = $statusInfo['availablebalance'] ?? null;

            if ((string) $balanceStatus === '0' && $availableBalance !== null) {
                $data['amount'] = $availableBalance;
            } else {
                Log::warning('SMS balance provider returned no usable balance', [
                    'status_code' => $balanceStatus,
                    'error_description' => $statusInfo['errordescription'] ?? null,
                    'clienttransid' => $statusInfo['clienttransid'] ?? null,
                    'response_keys' => array_keys($balanceResponse),
                    'status_info_keys' => array_keys($statusInfo),
                ]);
                $data['amount'] = null;
            }
        } catch (\Throwable $e) {
            Log::warning('Unable to retrieve SMS balance', ['error' => $e->getMessage()]);
            $data['amount'] = null;
        }
        $data['pageTitle'] = 'Bulk SMS';
        $data['totalSent'] = Bulksms::where('status', 'sent')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
        $data['pendingCount'] = Bulksms::where('status', 'pending')->count();
        $data['members'] = PlotAndUnit::with('road:id,number')
            ->where('status', 'Active')
            ->orderBy('road_id')
            ->orderBy('holding_no')
            ->get(['id', 'road_id', 'holding_no', 'flat_no', 'flat_numbers', 'name', 'phone', 'total_amount']);
        $data['membersJson'] = $data['members']->map(fn ($m) => [
            'id'      => (int) $m->id,
            'road_id' => (int) $m->road_id,
            'name'    => $m->name,
            'phone'   => $m->phone,
            'amount'  => number_format((float) $m->total_amount, 2, '.', ''),
        ])->values()->all();
        $data['roads'] = \App\Models\Road::orderBy('number')->get(['id', 'number']);
        $data['dueMemberIds'] = Bill::whereColumn('net_amount', '>', 'paid_amount')
            ->distinct()
            ->pluck('plot_and_unit_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
        $data['drafts'] = Draft::orderBy('type')->get();

        return view('admin.bulk_sms.index', $data); 
    }

    public function store(Request $request)
    {
        $request->validate([
            'member_type'       => 'required|in:existing_member,custom_member',
            'sms_type'          => 'required|in:custom,draft',
            'language'          => 'required|in:English,Bangla',
            'sending_method'    => 'nullable|in:send_now,scheduled_message',
            'schedule_time'     => 'required_if:sending_method,scheduled_message|nullable|date',
            'draft_id'          => 'required_if:sms_type,draft|nullable|exists:drafts,id',
            'custom_sms'        => 'required_if:sms_type,custom|nullable|string',
            'target_recipient'  => 'required_if:member_type,custom_member|nullable|string',
            'recipients'        => 'required_if:member_type,existing_member|array',
            'recipients.*'      => 'integer|distinct|exists:plot_and_units,id',
        ]);

        $recipientIds = $request->input('recipients', []);
        if ($request->member_type === 'existing_member' && empty($recipientIds)) {
            $recipientIds = json_decode($request->input('recipient_ids', '[]'), true) ?: [];
        }

        $recipients = collect();
        if ($request->member_type === 'existing_member' && !empty($recipientIds)) {
            $recipients = PlotAndUnit::where('status', 'Active')
                ->whereIn('id', $recipientIds)
                ->get();
        }

        $phoneNumbers = $request->member_type === 'custom_member'
            ? [trim($request->target_recipient)]
            : $recipients->pluck('phone')->filter()->values()->all();

        if (empty($phoneNumbers)) {
            return redirect()->back()->withInput()->with('error', 'Please select at least one recipient with a phone number.');
        }

        $draft = null;

        if ($request->sms_type === 'draft') {
            $draft = Draft::where('id', $request->draft_id)->first();
        }

        $message = $request->sms_type === 'custom' ? $request->custom_sms : $draft->message;

        if ($request->member_type === 'custom_member') {
            $message = preg_replace('/\{(?:name|amount|due_month)\}/', '', $message);
        }

        $isScheduled = $request->sending_method === 'scheduled_message';
        $scheduleTime = $isScheduled ? Carbon::parse($request->schedule_time) : null;

        if ($request->member_type === 'custom_member') {
            if ($isScheduled) {
                $phone_no = preg_replace('/\D+/', '', $phoneNumbers[0]);
                if ($phone_no !== '' && !str_starts_with($phone_no, '88')) {
                    $phone_no = '88' . $phone_no;
                }
                Bulksms::create([
                    'phone_no'       => $phone_no,
                    'sms_type'       => $request->sms_type,
                    'draft_id'       => $request->draft_id,
                    'language'       => strtolower($request->language),
                    'custom_sms'     => $message,
                    'sending_method' => $request->sending_method,
                    'schedule_time'  => $scheduleTime,
                    'status'         => 'pending',
                ]);
            } else {
                $sent = app(SmsGateway::class)->send($phoneNumbers[0], $message);
                Bulksms::create([
                    'phone_no'       => $sent['phone'],
                    'sms_type'       => $request->sms_type,
                    'draft_id'       => $request->draft_id,
                    'language'       => strtolower($request->language),
                    'custom_sms'     => $message,
                    'sending_method' => $request->sending_method,
                    'schedule_time'  => null,
                    'status'         => 'sent',
                ]);
            }
        } else {
            $latestOutstandingBills = Bill::whereIn('plot_and_unit_id', $recipients->pluck('id'))
                ->whereColumn('net_amount', '>', 'paid_amount')
                ->orderByDesc('billing_month')
                ->get()
                ->unique('plot_and_unit_id')
                ->keyBy('plot_and_unit_id');

            foreach ($recipients as $recipient) {
                $bill = $latestOutstandingBills->get($recipient->id);
                $messageForRecipient = strtr($message, [
                    '{name}' => $recipient->name ?? '',
                    '{amount}' => number_format((float) ($bill?->due_balance ?? $recipient->total_amount ?? 0), 2, '.', ''),
                    '{due_month}' => $bill?->billing_month
                        ? Carbon::parse($bill->billing_month)->format('F Y')
                        : 'N/A',
                ]);
                $sms_type = $request->sms_type;
                $draft_id = $request->draft_id;
                $language = strtolower($request->language);
                $custom_sms = $messageForRecipient;
                $sending_method = $request->sending_method;

                if ($isScheduled) {
                    $phone_no = preg_replace('/\D+/', '', (string) $recipient->phone);
                    if ($phone_no === '') {
                        continue;
                    }
                    if (!str_starts_with($phone_no, '88')) {
                        $phone_no = '88' . $phone_no;
                    }
                    Bulksms::create([
                        'phone_no'       => $phone_no,
                        'sms_type'       => $sms_type,
                        'draft_id'       => $draft_id,
                        'language'       => $language,
                        'custom_sms'     => $custom_sms,
                        'sending_method' => $sending_method,
                        'schedule_time'  => $scheduleTime,
                        'status'         => 'pending',
                    ]);
                } else {
                    SendBulkSmsJob::dispatch($recipient->phone, $messageForRecipient, $sms_type, $draft_id, $language, $custom_sms, $sending_method, $request->schedule_time);
                }
            }
        }

        return redirect()->back()->with('success', 'Sms Sent Successfully');
    }

    public function SMSHistory(Request $request)
    {
        $query = Bulksms::with('draftsms')->orderBy('created_at', 'desc');

        if ($request->filled('mobile_no')) {
            $query->where('phone_no', 'like', '%' . trim($request->mobile_no) . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59',
            ]);
        } elseif ($request->filled('from_date')) {
            $query->where('created_at', '>=', $request->from_date . ' 00:00:00');
        } elseif ($request->filled('to_date')) {
            $query->where('created_at', '<=', $request->to_date . ' 23:59:59');
        }

        $summary = [
            'total'    => (clone $query)->count(),
            'sent'     => (clone $query)->where('status', 'sent')->count(),
            'pending'  => (clone $query)->where('status', 'pending')->count(),
            'canceled' => (clone $query)->where('status', 'canceled')->count(),
        ];

        $sms_histories = $query->paginate(20)->withQueryString();
        $pageTitle = 'SMS History';

        return view('admin.bulk_sms.sms_history', compact('sms_histories', 'summary', 'pageTitle'));
    }
}
