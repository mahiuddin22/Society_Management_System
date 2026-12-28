<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\PlotAndUnit;
use App\Models\Setting;

class MemberController extends Controller
{
    public function mypayments()
    {
        $user = auth()->user();
        if ($user->role === 'admin') {
            $bills = Bill::with('plotAndUnit.user')->paginate(30);
        } else {
            $bills = Bill::whereHas('plotAndUnit', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->when($user->uid, fn ($q) => $q->orWhere('unique_id', $user->uid));
            })->with('plotAndUnit.user')->paginate(30);
        }

        return view('members.index', compact('bills'));
    }

    public function receipt($id)
    {
        $user = auth()->user();
        $collection = PlotAndUnit::findOrFail($id);

        if ($user->role !== 'admin') {
            $ownsUnit = (int) $collection->user_id === (int) $user->id
                || ($user->uid && $collection->unique_id === $user->uid);
            abort_unless($ownsUnit, 403);
        }

        $settings = Setting::latest()->first();
        return view('members.receipt', compact('collection', 'settings'));
    }

    public function Pay()
    {
        return redirect()->route('member.mypayment')
            ->with('info', 'Select a bill from your payment list to pay online.');
    }

    public function paymentReport()
    {
        $user = auth()->user();
        if ($user->role === 'admin') {
            $bills = Bill::where('status', 'Paid')->paginate(30);
        } else {
            $bills = Bill::whereHas('plotAndUnit', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->when($user->uid, fn ($q) => $q->orWhere('unique_id', $user->uid));
            })->where('status', 'Paid')->paginate(30);
        }

        return view('members.payment_report', compact('bills'));
    }
}
