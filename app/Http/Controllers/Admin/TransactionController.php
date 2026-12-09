<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $transactions = Transaction::query()
            ->with('user')
            ->when($request->input('type'), fn ($q, $t) => $q->where('service_type', $t))
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('q'), function ($q, $term) {
                $q->where(fn ($w) => $w
                    ->where('reference', 'like', "%{$term}%")
                    ->orWhere('external_reference', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$term}%")));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.transactions.index', ['transactions' => $transactions]);
    }

    public function show(Transaction $transaction): View
    {
        return view('admin.transactions.show', [
            'transaction' => $transaction->load('user'),
            'ledger'      => \App\Models\LedgerEntry::where('reference', $transaction->reference)->get(),
        ]);
    }
}
