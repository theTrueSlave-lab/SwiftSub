@extends('layouts.dashboard')

@section('title', 'Transaction History - SwiftSub')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1">Transaction History</h2>
            <p class="text-muted mb-0">Track and manage all your wallet and service transactions.</p>
        </div>
        <div>
            <a href="#" class="btn btn-outline-primary fw-bold">
                <i class="bi bi-download me-2"></i>Export Statement
            </a>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('transactions.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small text-muted">Service Type</label>
                    <select name="type" class="form-select">
                        <option value="">All Services</option>
                        <option value="airtime" {{ request('type') == 'airtime' ? 'selected' : '' }}>Airtime</option>
                        <option value="data" {{ request('type') == 'data' ? 'selected' : '' }}>Data</option>
                        <option value="cable" {{ request('type') == 'cable' ? 'selected' : '' }}>Cable TV</option>
                        <option value="electricity" {{ request('type') == 'electricity' ? 'selected' : '' }}>Electricity</option>
                        <option value="education" {{ request('type') == 'education' ? 'selected' : '' }}>Education</option>
                        <option value="funding" {{ request('type') == 'funding' ? 'selected' : '' }}>Wallet Funding</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small text-muted">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="successful" {{ request('status') == 'successful' ? 'selected' : '' }}>Successful</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-muted">Search Reference</label>
                    <input type="text" name="search" class="form-control" placeholder="Enter Transaction Ref..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">Reference</th>
                            <th scope="col">Service</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Status</th>
                            <th scope="col">Date</th>
                            <th scope="col" class="pe-4 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td class="ps-4 fw-semibold font-monospace text-muted">
                                    {{ $transaction->reference }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded p-2 me-3 text-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <!-- Dynamic Icon based on service type -->
                                            @if($transaction->service_type == 'airtime' || $transaction->service_type == 'data')
                                                <i class="bi bi-phone"></i>
                                            @elseif($transaction->service_type == 'funding')
                                                <i class="bi bi-wallet2"></i>
                                            @elseif($transaction->service_type == 'electricity')
                                                <i class="bi bi-lightning-charge"></i>
                                            @else
                                                <i class="bi bi-receipt"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="d-block fw-bold text-capitalize">{{ $transaction->service_type }}</span>
                                            <small class="text-muted">{{ Str::limit($transaction->description, 30) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-bold {{ $transaction->type == 'credit' ? 'text-success' : 'text-danger' }}">
                                    {{ $transaction->type == 'credit' ? '+' : '-' }}₦{{ number_format($transaction->amount, 2) }}
                                </td>
                                <td>
                                    @if($transaction->status == 'successful')
                                        <span class="badge bg-success-subtle text-success px-2 py-1">Successful</span>
                                    @elseif($transaction->status == 'pending')
                                        <span class="badge bg-warning-subtle text-warning px-2 py-1">Pending</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger px-2 py-1">Failed</span>
                                    @endif
                                </td>
                                <td class="text-muted small">
                                    {{ $transaction->created_at->format('M d, Y') }}<br>
                                    {{ $transaction->created_at->format('h:i A') }}
                                </td>
                                <td class="pe-4 text-end">
                                    <button type="button" class="btn btn-sm btn-light border fw-semibold view-receipt-btn" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#receiptModal"
                                            data-ref="{{ $transaction->reference }}"
                                            data-service="{{ ucfirst($transaction->service_type) }}"
                                            data-amount="₦{{ number_format($transaction->amount, 2) }}"
                                            data-desc="{{ $transaction->description }}"
                                            data-status="{{ ucfirst($transaction->status) }}"
                                            data-date="{{ $transaction->created_at->format('M d, Y h:i A') }}">
                                        View
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                                        <h5 class="fw-bold">No Transactions Found</h5>
                                        <p>You haven't made any transactions yet, or no records match your filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        @if($transactions->hasPages())
            <div class="card-footer bg-white border-0 py-3 ps-4 pe-4">
                {{ $transactions->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="receiptModalLabel">Transaction Receipt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-light text-primary rounded-circle mb-3" style="width: 60px; height: 60px;">
                        <i class="bi bi-check2-circle fs-2" id="modalIcon"></i>
                    </div>
                    <h3 class="fw-bold mb-0" id="modalAmount">₦0.00</h3>
                    <p class="text-muted" id="modalStatus">Status</p>
                </div>
                
                <div class="bg-light rounded p-3 mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Reference No.</span>
                        <span class="fw-bold small font-monospace" id="modalRef">-</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Service Type</span>
                        <span class="fw-bold small" id="modalService">-</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Description</span>
                        <span class="fw-bold small text-end" id="modalDesc" style="max-width: 60%;">-</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted small">Date & Time</span>
                        <span class="fw-bold small" id="modalDate">-</span>
                    </div>
                </div>
                
                <button type="button" class="btn btn-outline-primary w-100 fw-bold" onclick="window.print()">
                    <i class="bi bi-printer me-2"></i>Print Receipt
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const receiptBtns = document.querySelectorAll('.view-receipt-btn');
        
        receiptBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                document.getElementById('modalRef').textContent = this.dataset.ref;
                document.getElementById('modalService').textContent = this.dataset.service;
                document.getElementById('modalAmount').textContent = this.dataset.amount;
                document.getElementById('modalDesc').textContent = this.dataset.desc;
                document.getElementById('modalStatus').textContent = this.dataset.status;
                document.getElementById('modalDate').textContent = this.dataset.date;
                
                const icon = document.getElementById('modalIcon');
                if (this.dataset.status.toLowerCase() === 'successful') {
                    icon.className = 'bi bi-check2-circle fs-2 text-success';
                } else if (this.dataset.status.toLowerCase() === 'failed') {
                    icon.className = 'bi bi-x-circle fs-2 text-danger';
                } else {
                    icon.className = 'bi bi-clock-history fs-2 text-warning';
                }
            });
        });
    });
</script>
@endpush