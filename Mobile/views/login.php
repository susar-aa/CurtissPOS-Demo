<?php
/**
 * Curtiss POS Mobile - Dedicated Mobile Login View
 * iOS Liquid Glass PIN-Only Terminal Login
 */

if (Auth::isLoggedIn()) {
    $r = 'index.php?page=pos';
    $role = strtolower(Auth::user()['role_code'] ?? 'cashier');
    if (in_array($role, ['admin', 'super_admin', 'manager'])) {
        $r = 'index.php?page=dashboard';
    }
    header('Location: ' . $r);
    exit;
}

$csrfToken = Auth::generateCsrfToken();
?>
<?php
$loginAssetVer = function (string $relPath): int {
    $full = __DIR__ . '/../' . $relPath;
    return file_exists($full) ? (int)@filemtime($full) : time();
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Login — Curtiss POS Mobile</title>
    <meta name="theme-color" content="#eef3fb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Curtiss POS">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon-32x32.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/mobile.css?v=<?= $loginAssetVer('assets/css/mobile.css') ?>">
    <script src="assets/js/mobile_app.js?v=<?= $loginAssetVer('assets/js/mobile_app.js') ?>"></script>
    <script src="assets/js/pwa_install.js?v=<?= $loginAssetVer('assets/js/pwa_install.js') ?>" defer></script>
    <style>
        :root {
            --lg-ink: #0f172a;
            --lg-ink-soft: #475569;
            --lg-accent: #0284c7;
            --lg-coral: #ef4444;
            --lg-glass-bg: rgba(255, 255, 255, 0.56);
            --lg-glass-border: rgba(255, 255, 255, 0.82);
            --lg-key-bg: rgba(255, 255, 255, 0.62);
            --lg-key-bg-active: rgba(255, 255, 255, 0.94);
            --lg-key-border: rgba(255, 255, 255, 0.88);
        }

        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        html,
        body.login-body {
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 100dvh;
            height: 100dvh;
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Inter", "Segoe UI", Roboto, sans-serif;
            color: var(--lg-ink);
            background:
                radial-gradient(125% 95% at 15% 12%, #dbeafe 0%, rgba(219, 234, 254, 0) 58%),
                radial-gradient(100% 85% at 88% 18%, #e0e7ff 0%, rgba(224, 231, 255, 0) 56%),
                radial-gradient(110% 90% at 80% 88%, #ffe4e6 0%, rgba(255, 228, 230, 0) 54%),
                radial-gradient(115% 95% at 16% 85%, #cffafe 0%, rgba(207, 250, 254, 0) 56%),
                linear-gradient(135deg, #f4f8ff 0%, #e7f0fd 35%, #eef2ff 68%, #f8fafc 100%);
            background-size: 180% 180%;
            animation: meshWaveShift 18s ease-in-out infinite alternate;
        }

        @keyframes meshWaveShift {
            0%   { background-position: 0% 20%; }
            50%  { background-position: 85% 65%; }
            100% { background-position: 15% 90%; }
        }

        /* Ambient moving liquid-glass waves & orbs behind frosted card */
        .liquid-backdrop {
            position: fixed;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }

        .liquid-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(44px);
            opacity: 0.78;
            will-change: transform;
        }

        .liquid-orb--one {
            width: clamp(240px, 56vw, 420px);
            height: clamp(240px, 56vw, 420px);
            top: -10%;
            left: -12%;
            background: radial-gradient(circle at 35% 35%, rgba(56, 189, 248, 0.48), rgba(59, 130, 246, 0.14));
            animation: orbDriftOne 14s ease-in-out infinite alternate;
        }

        .liquid-orb--two {
            width: clamp(220px, 50vw, 380px);
            height: clamp(220px, 50vw, 380px);
            bottom: -12%;
            right: -10%;
            background: radial-gradient(circle at 40% 40%, rgba(244, 63, 94, 0.28), rgba(168, 85, 247, 0.16));
            animation: orbDriftTwo 17s ease-in-out infinite alternate;
        }

        .liquid-orb--three {
            width: clamp(180px, 38vw, 280px);
            height: clamp(180px, 38vw, 280px);
            top: 38%;
            right: 12%;
            background: radial-gradient(circle at 50% 50%, rgba(14, 165, 233, 0.25), rgba(255, 255, 255, 0));
            animation: orbDriftThree 12s ease-in-out infinite alternate;
        }

        @keyframes orbDriftOne {
            0%   { transform: translate3d(0, 0, 0) scale(1); }
            100% { transform: translate3d(42px, 34px, 0) scale(1.1); }
        }

        @keyframes orbDriftTwo {
            0%   { transform: translate3d(0, 0, 0) scale(1); }
            100% { transform: translate3d(-38px, -28px, 0) scale(1.08); }
        }

        @keyframes orbDriftThree {
            0%   { transform: translate3d(0, 0, 0) scale(0.96); }
            100% { transform: translate3d(-28px, 24px, 0) scale(1.12); }
        }

        /* Seamless looping SVG liquid waves */
        .liquid-wave-layer {
            position: absolute;
            left: 0;
            bottom: -6%;
            width: 200%;
            height: clamp(210px, 44vh, 420px);
            will-change: transform;
        }

        .liquid-wave-layer--back {
            bottom: 4%;
            opacity: 0.55;
            animation: waveFlowLeft 22s linear infinite;
        }

        .liquid-wave-layer--mid {
            bottom: -2%;
            opacity: 0.65;
            animation: waveFlowRight 16s linear infinite;
        }

        .liquid-wave-layer--front {
            bottom: -7%;
            opacity: 0.78;
            animation: waveFlowLeft 11.5s linear infinite;
        }

        @keyframes waveFlowLeft {
            0%   { transform: translate3d(0, 0, 0); }
            50%  { transform: translate3d(-25%, -10px, 0); }
            100% { transform: translate3d(-50%, 0, 0); }
        }

        @keyframes waveFlowRight {
            0%   { transform: translate3d(-50%, 0, 0); }
            50%  { transform: translate3d(-25%, 10px, 0); }
            100% { transform: translate3d(0, 0, 0); }
        }

        .login-stage {
            position: relative;
            z-index: 2;
            width: 100%;
            min-height: 100dvh;
            height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding:
                max(14px, env(safe-area-inset-top))
                max(16px, env(safe-area-inset-right))
                max(22px, env(safe-area-inset-bottom))
                max(16px, env(safe-area-inset-left));
            overflow-y: auto;
        }

        .login-center-stack {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        /* Logo-only header above the liquid glass login card */
        .login-logo-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: clamp(14px, 2.8vh, 24px);
            flex-shrink: 0;
        }

        .login-brand-logo {
            display: block;
            width: clamp(168px, 48vw, 228px);
            height: auto;
            max-height: clamp(38px, 6.5vh, 54px);
            object-fit: contain;
            user-select: none;
            -webkit-user-drag: none;
            filter: drop-shadow(0 6px 14px rgba(15, 23, 42, 0.08));
        }

        /* Transparent wrapper — keeps only floating circular buttons without a white outer box */
        .login-glass-card {
            position: relative;
            width: 100%;
            max-width: clamp(280px, 86vw, 340px);
            padding: 0;
            background: transparent;
            border: none;
            box-shadow: none;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .login-glass-inner {
            position: relative;
            z-index: 1;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Error Toast Banner inside Glass Card */
        .login-error-banner {
            width: 100%;
            display: none;
            align-items: center;
            gap: 8px;
            margin-bottom: clamp(10px, 2vh, 16px);
            padding: 9px 13px;
            border-radius: 16px;
            background: rgba(254, 226, 226, 0.82);
            border: 1px solid rgba(252, 165, 165, 0.9);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: #b91c1c;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.35;
        }

        .login-error-banner.visible {
            display: flex;
        }

        /* PIN Prompt & 5 Liquid Glass Dots */
        .pin-prompt-label {
            font-size: clamp(11px, 2.8vw, 12.5px);
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--lg-ink-soft);
            margin-bottom: clamp(10px, 2vh, 14px);
            text-align: center;
        }

        .pin-dots-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: clamp(12px, 3.6vw, 16px);
            margin-bottom: clamp(16px, 3vh, 24px);
        }

        .pin-dot {
            width: clamp(13px, 3.6vw, 16px);
            height: clamp(13px, 3.6vw, 16px);
            border-radius: 50%;
            border: 1.5px solid rgba(15, 23, 42, 0.22);
            background: rgba(255, 255, 255, 0.45);
            box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.08);
            transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .pin-dot.filled {
            background: var(--lg-ink);
            border-color: var(--lg-ink);
            transform: scale(1.16);
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.28);
        }

        .pin-dot.error {
            background: #ef4444;
            border-color: #ef4444;
            animation: pinShake 0.36s ease;
        }

        .pin-dot.success {
            background: #10b981;
            border-color: #10b981;
            transform: scale(1.22);
            box-shadow: 0 3px 12px rgba(16, 185, 129, 0.35);
        }

        @keyframes pinShake {
            0%, 100% { transform: translateX(0); }
            22% { transform: translateX(-6px); }
            45% { transform: translateX(6px); }
            70% { transform: translateX(-4px); }
            85% { transform: translateX(4px); }
        }

        /* Perfect Round iOS Liquid Glass Number Pad */
        .keypad-grid {
            width: 100%;
            max-width: clamp(216px, 68vw, 270px);
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: clamp(11px, 3.2vw, 16px);
            justify-items: center;
            align-items: center;
        }

        .key-btn {
            width: 100%;
            aspect-ratio: 1 / 1;
            border-radius: 50%;
            border: 1px solid var(--lg-key-border);
            background: var(--lg-key-bg);
            backdrop-filter: blur(18px) saturate(170%);
            -webkit-backdrop-filter: blur(18px) saturate(170%);
            box-shadow:
                0 6px 16px -6px rgba(15, 23, 42, 0.14),
                0 2px 5px -2px rgba(15, 23, 42, 0.06),
                inset 0 1px 0 rgba(255, 255, 255, 0.92),
                inset 0 -1px 0 rgba(255, 255, 255, 0.36);
            color: var(--lg-ink);
            font-size: clamp(21px, 5.6vw, 26px);
            font-weight: 600;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            cursor: pointer;
            user-select: none;
            transition: transform 0.14s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.14s ease, box-shadow 0.14s ease;
        }

        @media (hover: hover) {
            .key-btn:hover {
                background: rgba(255, 255, 255, 0.78);
                box-shadow:
                    0 8px 20px -6px rgba(15, 23, 42, 0.16),
                    inset 0 1px 0 rgba(255, 255, 255, 0.98);
            }
        }

        .key-btn:active {
            transform: scale(0.91);
            background: var(--lg-key-bg-active);
            box-shadow:
                0 2px 8px -3px rgba(15, 23, 42, 0.12),
                inset 0 1px 2px rgba(15, 23, 42, 0.08);
        }

        .key-btn--action {
            background: rgba(255, 255, 255, 0.42);
            color: var(--lg-ink-soft);
            font-size: clamp(16px, 4.3vw, 19px);
            font-weight: 700;
        }

        .key-btn--clear {
            color: #dc2626;
            font-size: clamp(15px, 4vw, 18px);
            letter-spacing: 0.02em;
        }

        .key-btn:focus-visible {
            outline: 2px solid var(--lg-accent);
            outline-offset: 2px;
        }

        /* Developer Footer Credit (frameless cool signature, single line, black text) */
        .login-credit {
            position: relative;
            z-index: 2;
            flex-shrink: 0;
            margin-top: clamp(20px, 3.6vh, 32px);
            display: inline-flex;
            flex-direction: row;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: center;
            gap: 8px;
            white-space: nowrap;
            text-align: center;
            color: #000000;
            font-size: clamp(11px, 2.9vw, 12.5px);
            font-weight: 500;
            letter-spacing: 0.015em;
            line-height: 1.2;
        }

        .login-credit::before,
        .login-credit::after {
            content: "";
            width: clamp(14px, 4vw, 26px);
            height: 1px;
            flex-shrink: 0;
        }

        .login-credit::before {
            background: linear-gradient(90deg, rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.32));
        }

        .login-credit::after {
            background: linear-gradient(90deg, rgba(0, 0, 0, 0.32), rgba(0, 0, 0, 0));
        }

        .login-credit__label {
            color: #000000;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .login-credit__label strong {
            font-weight: 800;
            color: #000000;
            letter-spacing: -0.01em;
        }

        .login-credit__mark {
            display: inline-block;
            width: 3.5px;
            height: 10px;
            border-radius: 999px;
            background: var(--lg-coral);
            box-shadow: 0 0 8px rgba(239, 68, 68, 0.35);
            flex-shrink: 0;
        }

        .login-credit__link {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-weight: 700;
            color: #000000;
            text-decoration: none;
        }

        .login-credit__link::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: -2px;
            height: 1px;
            background: rgba(0, 0, 0, 0.38);
            transition: background-color 0.16s ease, transform 0.16s ease;
        }

        .login-credit__link:hover::after {
            background: #000000;
            transform: scaleX(1.04);
        }

        .login-credit__arrow {
            font-size: 9.5px;
            color: #000000;
            opacity: 0.78;
        }

        /* Cool iOS Liquid Glass Pill Verification Modal (No Basic Square Box) */
        .verify-overlay {
            position: fixed;
            inset: 0;
            z-index: 2000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.16);
            backdrop-filter: blur(10px) saturate(140%);
            -webkit-backdrop-filter: blur(10px) saturate(140%);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.22s ease, visibility 0.22s ease;
        }

        .verify-overlay.active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .verify-pill {
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 14px;
            min-width: min(260px, 86vw);
            max-width: 92vw;
            padding: 13px 22px 13px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.82);
            border: 1px solid rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(30px) saturate(210%);
            -webkit-backdrop-filter: blur(30px) saturate(210%);
            box-shadow:
                0 22px 48px -12px rgba(15, 23, 42, 0.24),
                0 8px 20px -8px rgba(2, 132, 199, 0.18),
                inset 0 1.5px 0 rgba(255, 255, 255, 1),
                inset 0 -1px 0 rgba(255, 255, 255, 0.5);
            transform: scale(0.86) translateY(8px);
            transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), border-color 0.25s ease;
        }

        .verify-overlay.active .verify-pill {
            transform: scale(1) translateY(0);
        }

        .verify-pill::after {
            content: "";
            position: absolute;
            top: 0;
            left: -120%;
            width: 80%;
            height: 100%;
            background: linear-gradient(
                105deg,
                rgba(255, 255, 255, 0) 0%,
                rgba(255, 255, 255, 0.65) 50%,
                rgba(255, 255, 255, 0) 100%
            );
            animation: verifySheen 1.8s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes verifySheen {
            0%   { left: -120%; }
            100% { left: 160%; }
        }

        .verify-orb {
            position: relative;
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(145deg, rgba(224, 242, 254, 0.9), rgba(238, 242, 255, 0.85));
            box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.95);
        }

        .verify-orb__ring {
            position: absolute;
            inset: -2px;
            border-radius: 50%;
            padding: 2.5px;
            background: conic-gradient(from 0deg, #0284c7, #38bdf8, rgba(56, 189, 248, 0.08) 68%, #0284c7);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            animation: verifySpin 0.85s linear infinite;
        }

        .verify-orb__icon {
            position: relative;
            z-index: 1;
            font-size: 16px;
            color: var(--lg-accent);
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.2s ease;
        }

        .verify-pill.is-success .verify-orb {
            background: linear-gradient(145deg, rgba(209, 250, 229, 0.95), rgba(167, 243, 208, 0.88));
        }

        .verify-pill.is-success .verify-orb__ring {
            animation: none;
            background: #10b981;
        }

        .verify-pill.is-success .verify-orb__icon {
            color: #059669;
            transform: scale(1.18);
        }

        @keyframes verifySpin {
            to { transform: rotate(360deg); }
        }

        .verify-copy {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }

        .verify-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--lg-ink);
            line-height: 1.2;
            letter-spacing: -0.01em;
        }

        .verify-sub {
            font-size: 11.5px;
            font-weight: 500;
            color: var(--lg-ink-soft);
            line-height: 1.2;
        }

        /* Compact / Short & Landscape Viewport Adaptations */
        @media (max-width: 340px) {
            .login-credit::before,
            .login-credit::after {
                display: none;
            }
        }

        @media (max-height: 660px) {
            .login-logo-wrap {
                margin-bottom: 10px;
            }
            .login-brand-logo {
                width: clamp(144px, 38vw, 186px);
                max-height: 36px;
            }
            .pin-prompt-label {
                margin-bottom: 8px;
            }
            .pin-dots-row {
                margin-bottom: 12px;
            }
            .keypad-grid {
                max-width: 204px;
                gap: 9px;
            }
            .login-credit {
                margin-top: 14px;
            }
        }

        @media (max-height: 540px) {
            .login-stage {
                justify-content: flex-start;
                padding-top: max(10px, env(safe-area-inset-top));
            }
            .login-center-stack {
                margin-top: 0;
                margin-bottom: 8px;
            }
            .login-logo-wrap {
                margin-bottom: 8px;
            }
            .login-brand-logo {
                width: 136px;
                max-height: 30px;
            }
            .login-glass-card {
                max-width: 280px;
            }
            .pin-dots-row {
                margin-bottom: 10px;
            }
            .keypad-grid {
                max-width: 186px;
                gap: 8px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            body.login-body,
            .liquid-orb,
            .liquid-wave-layer,
            .verify-orb__ring,
            .verify-pill::after,
            .pin-dot,
            .key-btn {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body class="login-body">
    <div class="liquid-backdrop" aria-hidden="true">
        <div class="liquid-orb liquid-orb--one"></div>
        <div class="liquid-orb liquid-orb--two"></div>
        <div class="liquid-orb liquid-orb--three"></div>

        <!-- Animated Seamless Liquid Waves -->
        <svg class="liquid-wave-layer liquid-wave-layer--back" viewBox="0 0 2880 320" preserveAspectRatio="none">
            <defs>
                <linearGradient id="lgWaveBack" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#93c5fd" stop-opacity="0.34"/>
                    <stop offset="50%" stop-color="#c4b5fd" stop-opacity="0.28"/>
                    <stop offset="100%" stop-color="#93c5fd" stop-opacity="0.34"/>
                </linearGradient>
            </defs>
            <path fill="url(#lgWaveBack)" d="M0,170 C360,250 1080,90 1440,170 C1800,250 2520,90 2880,170 L2880,320 L0,320 Z"/>
        </svg>

        <svg class="liquid-wave-layer liquid-wave-layer--mid" viewBox="0 0 2880 320" preserveAspectRatio="none">
            <defs>
                <linearGradient id="lgWaveMid" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#7dd3fc" stop-opacity="0.32"/>
                    <stop offset="50%" stop-color="#fda4af" stop-opacity="0.22"/>
                    <stop offset="100%" stop-color="#7dd3fc" stop-opacity="0.32"/>
                </linearGradient>
            </defs>
            <path fill="url(#lgWaveMid)" d="M0,190 C400,115 1040,265 1440,190 C1840,115 2480,265 2880,190 L2880,320 L0,320 Z"/>
        </svg>

        <svg class="liquid-wave-layer liquid-wave-layer--front" viewBox="0 0 2880 320" preserveAspectRatio="none">
            <defs>
                <linearGradient id="lgWaveFront" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#ffffff" stop-opacity="0.58"/>
                    <stop offset="50%" stop-color="#bae6fd" stop-opacity="0.42"/>
                    <stop offset="100%" stop-color="#ffffff" stop-opacity="0.58"/>
                </linearGradient>
            </defs>
            <path fill="url(#lgWaveFront)" d="M0,215 C320,275 1120,155 1440,215 C1760,275 2560,155 2880,215 L2880,320 L0,320 Z"/>
        </svg>
    </div>

    <main class="login-stage">
        <div class="login-center-stack">
            <!-- Logo Only Above Login -->
            <div class="login-logo-wrap">
                <img
                    src="assets/images/curtisspos-logo.png?v=<?= $loginAssetVer('assets/images/curtisspos-logo.png') ?>"
                    alt="curtissPOS"
                    class="login-brand-logo"
                >
            </div>

            <!-- iOS Liquid Glass PIN Card -->
            <section class="login-glass-card" aria-label="PIN Sign In">
                <div class="login-glass-inner">
                    <!-- Error Notification -->
                    <div class="login-error-banner" id="loginErrorBanner" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span id="loginErrorText">Invalid credentials</span>
                    </div>

                    <div class="pin-prompt-label">Enter 5-Digit PIN</div>

                    <div class="pin-dots-row" id="pinDotsRow" aria-live="polite">
                        <span class="pin-dot" id="dot0"></span>
                        <span class="pin-dot" id="dot1"></span>
                        <span class="pin-dot" id="dot2"></span>
                        <span class="pin-dot" id="dot3"></span>
                        <span class="pin-dot" id="dot4"></span>
                    </div>

                    <div class="keypad-grid" role="group" aria-label="Numeric PIN Keypad">
                        <button type="button" class="key-btn" onclick="pressPin('1')">1</button>
                        <button type="button" class="key-btn" onclick="pressPin('2')">2</button>
                        <button type="button" class="key-btn" onclick="pressPin('3')">3</button>
                        <button type="button" class="key-btn" onclick="pressPin('4')">4</button>
                        <button type="button" class="key-btn" onclick="pressPin('5')">5</button>
                        <button type="button" class="key-btn" onclick="pressPin('6')">6</button>
                        <button type="button" class="key-btn" onclick="pressPin('7')">7</button>
                        <button type="button" class="key-btn" onclick="pressPin('8')">8</button>
                        <button type="button" class="key-btn" onclick="pressPin('9')">9</button>
                        <button type="button" class="key-btn key-btn--action key-btn--clear" onclick="clearPin()" aria-label="Clear PIN">C</button>
                        <button type="button" class="key-btn" onclick="pressPin('0')">0</button>
                        <button type="button" class="key-btn key-btn--action" onclick="backspacePin()" aria-label="Backspace">
                            <i class="fa-solid fa-delete-left"></i>
                        </button>
                    </div>
                </div>
            </section>

            <!-- Developer Credit Signature -->
            <footer class="login-credit">
                <span class="login-credit__label">Developed by <strong>Curtiss</strong>.</span>
                <span class="login-credit__mark" aria-hidden="true"></span>
                <a href="https://www.trycurtiss.com" target="_blank" rel="noopener noreferrer" class="login-credit__link">
                    <span>www.trycurtiss.com</span>
                    <i class="fa-solid fa-arrow-up-right-from-square login-credit__arrow" aria-hidden="true"></i>
                </a>
            </footer>
        </div>
    </main>

    <!-- Cool Liquid Glass PIN Verification Pill Modal -->
    <div id="pinVerifyOverlay" class="verify-overlay" role="status" aria-live="assertive" aria-hidden="true">
        <div id="pinVerifyPill" class="verify-pill">
            <div class="verify-orb">
                <span class="verify-orb__ring"></span>
                <i id="pinVerifyIcon" class="fa-solid fa-shield-halved verify-orb__icon"></i>
            </div>
            <div class="verify-copy">
                <div id="pinVerifyTitle" class="verify-title">Verifying PIN...</div>
                <div id="pinVerifySub" class="verify-sub">Securing terminal session</div>
            </div>
        </div>
    </div>

    <!-- Toast Container for Login page -->
    <div id="mobileToastContainer" class="mobile-toast-container"></div>

    <script>
        const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
        const PIN_LENGTH = 5;
        let currentPin = '';
        let isSubmitting = false;

        document.addEventListener('DOMContentLoaded', () => {
            if (window.CurtissMobile && typeof CurtissMobile.stripRefreshParam === 'function') {
                CurtissMobile.stripRefreshParam();
            }
        });

        function showVerifyModal(title = 'Verifying PIN...', sub = 'Securing terminal session') {
            const overlay = document.getElementById('pinVerifyOverlay');
            const pill = document.getElementById('pinVerifyPill');
            const icon = document.getElementById('pinVerifyIcon');
            const titleEl = document.getElementById('pinVerifyTitle');
            const subEl = document.getElementById('pinVerifySub');
            if (!overlay || !pill) return;

            pill.classList.remove('is-success');
            if (icon) icon.className = 'fa-solid fa-shield-halved verify-orb__icon';
            if (titleEl) titleEl.textContent = title;
            if (subEl) subEl.textContent = sub;
            overlay.setAttribute('aria-hidden', 'false');
            overlay.classList.add('active');
        }

        function markVerifySuccess() {
            const pill = document.getElementById('pinVerifyPill');
            const icon = document.getElementById('pinVerifyIcon');
            const titleEl = document.getElementById('pinVerifyTitle');
            const subEl = document.getElementById('pinVerifySub');
            if (pill) pill.classList.add('is-success');
            if (icon) icon.className = 'fa-solid fa-check verify-orb__icon';
            if (titleEl) titleEl.textContent = 'PIN Verified';
            if (subEl) subEl.textContent = 'Opening terminal...';
        }

        function hideVerifyModal() {
            const overlay = document.getElementById('pinVerifyOverlay');
            if (!overlay) return;
            overlay.classList.remove('active');
            overlay.setAttribute('aria-hidden', 'true');
        }

        function showLoginError(msg) {
            const banner = document.getElementById('loginErrorBanner');
            const text = document.getElementById('loginErrorText');
            if (!banner || !text) return;
            text.textContent = msg;
            banner.classList.add('visible');
        }

        function clearLoginError() {
            const banner = document.getElementById('loginErrorBanner');
            if (banner) banner.classList.remove('visible');
        }

        function pressPin(digit) {
            if (isSubmitting || currentPin.length >= PIN_LENGTH) return;
            clearLoginError();
            currentPin += digit;
            updatePinDots();
            if (currentPin.length === PIN_LENGTH) {
                setTimeout(submitPinLogin, 110);
            }
        }

        function backspacePin() {
            if (isSubmitting || currentPin.length === 0) return;
            clearLoginError();
            currentPin = currentPin.slice(0, -1);
            updatePinDots();
        }

        function clearPin() {
            if (isSubmitting) return;
            clearLoginError();
            currentPin = '';
            updatePinDots();
        }

        function updatePinDots() {
            for (let i = 0; i < PIN_LENGTH; i++) {
                const dot = document.getElementById('dot' + i);
                if (!dot) continue;
                dot.classList.remove('error', 'success');
                if (i < currentPin.length) {
                    dot.classList.add('filled');
                } else {
                    dot.classList.remove('filled');
                }
            }
        }

        async function submitPinLogin() {
            if (isSubmitting || currentPin.length !== PIN_LENGTH) return;
            isSubmitting = true;
            showVerifyModal('Verifying PIN...', 'Securing terminal session');
            try {
                const res = await CurtissMobile.request('login', {
                    login_type: 'pin',
                    pin: currentPin,
                    csrf_token: CSRF_TOKEN
                });
                if (res && res.success) {
                    for (let i = 0; i < PIN_LENGTH; i++) {
                        const dot = document.getElementById('dot' + i);
                        if (dot) {
                            dot.classList.remove('filled');
                            dot.classList.add('success');
                        }
                    }
                    markVerifySuccess();
                    setTimeout(() => {
                        CurtissMobile.hardRefresh(res.redirect || 'index.php?page=pos');
                    }, 340);
                } else {
                    hideVerifyModal();
                    showLoginError((res && res.error) || 'Invalid 5-digit PIN.');
                    for (let i = 0; i < PIN_LENGTH; i++) {
                        const dot = document.getElementById('dot' + i);
                        if (dot) dot.classList.add('error');
                    }
                    setTimeout(() => {
                        currentPin = '';
                        updatePinDots();
                        isSubmitting = false;
                    }, 480);
                }
            } catch (e) {
                hideVerifyModal();
                showLoginError('Network error. Please try again.');
                currentPin = '';
                updatePinDots();
                isSubmitting = false;
            }
        }

        // Physical keyboard support for tablets/desktops
        document.addEventListener('keydown', (e) => {
            if (e.key >= '0' && e.key <= '9') {
                e.preventDefault();
                pressPin(e.key);
            } else if (e.key === 'Backspace') {
                e.preventDefault();
                backspacePin();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                clearPin();
            }
        });
    </script>
</body>
</html>
