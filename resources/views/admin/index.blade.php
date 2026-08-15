@extends('layouts.admin')

@section('title', 'Admin Dashboard - SwiftSub')

@section('content')
<div class="container-fluid bg-light min-vh-100 p-0">
    <div class="row g-0">
        
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 bg-white border-end min-vh-100 d-none d-md-block">
            <div class="p-3 border-bottom d-flex align-items-center">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
                    <i class="bi bi-lightning-fill"></i>
                </div>
                <span class="fw-bold fs-5 text-primary">SwiftSub</span>
            </div>
            <div class="list-group list-group-flush mt-3">
                <a href="{{ route('admin.dashboard') }}" class="list-group-item list-group-item-action border-0 text-primary fw-bold">
                    <i class="bi bi-grid-fill small me-2"></i> Dashboard
                </a>
                <a href="{{ route('admin.api-wallets') }}" class="list-group-item list-group-item-action border-0 text-secondary fw-semibold">
                    <i class="bi bi-wallet2 small me-2"></i> API Wallets
                </a>
                <a href="{{ route('admin.users') }}" class="list-group-item list-group-item-action border-0 text-secondary fw-semibold">
                    <i class="bi bi-people small me-2"></i> System Users
                </a>
                <a href="{{ route('admin.services') }}" class="list-group-item list-group-item-action border-0 text-secondary fw-semibold">
                    <i class="bi bi-gear small me-2"></i> Services
                </a>
                <a href="{{ route('admin.transactions') }}" class="list-group-item list-group-item-action border-0 text-secondary fw-semibold">
                    <i class="bi bi-receipt small me-2"></i> Transactions
                </a>
                <a href="{{ route('admin.messaging') }}" class="list-group-item list-group-item-action border-0 text-secondary fw-semibold">
                    <i class="bi bi-envelope small me-2"></i> Messaging
                </a>
                <a href="{{ route('admin.settings') }}" class="list-group-item list-group-item-action border-0 text-secondary fw-semibold">
                    <i class="bi bi-sliders small me-2"></i> Global Settings
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 p-4">
            
            <!-- Top Navbar / Breadcrumb -->
            <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm border">
                <h5 class="mb-0 fw-bold text-dark">Hi, SwiftSub Admin</h5>
                <div class="text-muted small fw-semibold">
                    <i class="bi bi-house-door me-1"></i> Dashboard
                </div>
            </div>

            <!-- Row 1: Wallet Balances (Green Theme) -->
            <div class="row g-3 mb-4">
                <!-- User Wallet -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div class="bg-success-subtle text-success rounded p-3">
                                <i class="bi bi-cash-stack fs-3"></i>
                            </div>
                            <div class="text-end">
                                <h4 class="text-dark fw-bold mb-0">₦{{ number_format($wallets['user'] ?? 40997) }}</h4>
                                <span class="text-muted small fw-semibold">User Wallet</span>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Agent Wallet -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div class="bg-success-subtle text-success rounded p-3">
                                <i class="bi bi-wallet-fill fs-3"></i>
                            </div>
                            <div class="text-end">
                                <h4 class="text-dark fw-bold mb-0">₦{{ number_format($wallets['agent'] ?? 4378) }}</h4>
                                <span class="text-muted small fw-semibold">Agent Wallet</span>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Vendors Wallet -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div class="bg-success-subtle text-success rounded p-3">
                                <i class="bi bi-shop fs-3"></i>
                            </div>
                            <div class="text-end">
                                <h4 class="text-dark fw-bold mb-0">₦{{ number_format($wallets['vendors'] ?? 1090139) }}</h4>
                                <span class="text-muted small fw-semibold">Vendors Wallet</span>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Referrals Wallet -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div class="bg-success-subtle text-success rounded p-3">
                                <i class="bi bi-diagram-2-fill fs-3"></i>
                            </div>
                            <div class="text-end">
                                <h4 class="text-dark fw-bold mb-0">₦{{ number_format($wallets['referrals'] ?? 9595) }}</h4>
                                <span class="text-muted small fw-semibold">Referrals Wallet</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: User Statistics (Orange Theme) -->
            <div class="row g-3 mb-4">
                <!-- Subscribers -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1">{{ number_format($users['subscribers'] ?? 1192) }}</h4>
                                <span class="badge bg-warning text-dark fw-bold">Subscribers</span>
                            </div>
                            <div class="text-warning fs-1 opacity-50">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Agents -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1">{{ number_format($users['agents'] ?? 13) }}</h4>
                                <span class="badge bg-warning text-dark fw-bold">Agents</span>
                            </div>
                            <div class="text-warning fs-1 opacity-50">
                                <i class="bi bi-people-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Vendors -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1">{{ number_format($users['vendors'] ?? 206) }}</h4>
                                <span class="badge bg-warning text-dark fw-bold">Vendors</span>
                            </div>
                            <div class="text-warning fs-1 opacity-50">
                                <i class="bi bi-shop-window"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Total Referrals -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1">{{ number_format($users['referrals'] ?? 84) }}</h4>
                                <span class="badge bg-warning text-dark fw-bold">Referrals</span>
                            </div>
                            <div class="text-warning fs-1 opacity-50">
                                <i class="bi bi-link-45deg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 3: System Statistics (Red/Primary Theme) -->
            <div class="row g-3">
                <!-- Transactions -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 bg-primary text-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1">{{ number_format($stats['transactions'] ?? 476912) }}</h4>
                                <span class="small fw-semibold text-white-50">Total Transactions</span>
                            </div>
                            <div class="fs-1 text-white-50">
                                <i class="bi bi-receipt"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Unread Messages -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 bg-danger text-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1">{{ number_format($stats['unread_messages'] ?? 2) }}</h4>
                                <span class="small fw-semibold text-white-50">Unread Messages</span>
                            </div>
                            <div class="fs-1 text-white-50">
                                <i class="bi bi-envelope-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- API Requests -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 bg-dark text-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1">{{ number_format($stats['api_requests'] ?? 15420) }}</h4>
                                <span class="small fw-semibold text-white-50">API Requests (Today)</span>
                            </div>
                            <div class="fs-1 text-white-50">
                                <i class="bi bi-hdd-network-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Visits -->
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 bg-info text-white">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="fw-bold mb-1">{{ number_format($stats['visits_today'] ?? 145) }}</h4>
                                <span class="small fw-semibold text-white-50">Visits Today</span>
                            </div>
                            <div class="fs-1 text-white-50">
                                <i class="bi bi-eye-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection