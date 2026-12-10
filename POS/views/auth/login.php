<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle ?? 'Sign In | Curtiss POS', ENT_QUOTES, 'UTF-8') ?></title>
    <!-- CurtissPOS Progressive Web App (PWA) -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="CurtissPOS">
    <meta name="application-name" content="CurtissPOS">
    <link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/icons/favicon-16x16.png">
    <link rel="shortcut icon" href="assets/icons/favicon-32x32.png">
    <script src="assets/js/pwa.js" defer></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(226, 232, 240, 0.6) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(241, 245, 249, 0.8) 0px, transparent 50%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            min-height: 100dvh;
            padding: 1.5rem;
            color: #09090b;
        }

        /* ── White Auth Card ── */
        .auth-card {
            width: 100%;
            max-width: 410px;
            background: #ffffff;
            border: 1px solid #f1f1f4;
            border-radius: 28px;
            padding: 36px 30px 24px;
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.07);
            position: relative;
            animation: cardFadeUp 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes cardFadeUp {
            from { opacity: 0; transform: translateY(14px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* ── Brand Header ── */
        .auth-brand {
            text-align: center;
            margin-bottom: 22px;
        }

        .auth-logo-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 44px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .auth-logo-img {
            height: 245px;
            width: auto;
            max-width: none;
            object-fit: contain;
            user-select: none;
            pointer-events: none;
        }

        .auth-subtitle {
            font-size: 13.5px;
            color: #64748b;
            font-weight: 500;
            letter-spacing: -0.01em;
            margin: 0;
        }

        /* ── Segmented Mode Tabs ── */
        .auth-mode-tabs {
            background: #f4f4f5;
            border-radius: 14px;
            padding: 4px;
            display: flex;
            gap: 4px;
            margin-bottom: 22px;
        }

        .auth-mode-tab {
            flex: 1;
            border: none;
            background: transparent;
            padding: 9px 14px;
            border-radius: 10px;
            font-size: 0.84rem;
            font-weight: 600;
            color: #71717a;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
        }

        .auth-mode-tab:hover {
            color: #09090b;
        }

        .auth-mode-tab.active {
            background: #ffffff;
            color: #09090b;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            font-weight: 700;
        }

        /* ── Error Alert ── */
        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fee2e2;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: alertShake 0.35s ease;
        }

        @keyframes alertShake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-4px); }
            40%, 80% { transform: translateX(4px); }
        }

        .prompt-text {
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
            text-align: center;
            margin: 0 0 16px;
        }

        /* ── 6 PIN Dots Indicator ── */
        .pin-dots-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 14px;
            margin: 12px 0 24px;
        }

        .pin-dot {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            border: 2px solid #cbd5e1;
            background-color: transparent;
            transition: all 0.18s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .pin-dot.filled {
            background-color: #09090b;
            border-color: #09090b;
            transform: scale(1.18);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.22);
        }

        .pin-dot.success {
            background-color: #10b981 !important;
            border-color: #10b981 !important;
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.4) !important;
        }

        .pin-dot.error {
            border-color: #ef4444 !important;
            background-color: #ef4444 !important;
            animation: pinShake 0.4s ease-in-out;
        }

        @keyframes pinShake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        /* ── Circular Keypad Grid ── */
        .keypad-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            max-width: 270px;
            margin: 0 auto;
            justify-items: center;
        }

        .keypad-btn {
            width: 66px;
            height: 66px;
            border-radius: 50%;
            border: 1px solid #f1f1f4;
            background: #f8f8fa;
            font-size: 1.45rem;
            font-weight: 600;
            color: #09090b;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            user-select: none;
            -webkit-user-select: none;
            touch-action: manipulation;
            transition: all 0.12s cubic-bezier(0.4, 0, 0.2, 1);
            margin: 0 auto;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            outline: none;
        }

        .keypad-btn:hover {
            background: #f0f0f4;
            border-color: #e4e4e7;
            transform: translateY(-1px);
        }

        .keypad-btn:active {
            transform: scale(0.92);
            background: #e4e4e7;
        }

        .keypad-btn.action-btn {
            font-size: 0.88rem;
            font-weight: 600;
            color: #71717a;
            background: transparent;
            border-color: transparent;
            box-shadow: none;
        }

        .keypad-btn.action-btn:hover {
            background: #f4f4f5;
            color: #09090b;
            border-color: #e4e4e7;
        }

        .keypad-btn.action-btn:active {
            transform: scale(0.92);
        }

        /* ── Password Form Controls ── */
        .form-group-ios {
            margin-bottom: 16px;
            text-align: left;
        }

        .form-label-ios {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin-bottom: 6px;
        }

        .form-control-ios {
            width: 100%;
            height: 44px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0 14px;
            font-size: 14px;
            color: #09090b;
            outline: none;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .form-control-ios:focus {
            background: #ffffff;
            border-color: #09090b;
            box-shadow: 0 0 0 3px rgba(9, 9, 11, 0.08);
        }

        .btn-ios-primary {
            width: 100%;
            height: 44px;
            background: #09090b;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.15s ease;
            box-shadow: 0 4px 12px rgba(9, 9, 11, 0.15);
            margin-top: 22px;
        }

        .btn-ios-primary:hover {
            background: #27272a;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(9, 9, 11, 0.2);
        }

        .btn-ios-primary:active {
            transform: scale(0.98);
        }

        .btn-ios-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* ── Footer ── */
        .auth-footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
        }

        .auth-footer span {
            color: #64748b;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: -0.01em;
        }

        /* ── Mobile Restriction Overlay ── */
        .mobile-blocked-view {
            display: none;
            text-align: center;
            padding: 2rem 1rem;
        }

        body.is-mobile-device .auth-desktop-content {
            display: none !important;
        }

        body.is-mobile-device .mobile-blocked-view {
            display: block !important;
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 28px 20px 20px;
                border-radius: 24px;
            }
            .keypad-btn {
                width: 60px;
                height: 60px;
                font-size: 1.35rem;
            }
            .pin-dots-container {
                gap: 10px;
            }
        }
    </style>
</head>
<body class="<?= !empty($isMobileDevice) ? 'is-mobile-device' : '' ?>">

<div class="auth-card">
    <!-- Desktop Auth Content -->
    <div class="auth-desktop-content">
        <!-- Brand Header (Matching Mockup) -->
        <div class="auth-brand">
            <div class="auth-logo-icon">
                <img src="assets/CurtissPOS Text Logo.original.png" alt="CurtissPOS" class="auth-logo-img">
            </div>
            <p class="auth-subtitle">Client & Financial Management</p>
        </div>

        <!-- Error Message Alert -->
        <div class="alert-error" id="errorAlert" style="<?= empty($error) ? 'display: none;' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span id="errorText"><?= htmlspecialchars($error ?? '', ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <!-- Auth Mode Segmented Control Tabs -->
        <div class="auth-mode-tabs mb-4">
            <button type="button" class="auth-mode-tab active" id="tabPinBtn" onclick="switchAuthMode('pin')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-1.5 1.5L14 9l-1.5-1.5L11 9l-1.5-1.5L8 9"/><circle cx="7.5" cy="15.5" r="5.5"/></svg>
                <span>5-Digit PIN</span>
            </button>
            <button type="button" class="auth-mode-tab" id="tabPasswordBtn" onclick="switchAuthMode('password')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>Password</span>
            </button>
        </div>

        <!-- SECTION 1: PIN KEYPAD LOGIN (Default) -->
        <div id="pinAuthSection">
            <p class="prompt-text">Enter your 5-digit access PIN</p>

            <form id="pinLoginForm" action="login.php" method="POST" autocomplete="off" onsubmit="return false;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="login_type" value="pin">
                <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="password" id="hiddenPinInput" inputmode="numeric" maxlength="5" style="position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0;">

                <!-- 5 PIN Dots Indicator -->
                <div class="pin-dots-container" id="pinDots">
                    <div class="pin-dot" id="dot-0"></div>
                    <div class="pin-dot" id="dot-1"></div>
                    <div class="pin-dot" id="dot-2"></div>
                    <div class="pin-dot" id="dot-3"></div>
                    <div class="pin-dot" id="dot-4"></div>
                </div>

                <!-- Clean Circular Number Pad -->
                <div class="keypad-grid mb-3">
                    <button type="button" class="keypad-btn" onclick="appendPin('1')">1</button>
                    <button type="button" class="keypad-btn" onclick="appendPin('2')">2</button>
                    <button type="button" class="keypad-btn" onclick="appendPin('3')">3</button>

                    <button type="button" class="keypad-btn" onclick="appendPin('4')">4</button>
                    <button type="button" class="keypad-btn" onclick="appendPin('5')">5</button>
                    <button type="button" class="keypad-btn" onclick="appendPin('6')">6</button>

                    <button type="button" class="keypad-btn" onclick="appendPin('7')">7</button>
                    <button type="button" class="keypad-btn" onclick="appendPin('8')">8</button>
                    <button type="button" class="keypad-btn" onclick="appendPin('9')">9</button>

                    <button type="button" class="keypad-btn action-btn" onclick="clearPin()">Clear</button>
                    <button type="button" class="keypad-btn" onclick="appendPin('0')">0</button>
                    <button type="button" class="keypad-btn action-btn" onclick="deletePin()" title="Backspace">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 4H8l-7 8 7 8h13a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z"/>
                            <line x1="18" y1="9" x2="12" y2="15"/>
                            <line x1="12" y1="9" x2="18" y2="15"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>

        <!-- SECTION 2: USERNAME & PASSWORD LOGIN -->
        <div id="passwordAuthSection" style="display: none;">
            <form id="passwordLoginForm" action="login.php" method="POST" autocomplete="off" onsubmit="handlePasswordSubmit(event)">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="login_type" value="password">
                <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group-ios">
                    <label for="usernameInput" class="form-label-ios">Username</label>
                    <input 
                        type="text" 
                        id="usernameInput" 
                        name="username" 
                        class="form-control-ios" 
                        placeholder="Enter username" 
                        required
                    >
                </div>

                <div class="form-group-ios">
                    <label for="passwordInput" class="form-label-ios">Password</label>
                    <div style="position: relative;">
                        <input 
                            type="password" 
                            id="passwordInput" 
                            name="password" 
                            class="form-control-ios" 
                            placeholder="Enter password" 
                            required
                        >
                        <button type="button" onclick="togglePasswordVisibility()" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #94a3b8; padding: 4px;" title="Show/Hide Password">
                            <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-ios-primary" id="pwdSubmitBtn">
                    <span>Sign In with Password</span>
                </button>
            </form>
        </div>

        <!-- Footer Divider & Copyright (Matching Mockup) -->
        <div class="auth-footer">
            <span>Curtiss &copy; <?= date('Y') ?> &bull; Internal System</span>
        </div>
    </div>

    <!-- Mobile Restricted View -->
    <div class="mobile-blocked-view">
        <div style="font-size: 2.2rem; margin-bottom: 12px;">🖥️</div>
        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 6px; color: #09090b;">Desktop Terminal Required</h3>
        <p style="font-size: 13px; color: #64748b; line-height: 1.5; margin-bottom: 16px;">Curtiss POS operates on authenticated workstation terminals. Please access from your branch workstation.</p>
    </div>
</div>

<script>
    const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
    const RETURN_URL = <?= json_encode($returnUrl ?? '') ?>;

    let currentPin = '';
    let isSubmitting = false;
    let pinDebounceTimer = null;

    // Switch between PIN and Password Mode
    function switchAuthMode(mode) {
        const pinSec = document.getElementById('pinAuthSection');
        const pwdSec = document.getElementById('passwordAuthSection');
        const tabPin = document.getElementById('tabPinBtn');
        const tabPwd = document.getElementById('tabPasswordBtn');

        hideError();

        if (mode === 'password') {
            pinSec.style.display = 'none';
            pwdSec.style.display = 'block';
            tabPin.classList.remove('active');
            tabPwd.classList.add('active');
            const pwdInput = document.getElementById('passwordInput');
            if (pwdInput) pwdInput.focus();
        } else {
            pwdSec.style.display = 'none';
            pinSec.style.display = 'block';
            tabPwd.classList.remove('active');
            tabPin.classList.add('active');
            clearPin();
            focusHiddenInput();
        }
    }

    // Update PIN Dots Display
    function updatePinDots() {
        for (let i = 0; i < 5; i++) {
            const dot = document.getElementById('dot-' + i);
            if (dot) {
                if (i < currentPin.length) {
                    dot.classList.add('filled');
                    dot.classList.remove('error');
                } else {
                    dot.classList.remove('filled', 'error', 'success');
                }
            }
        }
        const hiddenIn = document.getElementById('hiddenPinInput');
        if (hiddenIn) hiddenIn.value = currentPin;
    }

    // Append Digit
    function appendPin(digit) {
        if (isSubmitting || currentPin.length >= 5) return;
        currentPin += digit;
        updatePinDots();
        hideError();

        // When 5 digits reached, auto submit immediately
        if (currentPin.length === 5) {
            submitPinAuth();
        }
    }

    // Backspace / Delete
    function deletePin() {
        if (isSubmitting || currentPin.length === 0) return;
        currentPin = currentPin.slice(0, -1);
        updatePinDots();
        hideError();
    }

    // Clear All
    function clearPin() {
        if (isSubmitting) return;
        currentPin = '';
        updatePinDots();
        hideError();
    }

    // Focus Hidden Input for Physical Keyboard
    function focusHiddenInput() {
        const pinSec = document.getElementById('pinAuthSection');
        if (pinSec && pinSec.style.display !== 'none') {
            const hiddenIn = document.getElementById('hiddenPinInput');
            if (hiddenIn) {
                hiddenIn.focus({ preventScroll: true });
            }
        }
    }

    // Submit PIN Authentication via AJAX
    function submitPinAuth() {
        if (isSubmitting || currentPin.length !== 5) return;
        isSubmitting = true;
        clearTimeout(pinDebounceTimer);
        hideError();

        const dots = document.querySelectorAll('.pin-dot');

        fetch('login.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams({
                login_type: 'pin',
                pin: currentPin,
                csrf_token: CSRF_TOKEN,
                return_url: RETURN_URL,
                ajax: '1'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                dots.forEach(d => d.classList.add('success'));
                window.location.href = data.redirect || 'dashboard';
            } else {
                showError(data.message || 'Invalid PIN. Please try again.');
                dots.forEach(d => d.classList.add('error'));
                setTimeout(() => {
                    currentPin = '';
                    updatePinDots();
                    isSubmitting = false;
                    focusHiddenInput();
                }, 400);
            }
        })
        .catch(err => {
            showError('Authentication failed. Please check network and try again.');
            dots.forEach(d => d.classList.add('error'));
            setTimeout(() => {
                currentPin = '';
                updatePinDots();
                isSubmitting = false;
                focusHiddenInput();
            }, 400);
        });
    }

    // Password Form Submit Handler
    function handlePasswordSubmit(e) {
        e.preventDefault();
        const form = document.getElementById('passwordLoginForm');
        const submitBtn = document.getElementById('pwdSubmitBtn');
        submitBtn.disabled = true;
        hideError();

        const formData = new FormData(form);
        formData.append('ajax', '1');

        fetch('login.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.href = data.redirect || 'dashboard';
            } else {
                showError(data.message || 'Invalid username or password.');
                submitBtn.disabled = false;
            }
        })
        .catch(err => {
            showError('Connection error. Please try again.');
            submitBtn.disabled = false;
        });
    }

    function togglePasswordVisibility() {
        const pwdInput = document.getElementById('passwordInput');
        const icon = document.getElementById('eyeIcon');
        if (pwdInput.type === 'password') {
            pwdInput.type = 'text';
            icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';
        } else {
            pwdInput.type = 'password';
            icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
        }
    }

    function showError(msg) {
        const errorAlert = document.getElementById('errorAlert');
        const errorText = document.getElementById('errorText');
        errorText.textContent = msg;
        errorAlert.style.display = 'flex';
    }

    function hideError() {
        const errorAlert = document.getElementById('errorAlert');
        if (errorAlert) errorAlert.style.display = 'none';
    }

    // Physical Keyboard Listener
    document.addEventListener('keydown', function(e) {
        const pinSec = document.getElementById('pinAuthSection');
        if (!pinSec || pinSec.style.display === 'none') return;
        if (e.target && (e.target.id === 'usernameInput' || e.target.id === 'passwordInput')) return;

        if (e.key >= '0' && e.key <= '9') {
            e.preventDefault();
            appendPin(e.key);
        } else if (e.key === 'Backspace') {
            e.preventDefault();
            deletePin();
        } else if (e.key === 'Escape' || e.key === 'Delete') {
            e.preventDefault();
            clearPin();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (currentPin.length === 5) {
                submitPinAuth();
            }
        }
    });

    // Mobile Device Check
    function enforceMobileRestriction() {
        const isMobileUA = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile/i.test(navigator.userAgent || '');
        const isSmallScreen = window.innerWidth <= 768;
        const isMobile = isMobileUA || isSmallScreen || <?= !empty($isMobileDevice) ? 'true' : 'false' ?>;
        if (isMobile) {
            document.body.classList.add('is-mobile-device');
        } else {
            <?php if (empty($isMobileDevice)): ?>
            document.body.classList.remove('is-mobile-device');
            <?php endif; ?>
        }
    }

    window.addEventListener('resize', enforceMobileRestriction);

    window.addEventListener('DOMContentLoaded', () => {
        enforceMobileRestriction();
        if (!document.body.classList.contains('is-mobile-device')) {
            focusHiddenInput();
        }
        document.addEventListener('click', (e) => {
            if (document.body.classList.contains('is-mobile-device')) return;
            const pinSec = document.getElementById('pinAuthSection');
            if (pinSec && pinSec.style.display !== 'none' && !e.target.closest('button') && !e.target.closest('input')) {
                focusHiddenInput();
            }
        });
    });
</script>

</body>
</html>
