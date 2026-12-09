<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReconciliationIssue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Artisan;

class ReconciliationController extends Controller
{
    public function index(): View
    {
        $issues = ReconciliationIssue::with(['user', 'transaction'])->latest()->paginate(20);
        return view('admin.finance.reconciliation', ['issues' => $issues]);
    }

    public function run(): RedirectResponse
    {
        Artisan::call('finance:reconcile', ['--days' => 1]);
        $output = Artisan::output();
        return back()->with('admin.success', "Reconcile executed: " . $output);
    }

    public function resolve(ReconciliationIssue $issue): RedirectResponse
    {
        $issue->update([
            'status' => 'resolved',
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
        ]);
        return back()->with('admin.success', 'Issue resolved');
    }

    public function ignore(ReconciliationIssue $issue): RedirectResponse
    {
        $issue->update(['status' => 'ignored', 'resolved_by' => auth()->id(), 'resolved_at' => now()]);
        return back()->with('admin.success', 'Issue ignored');
    }
}
