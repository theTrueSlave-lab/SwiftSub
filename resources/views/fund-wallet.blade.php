@extends('layouts.dashboard')

@section('title', 'Fund Wallet - SwiftSub')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-1">Fund Wallet</h2>
            <p class="text-muted mb-0">Add money to your SwiftSub wallet securely and instantly.</p>
        </div>
    </div>

    <!-- Alert Box -->
    <div id="alertBox" class="alert d-none mb-4" role="alert"></div>

    <div class="row g-4">
        <!-- Automated Bank Transfer -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 text-center">
                    <div class="mb-3">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle" style="width: 64px; height: 64px;">
                            <i class="bi bi-bank fs-3"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-3">Automated Bank Transfer</h5>
                    <p class="text-muted mb-4">Transfer to the account below to fund your wallet instantly. A standard 1% charge (capped at ₦50) applies.</p>
                    
                    <div class="bg-light p-3 rounded-3 text-start mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Bank Name:</span>
                            <span class="fw-bold">Wema Bank</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Account Number:</span>
                            <span class="fw-bold fs-5 text-primary">8234567890</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Account Name:</span>
                            <span class="fw-bold">SwiftSub - John Doe</span>
                        </div>
                    </div>
                    <button class="btn btn-outline-primary w-100 fw-bold" onclick="copyAccountNumber('8234567890')">
                        <i class="bi bi-clipboard me-2"></i>Copy Account Number
                    </button>
                </div>
            </div>
        </div>

        <!-- Online Payment (Card / USSD) -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-credit-card fs-3"></i>
                        </div>
                        <h5 class="fw-bold">Online Payment</h5>
                        <p class="text-muted">Fund securely with your ATM Card, USSD, or Bank Transfer via Paystack.</p>
                    </div>

                    <form id="fundWalletForm" onsubmit="return processOnlineFunding(event)">
                        <div class="mb-4">
                            <label for="amountInput" class="form-label fw-semibold">Amount to Fund (₦)</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light fw-bold">₦</span>
                                <input type="number" id="amountInput" class="form-control" placeholder="Minimum ₦100" min="100" required>
                            </div>
                            <div class="form-text mt-2 text-muted">Gateway processing fees may apply.</div>
                        </div>

                        <button type="submit" id="submitBtn" class="btn btn-success btn-lg w-100 fw-bold">
                            Proceed to Payment
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function showAlert(message, isSuccess = false) {
        const box = document.getElementById('alertBox');
        box.className = `alert alert-${isSuccess ? 'success' : 'danger'} d-block`;
        box.textContent = message;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function copyAccountNumber(accountNumber) {
        navigator.clipboard.writeText(accountNumber).then(() => {
            alert('Account number copied to clipboard: ' + accountNumber);
        }).catch(err => {
            console.error('Failed to copy text: ', err);
        });
    }

    async function processOnlineFunding(event) {
        event.preventDefault();
        
        const amount = parseFloat(document.getElementById('amountInput').value);
        const btn = document.getElementById('submitBtn');

        if (!amount || amount < 100) {
            return showAlert('Minimum funding amount is ₦100.');
        }

        try {
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status"></span>Initializing...`;

            // Make a call to your Laravel backend to initialize the payment gateway
            const response = await apiFetch('/wallet/fund/initialize', {
                method: 'POST',
                body: JSON.stringify({ amount: amount })
            });

            if (response.authorization_url) {
                // Redirect to Paystack / Flutterwave authorization page
                window.location.href = response.authorization_url;
            } else {
                showAlert('Failed to initialize payment gateway.');
                btn.disabled = false;
                btn.textContent = 'Proceed to Payment';
            }

        } catch (err) {
            showAlert(err.message || 'An error occurred while initiating payment.');
            btn.disabled = false;
            btn.textContent = 'Proceed to Payment';
        }
    }
</script>
@endpush