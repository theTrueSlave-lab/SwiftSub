@extends('layouts.admin')

@section('title', 'Global Settings - SwiftSub Admin')

@section('content')
<div class="container-fluid py-4">
    <h2 class="fw-bold mb-4">Platform Settings</h2>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <!-- Tabs -->
            <ul class="nav nav-tabs p-3 pb-0" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#general" type="button">General</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#payment" type="button">Payment & Fees</button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content p-4">
                <!-- General Settings -->
                <div class="tab-pane fade show active" id="general">
                    <form action="#" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Platform Name</label>
                                <input type="text" class="form-control" value="SwiftSub" name="site_name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Support Email</label>
                                <input type="email" class="form-control" value="support@swiftsub.com" name="support_email">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Customer Care Phone</label>
                                <input type="text" class="form-control" value="08012345678" name="support_phone">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Maintenance Mode</label>
                                <select class="form-select" name="maintenance_mode">
                                    <option value="0" selected>Disabled (Live)</option>
                                    <option value="1">Enabled (Offline)</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary fw-bold">Save General Settings</button>
                    </form>
                </div>

                <!-- Payment Settings -->
                <div class="tab-pane fade" id="payment">
                    <form action="#" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Wallet Funding Fee (%)</label>
                                <input type="number" step="0.1" class="form-control" value="1.5" name="funding_fee">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Minimum Wallet Funding (₦)</label>
                                <input type="number" class="form-control" value="100" name="min_funding">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary fw-bold">Save Payment Settings</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection