/**
 * Curtiss POS Mobile - Core Application JS
 * Provides unified AJAX wrapper, toasts, modals, bottom sheets,
 * formatting helpers, and branch switching.
 */

window.CurtissMobile = {
    csrfToken: '',
    currentBranchId: 1,
    currentUserId: 0,
    userRole: '',

    init: function (config) {
        if (config) {
            this.csrfToken = config.csrfToken || '';
            this.currentBranchId = config.branchId || 1;
            this.currentUserId = config.userId || 0;
            this.userRole = config.role || '';
        }

        this.stripRefreshParam();

        // Initialize real-time synchronization engine across entire app
        if (this.Sync) {
            this.Sync.init();
        }
    },

    buildBustedUrl: function (targetUrl) {
        try {
            const u = new URL(targetUrl || window.location.href, window.location.href);
            u.searchParams.set('_r', String(Date.now()));
            return u.toString();
        } catch (e) {
            const sep = (targetUrl || '').includes('?') ? '&' : '?';
            return (targetUrl || window.location.href) + sep + '_r=' + Date.now();
        }
    },

    stripRefreshParam: function () {
        try {
            const u = new URL(window.location.href);
            if (u.searchParams.has('_r')) {
                u.searchParams.delete('_r');
                const clean = u.pathname + (u.search ? u.search : '') + u.hash;
                window.history.replaceState(null, '', clean);
            }
        } catch (e) {}
    },

    purgeCachesAndUpdateSW: async function (timeoutMs = 650) {
        const work = (async () => {
            try {
                if ('caches' in window) {
                    const keys = await caches.keys();
                    await Promise.all(keys.map(k => caches.delete(k)));
                }
            } catch (e) {}
            try {
                if ('serviceWorker' in navigator) {
                    const regs = await navigator.serviceWorker.getRegistrations();
                    await Promise.all(regs.map(async (reg) => {
                        try {
                            await reg.update();
                            if (reg.waiting) {
                                reg.waiting.postMessage({ type: 'SKIP_WAITING' });
                            }
                            if (reg.active) {
                                reg.active.postMessage({ type: 'PURGE_CACHES' });
                            }
                        } catch (err) {}
                    }));
                }
            } catch (e) {}
        })();

        await Promise.race([
            work,
            new Promise(resolve => setTimeout(resolve, timeoutMs))
        ]);
    },

    hardRefresh: async function (targetUrl) {
        try {
            sessionStorage.setItem('curtiss_pwa_launched', String(Date.now()));
        } catch (e) {}
        await this.purgeCachesAndUpdateSW(650);
        window.location.replace(this.buildBustedUrl(targetUrl || window.location.href));
    },

    // Unified AJAX fetcher
    request: async function (action, data = {}, method = 'POST') {
        const isGet = method.toUpperCase() === 'GET';
        let url = 'mobile_api.php?action=' + encodeURIComponent(action);

        let options = {
            method: method,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (isGet) {
            const params = new URLSearchParams(data);
            params.append('_t', Date.now()); // Prevent stale browser / PWA caching
            url += '&' + params.toString();
            options.cache = 'no-store';
            options.headers['Cache-Control'] = 'no-cache, no-store, must-revalidate';
            options.headers['Pragma'] = 'no-cache';
        } else {
            if (data instanceof FormData) {
                if (!data.has('csrf_token') && this.csrfToken) {
                    data.append('csrf_token', this.csrfToken);
                }
                options.body = data;
            } else {
                const payload = Object.assign({}, data, {
                    csrf_token: this.csrfToken
                });
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(payload);
            }
        }

        try {
            const res = await fetch(url, options);
            const json = await res.json();
            return json;
        } catch (err) {
            console.error('[Mobile Request Error]', action, err);
            return {
                success: false,
                message: 'Network or server error. Please check your connection.'
            };
        }
    },

    // Toast notifications
    toast: function (message, type = 'info', duration = 3000) {
        let container = document.getElementById('mobileToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'mobileToastContainer';
            container.className = 'mobile-toast-container';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = `mobile-toast toast-${type}`;

        let icon = 'fa-info-circle';
        if (type === 'success') icon = 'fa-circle-check';
        if (type === 'error' || type === 'danger') icon = 'fa-circle-exclamation';
        if (type === 'warning') icon = 'fa-triangle-exclamation';

        toast.innerHTML = `
            <i class="fa-solid ${icon} toast-icon"></i>
            <span class="toast-text">${this.escapeHtml(message)}</span>
        `;

        container.appendChild(toast);
        setTimeout(() => toast.classList.add('visible'), 20);

        setTimeout(() => {
            toast.classList.remove('visible');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },

    // Global loading spinner
    showLoading: function (text = 'Loading...') {
        let el = document.getElementById('globalMobileLoader');
        if (!el) {
            el = document.createElement('div');
            el.id = 'globalMobileLoader';
            el.className = 'mobile-loader-backdrop';
            el.innerHTML = `
                <div class="mobile-loader-card">
                    <div class="mobile-loader-spinner"></div>
                    <div class="mobile-loader-text" id="globalMobileLoaderText">${this.escapeHtml(text)}</div>
                </div>
            `;
            document.body.appendChild(el);
        } else {
            document.getElementById('globalMobileLoaderText').textContent = text;
        }
        el.classList.add('active');
    },

    hideLoading: function () {
        const el = document.getElementById('globalMobileLoader');
        if (el) el.classList.remove('active');
    },

    // Confirmation bottom sheet dialog
    confirm: function (title, message, onConfirm, confirmBtnText = 'Confirm', confirmBtnClass = 'btn-primary') {
        const modal = document.createElement('div');
        modal.className = 'modal-backdrop active';
        modal.innerHTML = `
            <div class="modal-sheet">
                <div class="sheet-handle"></div>
                <div class="sheet-header">
                    <div class="sheet-title">${this.escapeHtml(title)}</div>
                    <button class="sheet-close" onclick="this.closest('.modal-backdrop').remove()">&times;</button>
                </div>
                <div class="sheet-body">
                    <p style="font-size: 13.5px; color: #475569; margin-bottom: 20px; line-height: 1.5;">
                        ${this.escapeHtml(message)}
                    </p>
                    <div style="display: flex; gap: 10px;">
                        <button type="button" class="btn-secondary" style="flex: 1;" onclick="this.closest('.modal-backdrop').remove()">
                            Cancel
                        </button>
                        <button type="button" class="${confirmBtnClass}" id="modalConfirmBtn" style="flex: 1;">
                            ${this.escapeHtml(confirmBtnText)}
                        </button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        modal.querySelector('#modalConfirmBtn').addEventListener('click', () => {
            modal.remove();
            if (typeof onConfirm === 'function') onConfirm();
        });
    },

    // Currency Formatter
    formatMoney: function (amount) {
        const num = parseFloat(amount || 0);
        return num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    },

    // Date/Time Formatter
    formatDateTime: function (dtStr) {
        if (!dtStr) return '-';
        const d = new Date(dtStr);
        if (isNaN(d.getTime())) return dtStr;
        return d.toLocaleDateString('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    },

    escapeHtml: function (str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    },

    // Branch switcher modal
    openBranchSwitcher: async function () {
        this.showLoading('Loading branches...');
        const res = await this.request('get_user_branches', {}, 'GET');
        this.hideLoading();

        if (!res.success || !res.branches) {
            this.toast(res.message || 'Unable to load branches', 'error');
            return;
        }

        const modal = document.createElement('div');
        modal.className = 'modal-backdrop active';
        let branchItems = res.branches.map(b => {
            const isActive = b.id == this.currentBranchId;
            return `
                <div class="branch-select-row ${isActive ? 'active' : ''}" onclick="CurtissMobile.selectBranch(${b.id})">
                    <div class="branch-select-info">
                        <div class="branch-select-name">${this.escapeHtml(b.name)}</div>
                        <div class="branch-select-code">${this.escapeHtml(b.code || '')} ${b.phone ? '• ' + this.escapeHtml(b.phone) : ''}</div>
                    </div>
                    ${isActive ? '<i class="fa-solid fa-circle-check" style="color: #0284c7; font-size: 1.1rem;"></i>' : '<i class="fa-regular fa-circle" style="color: #94a3b8;"></i>'}
                </div>
            `;
        }).join('');

        modal.innerHTML = `
            <div class="modal-sheet">
                <div class="sheet-handle"></div>
                <div class="sheet-header">
                    <div class="sheet-title">Switch Branch</div>
                    <button class="sheet-close" onclick="this.closest('.modal-backdrop').remove()">&times;</button>
                </div>
                <div class="sheet-body" style="max-height: 60vh; overflow-y: auto;">
                    ${branchItems}
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    },

    selectBranch: async function (branchId) {
        if (branchId == this.currentBranchId) {
            document.querySelectorAll('.modal-backdrop').forEach(m => m.remove());
            return;
        }

        this.showLoading('Switching branch...');
        const res = await this.request('switch_branch', { branch_id: branchId });
        this.hideLoading();

        if (res.success) {
            window.location.reload();
        } else {
            this.toast(res.message || 'Failed to switch branch', 'error');
        }
    },

    logout: function () {
        this.confirm('Sign Out', 'Are you sure you want to log out of Curtiss POS?', async () => {
            this.showLoading('Signing out...');
            await this.request('logout');
            window.location.href = 'index.php?page=login';
        }, 'Sign Out', 'btn-danger');
    }
};

/**
 * Curtiss POS Mobile - Real-Time Synchronization Engine
 * Subscribes to lightweight pulse queries, detects desktop POS mutations,
 * and emits reactive events to seamlessly update mobile views without flickering.
 */
CurtissMobile.Sync = {
    pollIntervalMs: 2500, // 2.5s standard live polling
    timer: null,
    isPolling: false,
    signature: null,
    lastCheck: null,
    lastSeq: 0,
    backoffMs: 2500,
    maxBackoffMs: 15000,
    listeners: [],

    init: function () {
        this.start();

        // Refresh immediately when returning to tab
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.poll(true);
            }
        });

        // Refresh immediately upon regaining network connectivity
        window.addEventListener('online', () => {
            this.backoffMs = 2500;
            this.poll(true);
        });
    },

    start: function () {
        this.stop();
        this.poll(true);
        this.timer = setInterval(() => {
            this.poll(false);
        }, this.pollIntervalMs);
    },

    stop: function () {
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
        }
    },

    onUpdate: function (callback) {
        this.listeners.push(callback);
    },

    poll: async function (force = false) {
        if (this.isPolling) return;
        this.isPolling = true;

        const currentSeq = ++this.lastSeq;
        let branch = CurtissMobile.currentBranchId || 1;
        if (window.location.search.includes('page=audit_logs')) {
            branch = window._selectedAuditBranch || 'all';
        }
        const qs = new URLSearchParams({
            action: 'pulse',
            branch_id: branch,
            last_sig: this.signature || '',
            last_check: this.lastCheck || '',
            _t: Date.now()
        }).toString();

        try {
            const res = await fetch(`mobile_api.php?${qs}`, {
                cache: 'no-store',
                headers: { 'Pragma': 'no-cache', 'Cache-Control': 'no-cache' }
            });

            if (!res.ok) throw new Error('Pulse HTTP ' + res.status);
            const json = await res.json();

            // Prevent stale asynchronous responses from overwriting newer state
            if (currentSeq < this.lastSeq) {
                this.isPolling = false;
                return;
            }

            if (json.success && json.data) {
                const d = json.data;
                this.backoffMs = 2500; // Reset backoff on success

                if (d.has_updates) {
                    const oldSig = this.signature;
                    this.signature = d.signature;
                    this.lastCheck = d.latest_activity;

                    if (oldSig !== null || force) {
                        const syncDetail = {
                            signature: d.signature,
                            live_counters: d.live_counters || {},
                            latest_activity: d.latest_activity,
                            changed_day_end: true,
                            changed_sales: true,
                            changed_payments: true,
                            changed_grns: true,
                            changed_audit: true,
                            changed_inventory: true
                        };

                        const ce = new CustomEvent('curtiss:sync', { detail: syncDetail, bubbles: true });
                        window.dispatchEvent(ce);
                        document.dispatchEvent(ce);

                        this.listeners.forEach(cb => {
                            try { cb(syncDetail); } catch (e) { console.error('[CurtissSync] Callback error:', e); }
                        });
                    }
                }
            }
        } catch (err) {
            this.backoffMs = Math.min(this.backoffMs * 1.5, this.maxBackoffMs);
        } finally {
            this.isPolling = false;
        }
    }
};

