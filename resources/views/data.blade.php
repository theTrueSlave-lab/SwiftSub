@extends('layouts.dashboard')

@section('title', 'Purchase Data Bundle - SwiftSub')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-1">Purchase Data Bundle</h2>
            <p class="text-muted mb-0">Select your network provider and buy affordable data bundles instantly.</p>
        </div>
    </div>

    <!-- Alert Box for Notifications -->
    <div id="alertBox" class="alert d-none mb-4" role="alert"></div>

    <div class="row g-4">
        <!-- Main Purchase Form Column -->
        <div class="col-lg-8">
            <!-- Step 1: Network Selection -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">1. Select Network</h5>
                    <div class="row g-3" id="networkGrid">
                        <div class="col-6 col-sm-3">
                            <div class="network-card active text-center p-3 rounded-3 border cursor-pointer border-primary bg-light" onclick="selectNetwork('MTN', this)">
                                <div class="network-avatar text-dark fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #ffcc00;">MTN</div>
                                <span class="fw-semibold d-block">MTN</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="network-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectNetwork('GLO', this)">
                                <div class="network-avatar text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #28a745;">GLO</div>
                                <span class="fw-semibold d-block">GLO</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="network-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectNetwork('AIRTEL', this)">
                                <div class="network-avatar text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #ff0000;">AIRTEL</div>
                                <span class="fw-semibold d-block">Airtel</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="network-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectNetwork('9MOBILE', this)">
                                <div class="network-avatar text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #005c2b;">9MOB</div>
                                <span class="fw-semibold d-block">9mobile</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2: Data Plan Type -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">2. Select Plan Type</h5>
                    <div class="mb-3">
                        <label for="dataTypeSelect" class="form-label fw-semibold">Data Category</label>
                        <select id="dataTypeSelect" class="form-select form-select-lg" onchange="loadDataPlans()">
                            <option value="SME">SME Data</option>
                            <option value="GIFTING">Direct Gifting</option>
                            <option value="CORPORATE">Corporate Gifting</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Step 3: Package Selection -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">3. Select Data Plan</h5>
                    <div class="mb-3">
                        <label for="planSelect" class="form-label fw-semibold">Available Packages</label>
                        <select id="planSelect" class="form-select form-select-lg" onchange="updateSummary()">
                            <option value="">-- Select a Data Plan --</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Step 4: Recipient & Transaction Security -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">4. Recipient Details & Security</h5>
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
                        <span class="text-muted">Plan Type</span>
                        <span class="fw-bold" id="summaryType">SME</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Package</span>
                        <span class="fw-bold text-end" id="summaryPlan">-</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Recipient</span>
                        <span class="fw-bold" id="summaryPhone">-</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold">Amount</span>
                        <span class="fw-bold fs-4 text-success" id="summaryAmount">₦0.00</span>
                    </div>

                    <button id="submitBtn" class="btn btn-primary btn-lg w-100 fw-bold" onclick="processDataPurchase()">
                        Buy Data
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

    // Data Plans Catalog
    const DATA_PLANS = {
        MTN: {
            SME: [
                { id: 'mtn-500mb-sme', name: '500MB SME (30 Days)', price: 140 },
                { id: 'mtn-1gb-sme', name: '1.0GB SME (30 Days)', price: 270 },
                { id: 'mtn-2gb-sme', name: '2.0GB SME (30 Days)', price: 540 },
                { id: 'mtn-3gb-sme', name: '3.0GB SME (30 Days)', price: 810 },
                { id: 'mtn-5gb-sme', name: '5.0GB SME (30 Days)', price: 1350 },
                { id: 'mtn-10gb-sme', name: '10.0GB SME (30 Days)', price: 2700 }
            ],
            GIFTING: [
                { id: 'mtn-1gb-gift', name: '1.0GB Direct Gifting (30 Days)', price: 350 },
                { id: 'mtn-3.5gb-gift', name: '3.5GB Direct Gifting (30 Days)', price: 1100 },
                { id: 'mtn-7gb-gift', name: '7.0GB Direct Gifting (30 Days)', price: 2100 }
            ],
            CORPORATE: [
                { id: 'mtn-1gb-cg', name: '1.0GB Corporate Gifting (30 Days)', price: 280 },
                { id: 'mtn-2gb-cg', name: '2.0GB Corporate Gifting (30 Days)', price: 560 },
                { id: 'mtn-5gb-cg', name: '5.0GB Corporate Gifting (30 Days)', price: 1400 }
            ]
        },
        GLO: {
            SME: [
                { id: 'glo-1gb-sme', name: '1.0GB SME (30 Days)', price: 250 },
                { id: 'glo-2gb-sme', name: '2.0GB SME (30 Days)', price: 500 },
                { id: 'glo-5gb-sme', name: '5.0GB SME (30 Days)', price: 1250 }
            ],
            GIFTING: [
                { id: 'glo-1.25gb-gift', name: '1.25GB Gifting (30 Days)', price: 470 },
                { id: 'glo-2.9gb-gift', name: '2.9GB Gifting (30 Days)', price: 940 }
            ],
            CORPORATE: [
                { id: 'glo-1gb-cg', name: '1.0GB Corporate Gifting (30 Days)', price: 260 },
                { id: 'glo-3gb-cg', name: '3.0GB Corporate Gifting (30 Days)', price: 780 }
            ]
        },
        AIRTEL: {
            SME: [
                { id: 'airtel-1gb-sme', name: '1.0GB SME (30 Days)', price: 280 },
                { id: 'airtel-2gb-sme', name: '2.0GB SME (30 Days)', price: 560 }
            ],
            GIFTING: [
                { id: 'airtel-1.5gb-gift', name: '1.5GB Direct Gifting (30 Days)', price: 500 },
                { id: 'airtel-3gb-gift', name: '3.0GB Direct Gifting (30 Days)', price: 1000 }
            ],
            CORPORATE: [
                { id: 'airtel-1gb-cg', name: '1.0GB Corporate Gifting (30 Days)', price: 275 },
                { id: 'airtel-2gb-cg', name: '2.0GB Corporate Gifting (30 Days)', price: 550 },
                { id: 'airtel-10gb-cg', name: '10.0GB Corporate Gifting (30 Days)', price: 2750 }
            ]
        },
        '9MOBILE': {
            SME: [
                { id: '9mob-1gb-sme', name: '1.0GB SME (30 Days)', price: 220 },
                { id: '9mob-2gb-sme', name: '2.0GB SME (30 Days)', price: 440 },
                { id: '9mob-5gb-sme', name: '5.0GB SME (30 Days)', price: 1100 }
            ],
            GIFTING: [
                { id: '9mob-1.5gb-gift', name: '1.5GB Gifting (30 Days)', price: 500 },
                { id: '9mob-4.5gb-gift', name: '4.5GB Gifting (30 Days)', price: 1000 }
            ],
            CORPORATE: [
                { id: '9mob-1gb-cg', name: '1.0GB Corporate Gifting (30 Days)', price: 230 },
                { id: '9mob-3gb-cg', name: '3.0GB Corporate Gifting (30 Days)', price: 690 }
            ]
        }
    };

    function selectNetwork(network, element) {
        selectedNetwork = network;
        document.querySelectorAll('.network-card').forEach(card => card.classList.remove('border-primary', 'bg-light', 'active'));
        element.classList.add('border-primary', 'bg-light', 'active');
        
        loadDataPlans();
        updateSummary();
    }

    function loadDataPlans() {
        const type = document.getElementById('dataTypeSelect').value;
        const planSelect = document.getElementById('planSelect');
        planSelect.innerHTML = '<option value="">-- Select a Data Plan --</option>';

        const netPlans = DATA_PLANS[selectedNetwork] || {};
        const plans = netPlans[type] || [];

        if (plans.length === 0) {
            const opt = document.createElement('option');
            opt.textContent = 'No plans available for this type';
            opt.disabled = true;
            planSelect.appendChild(opt);
        } else {
            plans.forEach(plan => {
                const opt = document.createElement('option');
                opt.value = plan.id;
                opt.dataset.price = plan.price;
                opt.dataset.name = plan.name;
                opt.textContent = `${plan.name} - ₦${plan.price.toLocaleString()}`;
                planSelect.appendChild(opt);
            });
        }
        updateSummary();
    }

    function updateSummary() {
        const type = document.getElementById('dataTypeSelect').value;
        const planSelect = document.getElementById('planSelect');
        const selectedOpt = planSelect.options[planSelect.selectedIndex];
        const phone = document.getElementById('phoneInput').value.trim();

        const planName = selectedOpt && selectedOpt.value ? selectedOpt.dataset.name : '-';
        const amount = selectedOpt && selectedOpt.value ? parseFloat(selectedOpt.dataset.price) : 0;

        document.getElementById('summaryNetwork').textContent = selectedNetwork;
        document.getElementById('summaryType').textContent = type;
        document.getElementById('summaryPlan').textContent = planName;
        document.getElementById('summaryPhone').textContent = phone || '-';
        document.getElementById('summaryAmount').textContent = `₦${amount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    }

    function showAlert(message, isSuccess = false) {
        const box = document.getElementById('alertBox');
        box.className = `alert alert-${isSuccess ? 'success' : 'danger'} d-block`;
        box.textContent = message;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function processDataPurchase() {
        const type = document.getElementById('dataTypeSelect').value;
        const planSelect = document.getElementById('planSelect');
        const selectedOpt = planSelect.options[planSelect.selectedIndex];
        const phone = document.getElementById('phoneInput').value.trim();
        const pin = document.getElementById('pinInput').value.trim();
        const btn = document.getElementById('submitBtn');

        if (!planSelect.value) {
            return showAlert('Please choose a valid data plan.');
        }
        if (!phone || phone.length < 11) {
            return showAlert('Please enter a valid 11-digit phone number.');
        }
        if (!pin || pin.length !== 4) {
            return showAlert('Please enter your 4-digit transaction PIN.');
        }

        try {
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status"></span>Processing...`;

            const response = await apiFetch('/data/buy', {
                method: 'POST',
                body: JSON.stringify({
                    network: selectedNetwork,
                    dataType: type,
                    planId: planSelect.value,
                    planName: selectedOpt.dataset.name,
                    amount: parseFloat(selectedOpt.dataset.price),
                    phone: phone,
                    pin: pin
                })
            });

            showAlert('Data bundle purchased successfully!', true);
            document.getElementById('planSelect').value = '';
            document.getElementById('phoneInput').value = '';
            document.getElementById('pinInput').value = '';
            updateSummary();

        } catch (err) {
            showAlert(err.message || 'An error occurred during data purchase.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Buy Data';
        }
    }

    // Initialize data plans on initial load
    document.addEventListener('DOMContentLoaded', () => {
        loadDataPlans();
        updateSummary();
    });
</script>
@endpush