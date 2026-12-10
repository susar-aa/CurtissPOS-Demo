<?php
/**
 * Curtiss POS - Customer Phone OTP Login & Registration
 * Stage 05: Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth_helper.php';

// If already logged in, redirect to profile
if (WebAuth::isLoggedIn()) {
    $redirect = $_GET['redirect'] ?? 'profile.php';
    header('Location: ' . $redirect);
    exit();
}

$pageTitle = 'Customer Sign In / Register — CurtissPOS';
$csrfToken = WebAuth::getCsrfToken();
$redirectUrl = htmlspecialchars($_GET['redirect'] ?? 'profile.php', ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 440px; margin: 40px auto; width: 100%;">
    <div style="background: #ffffff; border: 1px solid var(--kk-border); border-radius: 20px; padding: 36px 32px; box-shadow: var(--kk-shadow); display: flex; flex-direction: column; gap: 24px;">

        <!-- Auth Header -->
        <div style="text-align: center; display: flex; flex-direction: column; align-items: center; gap: 10px;">
            <div style="width: 48px; height: 48px; border-radius: 14px; background: #0f172a; display: flex; align-items: center; justify-content: center; color: #ffffff;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                    <line x1="12" y1="18" x2="12.01" y2="18"></line>
                </svg>
            </div>
            <h2 style="font-size: 20px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">
                Sign In or Register
            </h2>
            <p style="font-size: 13px; color: #64748b; line-height: 1.5;" id="authHeaderSub">
                Enter your mobile phone number to receive a one-time verification code.
            </p>
        </div>

        <!-- Alert Banner -->
        <div id="authAlert" style="display: none; padding: 12px 14px; border-radius: 12px; font-size: 12.5px; font-weight: 600; line-height: 1.4;"></div>

        <!-- STEP 1: Phone Number Input -->
        <form id="phoneForm" onsubmit="handleSendOtp(event)" style="display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                    Mobile Phone Number
                </label>
                <div style="display: flex; align-items: center; border: 1px solid var(--kk-border); border-radius: 12px; background: #ffffff; overflow: hidden; transition: border-color 0.15s ease;">
                    <div style="padding: 10px 14px; background: #f8fafc; border-right: 1px solid var(--kk-border); font-size: 13px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                        <span>+94</span>
                    </div>
                    <input type="tel" id="inputPhone" name="phone" placeholder="077 123 4567" required
                           style="flex: 1; border: none; padding: 10px 14px; font-size: 14px; font-weight: 600; font-family: inherit; outline: none; color: #0f172a;"
                           autocomplete="tel" autofocus>
                </div>
                <span style="font-size: 11px; color: #94a3b8;">Format: 0771234567 or 771234567</span>
            </div>

            <button type="submit" id="btnSendOtp" class="kk-btn kk-btn-primary" style="height: 44px; font-size: 14px; border-radius: 12px;">
                <span>Send Verification Code</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </button>
        </form>

        <!-- STEP 2: OTP Code Verification (Initially Hidden) -->
        <form id="otpForm" onsubmit="handleVerifyOtp(event)" style="display: none; flex-direction: column; gap: 16px;">
            <div style="background: #f8fafc; border: 1px solid var(--kk-border); border-radius: 12px; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                    <span id="displayPhone" style="font-size: 13px; font-weight: 700; color: #0f172a;"></span>
                </div>
                <button type="button" onclick="handleChangePhone()" style="background: none; border: none; color: #0284c7; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: underline;">
                    Change
                </button>
            </div>

            <div style="display: flex; flex-direction: column; gap: 6px;">
                <label style="font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                    6-Digit Verification Code
                </label>
                <input type="text" id="inputOtp" name="otp_code" maxlength="6" placeholder="• • • • • •" required
                       style="text-align: center; letter-spacing: 0.35em; font-size: 22px; font-weight: 800; padding: 10px; border: 1px solid var(--kk-border); border-radius: 12px; outline: none; font-family: monospace; color: #0f172a;">
                <span style="font-size: 11.5px; color: #94a3b8; text-align: center;">Enter the 6-digit code sent to your phone</span>
            </div>

            <button type="submit" id="btnVerifyOtp" class="kk-btn kk-btn-primary" style="height: 44px; font-size: 14px; border-radius: 12px;">
                <span>Verify & Sign In</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </button>

            <!-- Resend / Cooldown Section -->
            <div style="text-align: center; font-size: 12px; color: #64748b; display: flex; justify-content: center; align-items: center; gap: 6px;">
                <span id="timerText">Resend available in <strong id="countdown">60</strong>s</span>
                <button type="button" id="btnResend" onclick="handleResendOtp()" style="display: none; background: none; border: none; color: #0f172a; font-weight: 800; font-size: 12px; cursor: pointer; text-decoration: underline;">
                    Resend Code
                </button>
            </div>
        </form>

        <div style="border-top: 1px solid var(--kk-border); padding-top: 16px; font-size: 11.5px; color: #94a3b8; text-align: center; line-height: 1.5;">
            Protected by Phone Verification. If you have shopped at CurtissPOS in Kurunegala or Colombo, your purchase history will automatically link.
        </div>
    </div>
</div>

<script>
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const REDIRECT_URL = <?= json_encode($redirectUrl) ?>;

let currentPhone = '';
let countdownTimer = null;
let secondsRemaining = 60;

function showAlert(message, type = 'error') {
    const alertEl = document.getElementById('authAlert');
    alertEl.style.display = 'block';
    if (type === 'error') {
        alertEl.style.background = '#fee2e2';
        alertEl.style.color = '#b91c1c';
        alertEl.style.border = '1px solid #fca5a5';
    } else {
        alertEl.style.background = '#dcfce7';
        alertEl.style.color = '#15803d';
        alertEl.style.border = '1px solid #86efac';
    }
    alertEl.textContent = message;
}

function clearAlert() {
    const alertEl = document.getElementById('authAlert');
    alertEl.style.display = 'none';
    alertEl.textContent = '';
}

async function handleSendOtp(e) {
    e.preventDefault();
    clearAlert();

    const phoneInput = document.getElementById('inputPhone');
    const phone = phoneInput.value.trim();
    if (!phone) {
        showAlert('Please enter your phone number.');
        return;
    }

    const btn = document.getElementById('btnSendOtp');
    btn.disabled = true;
    btn.innerHTML = '<span>Sending code...</span>';

    try {
        const resp = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ action: 'request_otp', phone: phone, csrf_token: CSRF_TOKEN })
        });
        const data = await resp.json();

        if (data.success) {
            currentPhone = data.phone || phone;
            document.getElementById('displayPhone').textContent = currentPhone;
            document.getElementById('phoneForm').style.display = 'none';
            document.getElementById('otpForm').style.display = 'flex';
            document.getElementById('authHeaderSub').textContent = 'Enter the 6-digit verification code sent to your phone.';
            document.getElementById('inputOtp').focus();
            showAlert('Verification code sent!', 'success');
            startCountdown(data.wait_sec || 60);
        } else {
            showAlert(data.message || 'Failed to send verification code.');
        }
    } catch (err) {
        showAlert('Network error while requesting code. Please try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Send Verification Code</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>';
    }
}

async function handleVerifyOtp(e) {
    e.preventDefault();
    clearAlert();

    const otpInput = document.getElementById('inputOtp');
    const otp = otpInput.value.trim();
    if (!otp || otp.length !== 6) {
        showAlert('Please enter the complete 6-digit verification code.');
        return;
    }

    const btn = document.getElementById('btnVerifyOtp');
    btn.disabled = true;
    btn.innerHTML = '<span>Verifying...</span>';

    try {
        const resp = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ action: 'verify_otp', phone: currentPhone, otp_code: otp, csrf_token: CSRF_TOKEN })
        });
        const data = await resp.json();

        if (data.success) {
            showAlert('Authentication successful! Redirecting...', 'success');
            setTimeout(() => {
                window.location.href = REDIRECT_URL;
            }, 600);
        } else {
            showAlert(data.message || 'Verification failed.');
            btn.disabled = false;
            btn.innerHTML = '<span>Verify & Sign In</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
        }
    } catch (err) {
        showAlert('Network error while verifying. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<span>Verify & Sign In</span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
    }
}

async function handleResendOtp() {
    clearAlert();
    try {
        const resp = await fetch('api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ action: 'resend_otp', phone: currentPhone, csrf_token: CSRF_TOKEN })
        });
        const data = await resp.json();

        if (data.success) {
            showAlert('New verification code sent!', 'success');
            startCountdown(60);
        } else {
            showAlert(data.message || 'Cannot resend yet.');
        }
    } catch (err) {
        showAlert('Network error while resending. Please try again.');
    }
}

function handleChangePhone() {
    clearInterval(countdownTimer);
    clearAlert();
    document.getElementById('otpForm').style.display = 'none';
    document.getElementById('phoneForm').style.display = 'flex';
    document.getElementById('authHeaderSub').textContent = 'Enter your mobile phone number to receive a one-time verification code.';
    document.getElementById('inputPhone').focus();
}

function startCountdown(seconds) {
    clearInterval(countdownTimer);
    secondsRemaining = seconds;
    const timerText = document.getElementById('timerText');
    const countdownEl = document.getElementById('countdown');
    const btnResend = document.getElementById('btnResend');

    timerText.style.display = 'inline';
    btnResend.style.display = 'none';
    countdownEl.textContent = secondsRemaining;

    countdownTimer = setInterval(() => {
        secondsRemaining--;
        if (secondsRemaining <= 0) {
            clearInterval(countdownTimer);
            timerText.style.display = 'none';
            btnResend.style.display = 'inline';
        } else {
            countdownEl.textContent = secondsRemaining;
        }
    }, 1000);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
