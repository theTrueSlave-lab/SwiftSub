@extends('layouts.admin')

@section('title', 'Messaging - SwiftSub Admin')

@section('content')
<div class="container-fluid py-4">
    <h2 class="fw-bold mb-4">Messaging & Broadcasts</h2>

    <div class="row g-4">
        <!-- Compose Message -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom p-3 fw-bold">
                    Compose Broadcast
                </div>
                <div class="card-body p-4">
                    <form action="#" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Target Audience</label>
                            <select class="form-select" name="audience">
                                <option value="all">All Users</option>
                                <option value="agents">Agents Only</option>
                                <option value="vendors">Vendors Only</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Subject</label>
                            <input type="text" class="form-control" name="subject" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Message Body</label>
                            <textarea class="form-control" name="message" rows="5" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary fw-bold px-4">
                            <i class="bi bi-send me-2"></i>Send Broadcast
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Recent Broadcasts -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom p-3 fw-bold">
                    Recent Messages
                </div>
                <div class="list-group list-group-flush">
                    <div class="list-group-item p-3">
                        <div class="d-flex justify-content-between mb-1">
                            <h6 class="fw-bold mb-0">System Maintenance Update</h6>
                            <small class="text-muted">Yesterday</small>
                        </div>
                        <p class="mb-1 text-muted small">Sent to: All Users</p>
                        <span class="badge bg-success-subtle text-success">Delivered (1,192)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection