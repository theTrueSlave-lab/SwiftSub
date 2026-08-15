@extends('layouts.admin')

@section('title', 'User Management - SwiftSub Admin')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">System Users</h2>
            <p class="text-muted">Manage subscribers, agents, and vendors.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
            <input type="text" class="form-control w-25" placeholder="Search by name or email...">
            <select class="form-select w-auto">
                <option value="">All Roles</option>
                <option value="user">Subscribers</option>
                <option value="agent">Agents</option>
                <option value="vendor">Vendors</option>
            </select>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Name</th>
                            <th>Email & Phone</th>
                            <th>Role</th>
                            <th>Wallet Balance</th>
                            <th>Status</th>
                            <th class="pe-4 text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Loop through $users here -->
                        <tr>
                            <td class="ps-4 fw-bold">John Doe</td>
                            <td>
                                john@example.com<br>
                                <small class="text-muted">08012345678</small>
                            </td>
                            <td><span class="badge bg-primary-subtle text-primary">Agent</span></td>
                            <td class="fw-bold text-success">₦45,000.00</td>
                            <td><span class="badge bg-success">Active</span></td>
                            <td class="pe-4 text-end">
                                <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                                <button class="btn btn-sm btn-danger"><i class="bi bi-slash-circle"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection