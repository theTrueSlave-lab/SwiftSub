@extends('layouts.dashboard')

@section('title', 'My Profile - SwiftSub')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-1">My Profile</h2>
            <p class="text-muted mb-0">Manage your account settings and security preferences.</p>
        </div>
    </div>

    <!-- Alert Messages -->
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <ul class="mb-0 px-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Left Column: Personal Information -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="bg-primary-subtle text-primary fw-bold rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 64px; height: 64px; font-size: 24px;">
                            {{ substr(auth()->user()->name ?? 'User', 0, 1) }}
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">{{ auth()->user()->name ?? 'User Name' }}</h5>
                            <span class="badge bg-success">Active Customer</span>
                        </div>
                    </div>

                    <hr>
                    <h5 class="fw-bold mb-3 mt-4">Personal Details</h5>
                    
                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control form-control-lg" value="{{ old('name', auth()->user()->name ?? '') }}" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control form-control-lg bg-light" value="{{ old('email', auth()->user()->email ?? '') }}" readonly>
                            <div class="form-text text-muted">Email address cannot be changed. Contact support for assistance.</div>
                        </div>

                        <div class="mb-4">
                            <label for="phone" class="form-label fw-semibold">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control form-control-lg" value="{{ old('phone', auth()->user()->phone ?? '') }}" maxlength="11" required>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold">
                            Save Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column: Security Settings -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Change Password</h5>
                    <form method="POST" action="{{ route('password.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold">Current Password</label>
                            <input type="password" id="current_password" name="current_password" class="form-control form-control-lg" required>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">New Password</label>
                            <input type="password" id="password" name="password" class="form-control form-control-lg" required>
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label fw-semibold">Confirm New Password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control form-control-lg" required>
                        </div>

                        <button type="submit" class="btn btn-outline-dark btn-lg w-100 fw-bold">
                            Update Password
                        </button>
                    </form>
                </div>
            </div>

            <!-- Transaction PIN Update (Optional) -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Update Transaction PIN</h5>
                    <form method="POST" action="{{ route('profile.pin.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_pin" class="form-label fw-semibold">Current PIN</label>
                            <input type="password" id="current_pin" name="current_pin" class="form-control form-control-lg" maxlength="4" placeholder="****" required>
                        </div>

                        <div class="mb-4">
                            <label for="new_pin" class="form-label fw-semibold">New 4-Digit PIN</label>
                            <input type="password" id="new_pin" name="new_pin" class="form-control form-control-lg" maxlength="4" placeholder="****" required>
                        </div>

                        <button type="submit" class="btn btn-outline-primary btn-lg w-100 fw-bold">
                            Update PIN
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection