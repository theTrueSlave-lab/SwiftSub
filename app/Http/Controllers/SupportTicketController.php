<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * User-facing support/dispute tickets (first pass: raise, list, read replies).
 */
class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        return view('tickets.index', [
            'tickets' => SupportTicket::where('user_id', $request->user()->id)
                ->with('transaction')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_id' => ['nullable', 'integer', 'exists:transactions,id'],
            'subject'        => ['required', 'string', 'max:190'],
            'message'        => ['required', 'string', 'max:4000'],
        ]);

        // Only own transactions can be disputed.
        if (! empty($validated['transaction_id'])) {
            $owns = Transaction::where('id', $validated['transaction_id'])
                ->where('user_id', $request->user()->id)
                ->exists();
            abort_unless($owns, 403, 'You can only raise disputes on your own transactions.');
        }

        SupportTicket::create([
            'user_id'        => $request->user()->id,
            'transaction_id' => $validated['transaction_id'] ?? null,
            'subject'        => $validated['subject'],
            'message'        => $validated['message'],
            'status'         => SupportTicket::STATUS_OPEN,
        ]);

        return back()->with('purchase.success', 'Ticket received — our team will reply here and on the tickets page.');
    }
}
