/**
 * Curtiss POS Mobile - PWA Installation Experience Handler
 * Handles Android beforeinstallprompt and iOS Safari step-by-step installation instructions.
 */

(function () {
    'use strict';

    let deferredPrompt = null;
    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const isDismissed = localStorage.getItem('curtiss_mobile_install_dismissed') === '1';

    // Cold App-Launch Hard Refresh + Service Worker Registration
    let _swRefreshing = false;
    (async function handleLaunchHardRefresh() {
        let alreadyLaunched = false;
        try {
            alreadyLaunched = !!sessionStorage.getItem('curtiss_pwa_launched');
        } catch (e) {}

        const hasBustParam = window.location.search.includes('_r=');

        if (!alreadyLaunched && !hasBustParam) {
            try {
                sessionStorage.setItem('curtiss_pwa_launched', String(Date.now()));
            } catch (e) {}

            if (typeof CurtissMobile !== 'undefined' && typeof CurtissMobile.hardRefresh === 'function') {
                await CurtissMobile.hardRefresh(window.location.href);
                return;
            }
        } else if (!alreadyLaunched) {
            try {
                sessionStorage.setItem('curtiss_pwa_launched', String(Date.now()));
            } catch (e) {}
        }
    })();

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('controllerchange', () => {
            if (_swRefreshing) return;
            _swRefreshing = true;
            if (typeof CurtissMobile !== 'undefined' && typeof CurtissMobile.buildBustedUrl === 'function') {
                window.location.replace(CurtissMobile.buildBustedUrl(window.location.href));
            } else {
                window.location.reload();
            }
        });

        window.addEventListener('load', () => {
            navigator.serviceWorker.register('sw.js', { scope: './', updateViaCache: 'none' })
                .then((registration) => {
                    registration.update().catch(() => {});
                    if (registration.waiting) {
                        registration.waiting.postMessage({ type: 'SKIP_WAITING' });
                    }
                    registration.onupdatefound = () => {
                        const installingWorker = registration.installing;
                        if (installingWorker) {
                            installingWorker.onstatechange = () => {
                                if (installingWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                    installingWorker.postMessage({ type: 'SKIP_WAITING' });
                                }
                            };
                        }
                    };
                })
                .catch((err) => {
                    console.warn('[SW] Registration failed:', err);
                });
        });
    }

    // Android / Desktop beforeinstallprompt capture
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        if (!isStandalone && !isDismissed) {
            showAndroidInstallBanner();
        }
        updateInstallButtons(true);
    });

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        hideAndroidInstallBanner();
        updateInstallButtons(false);
        localStorage.setItem('curtiss_mobile_install_dismissed', '1');
        if (typeof CurtissMobile !== 'undefined' && CurtissMobile.toast) {
            CurtissMobile.toast('Curtiss POS installed successfully!', 'success');
        }
    });

    function showAndroidInstallBanner() {
        if (document.getElementById('pwaInstallBanner') || isStandalone) return;
        const banner = document.createElement('div');
        banner.id = 'pwaInstallBanner';
        banner.className = 'pwa-install-banner';
        banner.innerHTML = `
            <div class="pwa-install-content">
                <img src="assets/icons/icon-72x72.png" alt="Curtiss" class="pwa-install-icon">
                <div class="pwa-install-text">
                    <div class="pwa-install-title">Install Curtiss POS</div>
                    <div class="pwa-install-desc">Fast, offline-ready & full-screen app</div>
                </div>
            </div>
            <div class="pwa-install-actions">
                <button type="button" class="btn-pwa-dismiss" onclick="CurtissPWA.dismissBanner()">Later</button>
                <button type="button" class="btn-pwa-install" onclick="CurtissPWA.triggerInstall()">Install</button>
            </div>
        `;
        document.body.appendChild(banner);
    }

    function hideAndroidInstallBanner() {
        const b = document.getElementById('pwaInstallBanner');
        if (b) b.remove();
    }

    function updateInstallButtons(available) {
        document.querySelectorAll('.pwa-install-trigger').forEach(btn => {
            btn.style.display = available ? 'inline-flex' : 'none';
        });
    }

    // Check iOS Safari on DOM ready
    window.addEventListener('DOMContentLoaded', () => {
        if (isStandalone) {
            return;
        }

        // Show iOS instruction banner if on Safari and not installed
        if (isIOS && !isDismissed) {
            const isSafari = /^((?!chrome|android).)*safari/i.test(navigator.userAgent);
            if (isSafari) {
                setTimeout(() => {
                    showIOSInstallSheet();
                }, 1200);
            }
        }
    });

    function showIOSInstallSheet() {
        if (document.getElementById('iosInstallModal') || isStandalone) return;
        const modal = document.createElement('div');
        modal.id = 'iosInstallModal';
        modal.className = 'modal-backdrop active';
        modal.innerHTML = `
            <div class="modal-sheet">
                <div class="sheet-handle"></div>
                <div class="sheet-header">
                    <div class="sheet-title">Install Curtiss POS on iPhone</div>
                    <button class="sheet-close" onclick="CurtissPWA.closeIOSModal()">&times;</button>
                </div>
                <div class="sheet-body">
                    <p style="font-size: 13px; color: #64748b; margin-bottom: 16px;">
                        Install this app on your iPhone or iPad for a native full-screen experience and fast access.
                    </p>
                    <div class="ios-install-steps">
                        <div class="ios-step-row">
                            <div class="ios-step-num">1</div>
                            <div class="ios-step-text">
                                Tap the <strong>Share</strong> button at the bottom of Safari
                                <div style="margin-top: 4px;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2">
                                        <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path>
                                        <polyline points="16 6 12 2 8 6"></polyline>
                                        <line x1="12" y1="2" x2="12" y2="15"></line>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="ios-step-row">
                            <div class="ios-step-num">2</div>
                            <div class="ios-step-text">
                                Scroll down and tap <strong>"Add to Home Screen"</strong>
                                <div style="margin-top: 4px;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                        <line x1="12" y1="8" x2="12" y2="16"></line>
                                        <line x1="8" y1="12" x2="16" y2="12"></line>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="ios-step-row">
                            <div class="ios-step-num">3</div>
                            <div class="ios-step-text">
                                Tap <strong>"Add"</strong> in the top-right corner to finish.
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-primary" style="width: 100%; margin-top: 18px;" onclick="CurtissPWA.dismissIOSModal()">
                        Got It
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    window.CurtissPWA = {
        triggerInstall: function () {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        hideAndroidInstallBanner();
                    }
                    deferredPrompt = null;
                });
            } else if (isIOS) {
                showIOSInstallSheet();
            } else {
                alert('To install Curtiss POS, open your browser menu (⋮) and tap "Install app" or "Add to Home screen".');
            }
        },
        dismissBanner: function () {
            hideAndroidInstallBanner();
            localStorage.setItem('curtiss_mobile_install_dismissed', '1');
        },
        closeIOSModal: function () {
            const m = document.getElementById('iosInstallModal');
            if (m) m.remove();
        },
        dismissIOSModal: function () {
            this.closeIOSModal();
            localStorage.setItem('curtiss_mobile_install_dismissed', '1');
        },
        isStandalone: function () {
            return isStandalone;
        }
    };
})();

