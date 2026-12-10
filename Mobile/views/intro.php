<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>CurtissPOS - Mobile</title>
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon-32x32.png">
    <link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
    <script src="assets/js/lottie.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }
        html, body {
            width: 100%;
            height: 100%;
            height: 100dvh;
            background: #ffffff !important;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .intro-stage {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            transition: opacity 0.35s ease, transform 0.35s ease;
        }
        .intro-container {
            width: 100%;
            max-width: clamp(240px, 88vw, 380px);
            aspect-ratio: 4 / 3;
            max-height: 65vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .intro-container svg {
            width: 100% !important;
            height: 100% !important;
            display: block;
        }
        .intro-fade-out {
            opacity: 0 !important;
            transform: scale(0.96);
        }
    </style>
</head>
<body>

<div class="intro-stage" id="introStage">
    <div id="lottieContainer" class="intro-container" aria-label="CurtissPOS Intro Animation"></div>
</div>

<script>
(function() {
    let isTransitioning = false;
    let timer = null;

    function proceed() {
        if (isTransitioning) return;
        isTransitioning = true;
        if (timer) clearTimeout(timer);

        const stage = document.getElementById('introStage');
        if (stage) stage.classList.add('intro-fade-out');

        try {
            sessionStorage.setItem('curtiss_pwa_launched', String(Date.now()));
        } catch (e) {}

        // Purge stale PWA caches during intro animation before transitioning
        try {
            if ('caches' in window) {
                caches.keys().then((keys) => keys.forEach((k) => caches.delete(k))).catch(() => {});
            }
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistrations().then((regs) => {
                    regs.forEach((reg) => {
                        reg.update().catch(() => {});
                        if (reg.waiting) reg.waiting.postMessage({ type: 'SKIP_WAITING' });
                    });
                }).catch(() => {});
            }
        } catch (e) {}

        setTimeout(function() {
            window.location.replace('index.php?page=login&_r=' + Date.now());
        }, 320);
    }

    function init() {
        const container = document.getElementById('lottieContainer');
        if (!container || typeof lottie === 'undefined') {
            timer = setTimeout(proceed, 2500);
            return;
        }

        try {
            const anim = lottie.loadAnimation({
                container: container,
                renderer: 'svg',
                loop: false,
                autoplay: true,
                path: 'assets/CurtissPOS_animation.json',
                rendererSettings: {
                    preserveAspectRatio: 'xMidYMid meet',
                    progressiveLoad: true
                }
            });

            anim.addEventListener('complete', function() {
                timer = setTimeout(proceed, 1800);
            });
        } catch (e) {
            console.warn('[Intro] Lottie fallback', e);
            timer = setTimeout(proceed, 2500);
        }

        // Safety fallback timer (max 4.5s)
        setTimeout(function() {
            if (!isTransitioning) proceed();
        }, 4500);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
</body>
</html>

