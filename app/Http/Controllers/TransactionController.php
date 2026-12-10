<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function index(Request $request): View|StreamedResponse|Response
    {
        $filters = $request->validate([
            'type'   => ['nullable', 'in:deposit,data,airtime,cable,electricity,education,adjustment'],
            'status' => ['nullable', 'in:pending,processing,successful,failed,refunded'],
            'from'   => ['nullable', 'date'],
            'to'     => ['nullable', 'date'],
            'provider' => ['nullable', 'string', 'max:60'],
        ]);

        $query = Transaction::query()
            ->where('user_id', $request->user()->id)
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('service_type', $t))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['provider'] ?? null, fn ($q, $p) => $q->where('provider_slug', $p));

        // For export, handle before pagination
        if ($request->input('export') === 'csv') {
            return $this->exportCsv($request, $query);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportPdf($request, $query);
        }

        $transactions = $query->latest()->paginate(20)->withQueryString();

        // Summary for statement
        $summary = [
            'total_spent' => (float) Transaction::where('user_id', $request->user()->id)->where('status', 'successful')->where('service_type', '!=', 'deposit')->sum('total_debited'),
            'total_funded' => (float) Transaction::where('user_id', $request->user()->id)->where('status', 'successful')->where('service_type', 'deposit')->sum('amount'),
            'profit_saved' => 0, // user doesn't see profit
        ];

        return view('transactions.index', ['transactions' => $transactions, 'summary' => $summary]);
    }

    private function exportCsv(Request $request, $query): StreamedResponse
    {
        $filename = 'swiftsub-statement-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // Customer-facing export: never include margin/profit fields.
            fputcsv($handle, ['Reference', 'Date', 'Service', 'Provider', 'Amount', 'Total Debited', 'Status']);

            $query->chunkById(500, function ($chunk) use ($handle) {
                foreach ($chunk as $tx) {
                    fputcsv($handle, [
                        $tx->reference,
                        $tx->created_at->format('Y-m-d H:i:s'),
                        $tx->service_type,
                        $tx->provider_slug ?? '',
                        $tx->amount,
                        $tx->total_debited,
                        $tx->status,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportPdf(Request $request, $query)
    {
        $transactions = $query->latest()->limit(200)->get();
        $user = $request->user();

        $pdf = Pdf::loadView('transactions.statement', [
            'transactions' => $transactions,
            'user' => $user,
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('SwiftSub-Statement-' . now()->format('Ymd-His') . '.pdf');
    }

    /** User-facing transaction detail — receipt + dispute entry point. */
    public function show(Request $request, Transaction $transaction): View
    {
        abort_unless($transaction->user_id === $request->user()->id, 404);

        return view('transactions.show', [
            'transaction' => $transaction,
            'ticket'      => \App\Models\SupportTicket::where('user_id', $request->user()->id)
                ->where('transaction_id', $transaction->id)
                ->latest()->first(),
        ]);
    }

    /** Downloadable brand-styled PDF receipt for a transaction. */
    public function receipt(Request $request, Transaction $transaction): Response
    {
        abort_unless($transaction->user_id === $request->user()->id, 404);
        abort_unless($transaction->status === Transaction::STATUS_SUCCESSFUL, 404,
            'Receipts are only available for successful transactions.');

        $pdf = Pdf::loadView('transactions.receipt', [
            'tx'    => $transaction,
            'user'  => $request->user(),
            'logo'  => public_path('images/logo.jpeg'),
        ])->setPaper('a5', 'portrait');

        return $pdf->download('SwiftSub-Receipt-'.$transaction->reference.'.pdf');
    }
}
