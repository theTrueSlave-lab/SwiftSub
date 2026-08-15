@extends('layouts.dashboard')

@section('title', 'Education PINs & Result Checkers - SwiftSub')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-1">Education PINs & Result Checkers</h2>
            <p class="text-muted mb-0">Generate WAEC, NECO, NABTEB, and JAMB PINs instantly.</p>
        </div>
    </div>

    <!-- Alert Box -->
    <div id="alertBox" class="alert d-none mb-4" role="alert"></div>

    <div class="row g-4">
        <!-- Main Form Column -->
        <div class="col-lg-8">
            <!-- Step 1: Select Examination Body -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">1. Select Examination Body</h5>
                    <div class="row g-3" id="examGrid">
                        <div class="col-6 col-sm-3">
                            <div class="service-card active text-center p-3 rounded-3 border cursor-pointer border-primary bg-light" onclick="selectExam('WAEC', this)">
                                <div class="service-avatar text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #004b87;">WAEC</div>
                                <span class="fw-semibold d-block">WAEC</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="service-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectExam('NECO', this)">
                                <div class="service-avatar text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #008000;">NECO</div>
                                <span class="fw-semibold d-block">NECO</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="service-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectExam('NABTEB', this)">
                                <div class="service-avatar text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #800000;">NABTEB</div>
                                <span class="fw-semibold d-block">NABTEB</span>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="service-card text-center p-3 rounded-3 border cursor-pointer" onclick="selectExam('JAMB', this)">
                                <div class="service-avatar text-white fw-bold rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #1b7339;">JAMB</div>
                                <span class="fw-semibold d-block">JAMB</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2: Service Details -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">2. Service Details</h5>
                    
                    <div class="mb-3">
                        <label for="packageSelect" class="form-label fw-semibold">Select Product / Service</label>
                        <select id="packageSelect" class="form-select form-select-lg" onchange="updateSummary()">
                            <option value="">-- Choose Option --</option>
                        </select>
                    </div>

                    <!-- Dynamic Field: JAMB Profile Code -->
                    <div class="mb-3" id="profileCodeGroup" style="display: none;">
                        <label for="profileCodeInput" class="form-label fw-semibold">JAMB Profile Code</label>
                        <input type="text" id="profileCodeInput" class="form-control form-control-lg" placeholder="e.g. 1234567890" oninput="updateSummary()">
                    </div>

                    <div class="mb-3">
                        <label for="quantitySelect" class="form-label fw-semibold">Quantity</label>
                        <select id="quantitySelect" class="form-select form-select-lg" onchange="updateSummary()">
                            <option value="1">1 PIN</option>
                            <option value="2">2 PINs</option>
                            <option value="3">3 PINs</option>
                            <option value="4">4 PINs</option>
                            <option value="5">5 PINs</option>
                            <option value="10">10 PINs</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="phoneInput" class="form-label fw-semibold">Phone Number (For PIN SMS Delivery)</label>
                        <input type="tel" id="phoneInput" class="form-control form-control-lg" placeholder="e.g. 08012345678" maxlength="11">
                    </div>
                </div>
            </div>

            <!-- Step 3: Security Verification -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">3. Security Verification</h5>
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
                        <span class="text-muted">Exam Body</span>
                        <span class="fw-bold" id="summaryExam">WAEC</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Product</span>
                        <span class="fw-bold text-end" id="summaryProduct">-</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2" id="summaryProfileRow" style="display: none;">
                        <span class="text-muted">Profile Code</span>
                        <span class="fw-bold" id="summaryProfileCode">-</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Quantity</span>
                        <span class="fw-bold" id="summaryQuantity">1</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Unit Price</span>
                        <span class="fw-bold" id="summaryUnitPrice">₦0.00</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold">Total Amount</span>
                        <span class="fw-bold fs-4 text-success" id="summaryTotal">₦0.00</span>
                    </div>
                    <button id="submitBtn" class="btn btn-primary btn-lg w-100 fw-bold" onclick="processEducationPurchase()">
                        Generate PIN(s)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let selectedExam = 'WAEC';

    // Education Products Database
    const EDU_PRODUCTS = {
        WAEC: [
            { id: 'waec-result', name: 'WAEC Result Checker PIN', price: 3800 }
        ],
        NECO: [
            { id: 'neco-token', name: 'NECO Result Token', price: 1200 }
        ],
        NABTEB: [
            { id: 'nabteb-pin', name: 'NABTEB Result Checker PIN', price: 1000 }
        ],
        JAMB: [
            { id: 'jamb-utme', name: 'JAMB UTME PIN with Mock', price: 4700 },
            { id: 'jamb-direct-entry', name: 'JAMB Direct Entry PIN', price: 4700 }
        ]
    };

    function selectExam(exam, element) {
        selectedExam = exam;
        
        document.querySelectorAll('.service-card').forEach(card => card.classList.remove('border-primary', 'bg-light', 'active'));
        element.classList.add('border-primary', 'bg-light', 'active');

        const profileGroup = document.getElementById('profileCodeGroup');
        const profileSummaryRow = document.getElementById('summaryProfileRow');

        if (selectedExam === 'JAMB') {
            profileGroup.style.display = 'block';
            profileSummaryRow.style.display = 'flex';
        } else {
            profileGroup.style.display = 'none';
            profileSummaryRow.style.display = 'none';
        }

        loadPackages();
    }

    function loadPackages() {
        const select = document.getElementById('packageSelect');
        select.innerHTML = '<option value="">-- Choose Option --</option>';
        
        const products = EDU_PRODUCTS[selectedExam] || [];
        
        products.forEach(prod => {
            const opt = document.createElement('option');
            opt.value = prod.id;
            opt.dataset.price = prod.price;
            opt.dataset.name = prod.name;
            opt.textContent = `${prod.name} - ₦${prod.price.toLocaleString()}`;
            select.appendChild(opt);
        });

        if (products.length > 0) {
            select.selectedIndex = 1;
        }

        updateSummary();
    }

    function updateSummary() {
        const packageSelect = document.getElementById('packageSelect');
        const selectedOpt = packageSelect.options[packageSelect.selectedIndex];
        const quantity = parseInt(document.getElementById('quantitySelect').value) || 1;
        const profileCode = document.getElementById('profileCodeInput').value.trim();

        const prodName = selectedOpt && selectedOpt.value ? selectedOpt.dataset.name : '-';
        const unitPrice = selectedOpt && selectedOpt.value ? parseFloat(selectedOpt.dataset.price) : 0;
        const totalPrice = unitPrice * quantity;

        document.getElementById('summaryExam').textContent = selectedExam;
        document.getElementById('summaryProduct').textContent = prodName;
        document.getElementById('summaryQuantity').textContent = quantity;
        document.getElementById('summaryProfileCode').textContent = profileCode || '-';
        document.getElementById('summaryUnitPrice').textContent = `₦${unitPrice.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        document.getElementById('summaryTotal').textContent = `₦${totalPrice.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    }

    function showAlert(message, isSuccess = false) {
        const box = document.getElementById('alertBox');
        box.className = `alert alert-${isSuccess ? 'success' : 'danger'} d-block`;
        box.textContent = message;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function processEducationPurchase() {
        const packageSelect = document.getElementById('packageSelect');
        const selectedOpt = packageSelect.options[packageSelect.selectedIndex];
        const quantity = parseInt(document.getElementById('quantitySelect').value) || 1;
        const phone = document.getElementById('phoneInput').value.trim();
        const profileCode = document.getElementById('profileCodeInput').value.trim();
        const pin = document.getElementById('pinInput').value.trim();
        const btn = document.getElementById('submitBtn');

        if (!packageSelect.value) return showAlert('Please select an education service option.');
        if (selectedExam === 'JAMB' && !profileCode) return showAlert('Please enter candidate JAMB Profile Code.');
        if (!phone || phone.length < 11) return showAlert('Please enter a valid 11-digit phone number for delivery.');
        if (!pin || pin.length !== 4) return showAlert('Please enter your 4-digit transaction PIN.');

        try {
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status"></span>Processing...`;

            // Using centralized apiFetch helper mapped to standard Laravel backend formats
            const response = await apiFetch('/education/buy', {
                method: 'POST',
                body: JSON.stringify({
                    exam: selectedExam,
                    productId: packageSelect.value,
                    productName: selectedOpt.dataset.name,
                    unitPrice: parseFloat(selectedOpt.dataset.price),
                    quantity: quantity,
                    amount: parseFloat(selectedOpt.dataset.price) * quantity,
                    profileCode: selectedExam === 'JAMB' ? profileCode : null,
                    phone: phone,
                    pin: pin
                })
            });

            showAlert('Education PIN(s) generated successfully! Check your SMS and transaction history.', true);
            document.getElementById('pinInput').value = '';
            document.getElementById('profileCodeInput').value = '';
            updateSummary();

        } catch (err) {
            showAlert(err.message || 'An error occurred during transaction.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Generate PIN(s)';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadPackages();
    });
</script>
@endpush