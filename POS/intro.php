<?php
/**
 * Curtiss POS - System Intro Screen
 * Plays CurtissPOS Lottie animation on an empty full white screen,
 * waits 3 seconds after playing, then automatically opens the login page.
 */

require_once __DIR__ . '/config/config.php';

if (Auth::isLoggedIn()) {
    header('Location: dashboard');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>CurtissPOS</title>
    <!-- Favicon & Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/icons/favicon-16x16.png">
    <link rel="shortcut icon" href="assets/icons/favicon-32x32.png">
    <meta name="theme-color" content="#ffffff">
    <script src="assets/js/lottie.min.js"></script>
    <script>
        if (typeof lottie === 'undefined') {
            document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/bodymovin/5.12.2/lottie.min.js"><\/script>');
        }
    </script>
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
            margin: 0;
            padding: 0;
            background-color: #ffffff !important;
            background: #ffffff !important;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            user-select: none;
            -webkit-user-select: none;
            cursor: default;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        /* Responsive Full-Screen Stage */
        .intro-stage {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            transition: opacity 0.4s ease, transform 0.4s ease;
        }

        /* 
         * Original animation dimensions: 1475x288 (~5.12:1 aspect ratio).
         * Responsive scaling for all devices (320px mobile to 4K desktop).
         */
        .intro-container {
            width: 100%;
            max-width: clamp(280px, 88vw, 920px);
            aspect-ratio: 1475 / 288;
            max-height: 40vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .intro-container svg {
            width: 100% !important;
            height: 100% !important;
            display: block;
        }

        /* Smooth fade-out before opening login page */
        .intro-fade-out {
            opacity: 0 !important;
            transform: scale(0.98);
        }

        @media (max-width: 480px) {
            .intro-container {
                max-width: 95vw;
                max-height: 28vh;
            }
        }

        @media (max-height: 500px) {
            .intro-container {
                max-height: 35vh;
            }
        }
    </style>
</head>
<body>

<div class="intro-stage" id="introStage">
    <div id="lottieContainer" class="intro-container" aria-label="CurtissPOS Intro Animation"></div>
</div>

<script>
(function() {
    let isMoving = false;
    let timer = null;

    function goToLogin() {
        if (isMoving) return;
        isMoving = true;

        if (timer) {
            clearTimeout(timer);
            timer = null;
        }

        const stage = document.getElementById('introStage');
        if (stage) {
            stage.classList.add('intro-fade-out');
        }

        setTimeout(function() {
            window.location.replace('login');
        }, 350);
    }

    // Load and play animation
    function initIntro() {
        const container = document.getElementById('lottieContainer');
        if (!container || typeof lottie === 'undefined') {
            timer = setTimeout(goToLogin, 3000);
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

            // After playing the animation, wait 3 seconds and move to login page
            anim.addEventListener('complete', function() {
                timer = setTimeout(goToLogin, 3000);
            });
        } catch(e) {
            console.warn('Lottie failed, fallback timer', e);
            timer = setTimeout(goToLogin, 3000);
        }

        // Safety fallback in case complete event does not fire (3s animation + 3s wait = 6s total)
        setTimeout(function() {
            if (!isMoving) goToLogin();
        }, 6500);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initIntro);
    } else {
        initIntro();
    }
})();
</script>

</body>
</html>
