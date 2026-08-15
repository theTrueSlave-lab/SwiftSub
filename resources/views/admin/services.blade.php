@extends('layouts.admin')

@section('title', 'Services - SwiftSub Admin')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h2 class="fw-bold mb-0">Services Configuration</h2>
        <p class="text-muted">Enable, disable, and configure pricing for all modules.</p>
    </div>

    <div class="row g-4">
        <!-- Airtime Module -->
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-phone fs-3 text-primary me-2"></i>
                            <h5 class="fw-bold mb-0">Airtime Topup</h5>
                        </div>
                        <div class="form-check form-switch fs-4">
                            <input class="form-check-input" type="checkbox" checked>
                        </div>
                    </div>
                    <p class="text-muted small">Configure discounts for MTN, Airtel, GLO, and 9Mobile.</p>
                    <button class="btn btn-light border w-100 fw-semibold">Manage Pricing</button>
                </div>
            </div>
        </div>

        <!-- Data Module -->
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-wifi fs-3 text-info me-2"></i>
                            <h5 class="fw-bold mb-0">Data Bundles</h5>
                        </div>
                        <div class="form-check form-switch fs-4">
                            <input class="form-check-input" type="checkbox" checked>
                        </div>
                    </div>
                    <p class="text-muted small">Manage SME, Corporate Gifting, and Direct Data plans.</p>
                    <button class="btn btn-light border w-100 fw-semibold">Manage Pricing</button>
                </div>
            </div>
        </div>

        <!-- Cable TV Module -->
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-tv fs-3 text-danger me-2"></i>
                            <h5 class="fw-bold mb-0">Cable TV</h5>
                        </div>
                        <div class="form-check form-switch fs-4">
                            <input class="form-check-input" type="checkbox" checked>
                        </div>
                    </div>
                    <p class="text-muted small">Set convenience fees for DSTV, GOTV, and Startimes.</p>
                    <button class="btn btn-light border w-100 fw-semibold">Manage Pricing</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection