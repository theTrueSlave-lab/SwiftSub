@extends('layouts.dashboard')

@section('title', 'Buy Airtime - SwiftSub')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-1">Buy Airtime</h2>
            <p class="text-muted mb-0">Instant airtime top-up for all major Nigerian mobile networks.</p>
        </div>
    </div>

    <!-- Alert Box for Success/Error Messages -->
    <div id="alertBox" class="alert d-none mb-4" role="alert"></div>

    <div class="row g-4">
        <!-- Main Form Column -->
        <div class="col-lg-8">
            <!-- Step 1: Network Selection -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">1. Select Network</h5>
                    <div class="row g-3" id="networkGrid">
                        <div class="col-6 col-sm-3">
                            <div class="network-card active text-center p-3 rounded-3 border cursor-pointer" onclick="selectNetwork('MTN', this)">
                                <div class="network-avatar bg-warning text-dark fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">MTN</div>
                                <span class="fw-semibold d-block">MTN</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="network-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectNetwork('GLO', this)">
                                <div class="network-avatar bg-success text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">GLO</div>
                                <span class="fw-semibold d-block">GLO</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="network-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectNetwork('AIRTEL', this)">
                                <div class="network-avatar bg-danger text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">AIR</div>
                                <span class="fw-semibold d-block">Airtel</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="network-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectNetwork('9MOBILE', this)">
                                <div class="network-avatar bg-dark text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">9MOB</div>
                                <span class="fw-semibold d-block">9mobile</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2: Topup Type -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">2. Topup Type</h5>
                    <div class="mb-3">
                        <select id="airtimeType" class="form-select form-select-lg" onchange="updateSummary()">
                            <option value="VTU" selected>VTU (Virtual Top Up)</option>
                            <option value="SHARE_AND_SELL">Share & Sell</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Step 3: Amount -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">3. Amount (₦)</h5>
                    <div class="mb-3">
                        <input type="number" id="amountInput" class="form-control form-control-lg" placeholder="Minimum ₦50 - Maximum ₦50,000" min="50" max="50000" oninput="updateSummary()">
                    </div>
                    <!-- Quick Amount Chips -->
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-secondary amount-chip" onclick="setAmount(100)">₦100</button>
                        <button type="button" class="btn btn-outline-secondary amount-chip" onclick="setAmount(200)">₦200</button>
                        <button type="button" class="btn btn-outline-secondary amount-chip" onclick="setAmount(500)">₦500</button>
                        <button type="button" class="btn btn-outline-secondary amount-chip" onclick="setAmount(1000)">₦1,000</button>
                        <button type="button" class="btn btn-outline-secondary amount-chip" onclick="setAmount(2000)">₦2,000</button>
                        <button type="button" class="btn btn-outline-secondary amount-chip" onclick="setAmount(5000)">₦5,000</button>
                    </div>
                </div>
            </div>

            <!-- Step 4: Recipient Details -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">4. Recipient Details</h5>
                    <div class="mb-3">
                        <label for="phoneInput" class="form-label fw-semibold">Phone Number</label>
                        <input type="tel" id="phoneInput" class="form-control form-control-lg" placeholder="e.g. 08012345678" maxlength="11" oninput="updateSummary()">
                    </div>
                    <div class="mb-3">
                        <label for="pinInput" class="form-label fw-semibold">4-Digit Transaction PIN</label>
                        <input type="password" id="pinInput" class="form-control form-control-lg" maxlength="4" placeholder="****">
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Column -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm sticky-top" style="top: 24px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Order Summary</h5>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Network</span>
                        <span class="fw-bold" id="summaryNetwork">MTN</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Type</span>
                        <span class="fw-bold" id="summaryType">VTU</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Recipient</span>
                        <span class="fw-bold" id="summaryPhone">-</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold">You Pay</span>
                        <span class="fw-bold fs-4 text-success" id="summaryAmount">₦0.00</span>
                    </div>

                    <button id="submitBtn" class="btn btn-primary btn-lg w-100 fw-bold" onclick="processAirtimePurchase()">
                        Buy Airtime
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let selectedNetwork = 'MTN';

    function selectNetwork(network, element) {
        selectedNetwork = network;
        document.querySelectorAll('.network-card').forEach(card => card.classList.remove('border-primary', 'bg-light', 'active'));
        element.classList.add('border-primary', 'bg-light', 'active');
        updateSummary();
    }

    function setAmount(val) {
        document.getElementById('amountInput').value = val;
        updateSummary();
    }

    function updateSummary() {
        const type = document.getElementById('airtimeType').value;
        const phone = document.getElementById('phoneInput').value;
        const amount = parseFloat(document.getElementById('amountInput').value) || 0;

        document.getElementById('summaryNetwork').textContent = selectedNetwork;
        document.getElementById('summaryType').textContent = type === 'VTU' ? 'VTU' : 'Share & Sell';
        document.getElementById('summaryPhone').textContent = phone || '-';
        document.getElementById('summaryAmount').textContent = `₦${amount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    }

    function showAlert(message, isSuccess = false) {
        const box = document.getElementById('alertBox');
        box.className = `alert alert-${isSuccess ? 'success' : 'danger'} d-block`;
        box.textContent = message;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function processAirtimePurchase() {
        const phone = document.getElementById('phoneInput').value.trim();
        const amount = parseFloat(document.getElementById('amountInput').value);
        const pin = document.getElementById('pinInput').value.trim();
        const type = document.getElementById('airtimeType').value;
        const btn = document.getElementById('submitBtn');

        if (!phone || phone.length < 11) {
            return showAlert('Please enter a valid 11-digit phone number.');
        }
        if (!amount || amount < 50 || amount > 50000) {
            return showAlert('Airtime amount must be between ₦50 and ₦50,000.');
        }
        if (!pin || pin.length !== 4) {
            return showAlert('Please enter your 4-digit transaction PIN.');
        }

        try {
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status"></span>Processing...`;

            // Using centralized apiFetch helper for clean JWT/CSRF & Auth handling
            const response = await apiFetch('/airtime/buy', {
                method: 'POST',
                body: JSON.stringify({
                    network: selectedNetwork,
                    phone: phone,
                    amount: amount,
                    pin: pin,
                    type: type
                })
            });

            showAlert('Airtime purchase successful!', true);
            document.getElementById('amountInput').value = '';
            document.getElementById('phoneInput').value = '';
            document.getElementById('pinInput').value = '';
            updateSummary();

        } catch (err) {
            showAlert(err.message || 'An error occurred while processing your airtime purchase.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Buy Airtime';
        }
    }

    // Initialize initial state
    document.addEventListener('DOMContentLoaded', () => {
        updateSummary();
    });
</script>
@endpush