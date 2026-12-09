<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin support-ticket console — list / reply / close (first pass).
 */
class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = SupportTicket::query()
            ->with(['user', 'transaction'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.tickets.index', [
            'tickets'  => $tickets,
            'counts'   => [
                'open'     => SupportTicket::where('status', 'open')->count(),
                'answered' => SupportTicket::where('status', 'answered')->count(),
                'closed'   => SupportTicket::where('status', 'closed')->count(),
            ],
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:4000'],
            'close'       => ['nullable', 'boolean'],
        ]);

        $ticket->update([
            'admin_reply' => $validated['admin_reply'],
            'replied_at'  => now(),
            'status'      => ! empty($validated['close']) ? SupportTicket::STATUS_CLOSED : SupportTicket::STATUS_ANSWERED,
        ]);

        return back()->with('admin.success', 'Reply sent to '.$ticket->user?->email.'.');
    }

    public function close(SupportTicket $ticket): RedirectResponse
    {
        $ticket->update(['status' => SupportTicket::STATUS_CLOSED]);

        return back()->with('admin.success', 'Ticket #'.$ticket->id.' closed.');
    }
}
