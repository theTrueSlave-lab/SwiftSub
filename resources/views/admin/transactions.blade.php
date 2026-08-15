@extends('layouts.admin')

@section('title', 'All Transactions - SwiftSub Admin')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">System Transactions</h2>
            <p class="text-muted">Global view of all platform transactions.</p>
        </div>
        <button class="btn btn-outline-success fw-bold">
            <i class="bi bi-file-earmark-excel me-2"></i>Export
        </button>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Ref / Date</th>
                            <th>User</th>
                            <th>Service</th>
                            <th>Amount</th>
                            <th>Profit</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold font-monospace">TRX-987654321</span><br>
                                <small class="text-muted">Aug 14, 2026 - 10:30 AM</small>
                            </td>
                            <td>
                                <span class="fw-semibold">Jane Smith</span><br>
                                <small class="text-muted">jane@example.com</small>
                            </td>
                            <td>MTN 1GB SME</td>
                            <td class="fw-bold">₦250.00</td>
                            <td class="text-success fw-bold">+₦15.00</td>
                            <td><span class="badge bg-success-subtle text-success">Successful</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection