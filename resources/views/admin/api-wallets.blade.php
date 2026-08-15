@extends('layouts.admin')

@section('title', 'API Wallets - SwiftSub Admin')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">API Wallets</h2>
            <p class="text-muted">Monitor and manage your third-party provider balances.</p>
        </div>
        <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#addProviderModal">
            <i class="bi bi-plus-lg me-2"></i>Add Provider
        </button>
    </div>

    <div class="row g-4">
        <!-- VTPass Wallet -->
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="bg-primary-subtle text-primary p-2 rounded">
                            <i class="bi bi-hdd-network fs-4"></i>
                        </div>
                        <span class="badge bg-success">Active</span>
                    </div>
                    <h5 class="fw-bold">VTPass</h5>
                    <h3 class="text-dark fw-bold mb-1">₦{{ number_format(150230.50, 2) }}</h3>
                    <p class="text-muted small mb-4">Last synced: 10 mins ago</p>
                    <button class="btn btn-outline-primary w-100 fw-bold">Update API Keys</button>
                </div>
            </div>
        </div>

        <!-- Paystack Wallet -->
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="bg-info-subtle text-info p-2 rounded">
                            <i class="bi bi-credit-card fs-4"></i>
                        </div>
                        <span class="badge bg-success">Active</span>
                    </div>
                    <h5 class="fw-bold">Paystack (Gateway)</h5>
                    <h3 class="text-dark fw-bold mb-1">₦{{ number_format(840900.00, 2) }}</h3>
                    <p class="text-muted small mb-4">Last synced: 2 mins ago</p>
                    <button class="btn btn-outline-info w-100 fw-bold">Update API Keys</button>
                </div>
            </div>
        </div>

        <!-- Monnify Wallet -->
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="bg-dark-subtle text-dark p-2 rounded">
                            <i class="bi bi-bank fs-4"></i>
                        </div>
                        <span class="badge bg-warning text-dark">Low Balance</span>
                    </div>
                    <h5 class="fw-bold">Monnify (Virtual Accounts)</h5>
                    <h3 class="text-dark fw-bold mb-1">₦{{ number_format(5000.00, 2) }}</h3>
                    <p class="text-muted small mb-4">Last synced: 1 hour ago</p>
                    <button class="btn btn-outline-dark w-100 fw-bold">Update API Keys</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection