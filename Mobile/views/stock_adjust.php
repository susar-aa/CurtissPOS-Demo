<?php
/**
 * Curtiss POS Mobile - Stock Adjustment View
 * Liquid Glass UI redesign matching Payments, GRNs, and Day End screens.
 * Camera scanner, multi-lot selector, counted vs system diff,
 * product/lot-scoped historical adjustments, and double-entry COA audit.
 */
$pageTitle = 'Stock Adjustment';
$activePage = 'stock_adjust';
require_once __DIR__ . '/header.php';
?>

<style>
/* ── Ambient Liquid Glass Stage ── */
.adj-glass-stage {
    min-height: 100%;
    padding: 12px 14px 105px;
    background:
        radial-gradient(120% 80% at 10% 0%, rgba(224, 242, 254, 0.55) 0%, transparent 60%),
        radial-gradient(90% 70% at 90% 20%, rgba(243, 232, 255, 0.45) 0%, transparent 55%),
        radial-gradient(100% 90% at 50% 100%, rgba(254, 242, 242, 0.45) 0%, transparent 60%),
        #f8fafc;
}

/* Page Header */
.adj-page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}
.adj-page-title-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
}
.adj-title-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #0f172a;
}
.adj-page-title {
    font-size: 19px;
    font-weight: 900;
    color: #0f172a;
    letter-spacing: -0.02em;
    margin: 0;
}

/* Obsidian Scanner Hero Card */
.adj-hero-card {
    background: linear-gradient(145deg, rgba(15, 23, 42, 0.94) 0%, rgba(30, 41, 59, 0.92) 100%);
    backdrop-filter: blur(22px) saturate(180%);
    -webkit-backdrop-filter: blur(22px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 26px;
    padding: 18px 16px;
    color: #ffffff;
    text-align: center;
    margin-bottom: 12px;
    box-shadow:
        0 18px 40px -16px rgba(15, 23, 42, 0.42),
        inset 0 1px 0 rgba(255, 255, 255, 0.18);
}
.adj-hero-title {
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 3px;
    letter-spacing: -0.01em;
}
.adj-hero-sub {
    font-size: 11.5px;
    color: #94a3b8;
    margin-bottom: 14px;
}
.adj-scan-btn {
    width: 100%;
    height: 46px;
    border: none;
    border-radius: 999px;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 6px 18px -4px rgba(2, 132, 199, 0.45);
    cursor: pointer;
    transition: transform 0.15s ease;
}
.adj-scan-btn:active {
    transform: scale(0.98);
}

/* Frosted Search Bar */
.adj-search-wrap {
    position: relative;
    margin-bottom: 12px;
}
.adj-search-input {
    width: 100%;
    height: 46px;
    padding: 0 40px 0 40px;
    border-radius: 999px;
    border: 1px solid rgba(15, 23, 42, 0.08);
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    font-size: 13px;
    color: #0f172a;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    outline: none;
    transition: all 0.2s;
    box-sizing: border-box;
}
.adj-search-input:focus {
    background: #ffffff;
    border-color: #0284c7;
    box-shadow: 0 6px 20px rgba(2, 132, 199, 0.15);
}
.adj-search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 14px;
    pointer-events: none;
}
.adj-search-clear {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: #e2e8f0;
    border: none;
    border-radius: 50%;
    width: 22px;
    height: 22px;
    display: none;
    align-items: center;
    justify-content: center;
    color: #475569;
    font-size: 13px;
    cursor: pointer;
}

/* Search Dropdown Results */
.adj-search-dropdown {
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    box-shadow: 0 14px 30px -10px rgba(15, 23, 42, 0.15);
    padding: 6px;
    margin-bottom: 12px;
}
.adj-search-item {
    padding: 10px 12px;
    border-radius: 14px;
    cursor: pointer;
    transition: background 0.15s;
    border-bottom: 1px solid rgba(15, 23, 42, 0.04);
}
.adj-search-item:last-child {
    border-bottom: none;
}
.adj-search-item:hover, .adj-search-item:active {
    background: rgba(2, 132, 199, 0.08);
}

/* Frosted Glass Cards */
.adj-glass-card {
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: blur(20px) saturate(185%);
    -webkit-backdrop-filter: blur(20px) saturate(185%);
    border: 1px solid rgba(255, 255, 255, 0.95);
    border-radius: 24px;
    padding: 16px;
    margin-bottom: 12px;
    box-shadow:
        0 10px 28px -14px rgba(15, 23, 42, 0.12),
        0 2px 8px -4px rgba(15, 23, 42, 0.04),
        inset 0 1px 0 rgba(255, 255, 255, 0.96);
}

/* Lot Selector Cards */
.adj-lot-card {
    background: rgba(255, 255, 255, 0.9);
    border: 1.5px solid rgba(15, 23, 42, 0.08);
    border-radius: 16px;
    padding: 11px 13px;
    margin-bottom: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
}
.adj-lot-card.selected {
    background: rgba(2, 132, 199, 0.06);
    border-color: #0284c7;
    box-shadow: 0 4px 14px rgba(2, 132, 199, 0.15);
}
.adj-lot-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
}
.adj-lot-pill {
    font-size: 11.5px;
    font-weight: 800;
    color: #0f172a;
}
.adj-lot-qty {
    font-size: 13px;
    font-weight: 900;
    color: #0284c7;
}
.adj-lot-sub {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    color: #64748b;
}

/* Segmented Mode Selector */
.adj-seg-bar {
    display: flex;
    background: rgba(15, 23, 42, 0.06);
    border-radius: 999px;
    padding: 3px;
    margin-bottom: 14px;
}
.adj-seg-tab {
    flex: 1;
    padding: 8px 12px;
    border: none;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 800;
    color: #64748b;
    background: transparent;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
}
.adj-seg-tab.active {
    background: #0f172a;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
}

/* Difference Badge */
.diff-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 800;
}
.diff-badge.plus {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}
.diff-badge.minus {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}
.diff-badge.zero {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
}
</style>

<div class="adj-glass-stage">
    <!-- Page Header -->
    <div class="adj-page-head">
        <div class="adj-page-title-wrap">
            <div class="adj-title-dot"></div>
            <h2 class="adj-page-title">Stock Adjustment</h2>
        </div>
    </div>

    <!-- 1. Camera Scanner Hero Card -->
    <div class="adj-hero-card">
        <div class="adj-hero-title">Instant Barcode Scanner</div>
        <div class="adj-hero-sub">Scan item barcode or lot label with audio beep feedback</div>
        <button type="button" class="adj-scan-btn" onclick="startStockAdjustCameraScan()">
            <i class="fa-solid fa-camera"></i> Launch Camera Scanner
        </button>
    </div>

    <!-- 2. Manual Product Search Bar -->
    <div class="adj-search-wrap">
        <i class="fa-solid fa-magnifying-glass adj-search-icon"></i>
        <input type="text" id="adjProductSearchInput" class="adj-search-input" placeholder="Type product name, barcode or SKU..." oninput="handleAdjSearchInput(this.value)">
        <button type="button" id="adjSearchClearBtn" class="adj-search-clear" onclick="clearAdjSearch()">&times;</button>
    </div>

    <!-- Search Dropdown List -->
    <div id="adjSearchResults" class="adj-search-dropdown" style="display: none;"></div>

    <!-- 3. Active Product Card (Hidden until selected) -->
    <div id="adjActiveProductCard" class="adj-glass-card" style="display: none;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
            <div style="min-width: 0; flex: 1;">
                <div style="font-size: 15px; font-weight: 900; color: #0f172a; letter-spacing: -0.01em;" id="adjProdName">-</div>
                <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                    Barcode: <strong id="adjProdBarcode" style="color: #0f172a;">-</strong> &bull; Category: <span id="adjProdCat">-</span>
                </div>
            </div>
            <button type="button" style="background: rgba(15, 23, 42, 0.06); border: none; width: 28px; height: 28px; border-radius: 50%; color: #64748b; font-size: 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; margin-left: 8px;" onclick="resetSelectedProduct()">&times;</button>
        </div>

        <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; margin: 12px 0 6px;">
            <i class="fa-solid fa-boxes-stacked me-1" style="color: #0284c7;"></i> Select Stock Lot to Adjust
        </div>
        <div id="adjLotsListContainer"></div>
    </div>

    <!-- 4. Adjustment Editor Panel (Hidden until a lot is selected) -->
    <div id="adjEditorPanel" class="adj-glass-card" style="display: none; border-color: rgba(2, 132, 199, 0.35);">
        <div style="font-size: 13.5px; font-weight: 900; color: #0f172a; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
            <span>Adjusting Lot: <span id="adjCurrentLotNum" style="color: #0284c7;">-</span></span>
            <span style="font-size: 11.5px; color: #64748b;">Current Stock: <strong id="adjCurrentSystemStock" style="color: #0f172a;">0</strong></span>
        </div>

        <!-- Mode Toggle: Physically Counted vs Direct (+ / -) -->
        <div class="adj-seg-bar">
            <button type="button" class="adj-seg-tab active" id="tabModeCounted" onclick="switchAdjMode('counted')">
                Physically Counted
            </button>
            <button type="button" class="adj-seg-tab" id="tabModeManual" onclick="switchAdjMode('manual')">
                Direct (+ / -)
            </button>
        </div>

        <!-- Counted Input Row -->
        <div id="modeCountedSection" style="margin-bottom: 12px;">
            <label style="font-size: 11.5px; font-weight: 800; color: #475569; display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.04em;">
                Actual Counted Quantity:
            </label>
            <input type="number" id="adjCountedQtyInput" step="1" min="0" placeholder="e.g. 15" style="width: 100%; height: 48px; font-size: 20px; font-weight: 900; padding: 0 16px; border-radius: 16px; border: 1.5px solid rgba(15, 23, 42, 0.1); background: #ffffff; outline: none; box-sizing: border-box; color: #0f172a;" oninput="calcDifferenceFromCounted()">
        </div>

        <!-- Manual Increase/Decrease Section -->
        <div id="modeManualSection" style="display: none; margin-bottom: 12px;">
            <div style="display: flex; gap: 8px; margin-bottom: 8px;">
                <button type="button" id="btnTypeIncrease" style="flex: 1; height: 38px; border-radius: 999px; border: 1.5px solid #16a34a; background: rgba(34,197,94,0.1); color: #15803d; font-size: 12px; font-weight: 800; cursor: pointer;" onclick="selectManualType('increase')">
                    <i class="fa-solid fa-plus me-1"></i> Increase (+)
                </button>
                <button type="button" id="btnTypeDecrease" style="flex: 1; height: 38px; border-radius: 999px; border: 1.5px solid rgba(15,23,42,0.1); background: transparent; color: #475569; font-size: 12px; font-weight: 800; cursor: pointer;" onclick="selectManualType('decrease')">
                    <i class="fa-solid fa-minus me-1"></i> Decrease (-)
                </button>
            </div>
            <label style="font-size: 11.5px; font-weight: 800; color: #475569; display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.04em;">
                Quantity to Adjust:
            </label>
            <input type="number" id="adjManualQtyInput" step="1" min="1" placeholder="e.g. 5" style="width: 100%; height: 48px; font-size: 20px; font-weight: 900; padding: 0 16px; border-radius: 16px; border: 1.5px solid rgba(15, 23, 42, 0.1); background: #ffffff; outline: none; box-sizing: border-box; color: #0f172a;" oninput="calcDifferenceFromManual()">
        </div>

        <!-- Live Difference Calculation Box -->
        <div style="padding: 10px 14px; background: rgba(255, 255, 255, 0.85); border-radius: 16px; margin-bottom: 14px; border: 1px solid rgba(15, 23, 42, 0.06);">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 12px; font-weight: 800; color: #475569;">Stock Difference:</span>
                <span class="diff-badge zero" id="adjDiffBadge">0 Difference</span>
            </div>
            <div id="adjBeforeAfterPreview" style="display: flex; justify-content: space-between; font-size: 11.5px; color: #64748b; margin-top: 6px; padding-top: 6px; border-top: 1px dashed rgba(15, 23, 42, 0.08);">
                <span>Before: <strong id="adjPreviewBefore" style="color: #0f172a;">0</strong></span>
                <span>After: <strong id="adjPreviewAfter" style="color: #0284c7;">0</strong></span>
            </div>
        </div>

        <!-- Review & Submit Button -->
        <button type="button" style="width: 100%; height: 46px; border: none; border-radius: 999px; background: #0f172a; color: #ffffff; font-size: 13.5px; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 6px 18px -4px rgba(15, 23, 42, 0.3); cursor: pointer;" onclick="openAdjConfirmationSheet()">
            <i class="fa-solid fa-check-double"></i> Review &amp; Save Adjustment
        </button>
    </div>

    <!-- 5. Last Posted Adjustment Banner (Hidden until posted) -->
    <div id="adjLastSuccessCard" class="adj-glass-card" style="display: none; background: rgba(240, 253, 244, 0.88); border-color: rgba(134, 239, 172, 0.9);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <div style="display: flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-circle-check" style="color: #16a34a; font-size: 15px;"></i>
                <strong id="lastAdjNum" style="font-size: 13px; color: #14532d;">Adjustment Saved</strong>
            </div>
            <span id="lastAdjAuditBadge" style="font-size: 10px; font-weight: 800; background: #dcfce7; color: #15803d; border: 1px solid #86efac; padding: 2px 8px; border-radius: 999px;">Audit Recorded</span>
        </div>
        <div id="lastAdjProdTitle" style="font-size: 12.5px; font-weight: 800; color: #0f172a; margin-bottom: 8px;">-</div>
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 6px; background: #ffffff; border: 1px solid #bbf7d0; border-radius: 12px; padding: 8px 10px; text-align: center;">
            <div>
                <div style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Before</div>
                <strong id="lastAdjBefore" style="font-size: 13px; color: #0f172a;">0</strong>
            </div>
            <div>
                <div style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Adjusted</div>
                <strong id="lastAdjDelta" style="font-size: 13px; color: #0284c7;">0</strong>
            </div>
            <div>
                <div style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">After</div>
                <strong id="lastAdjAfter" style="font-size: 13px; color: #15803d;">0</strong>
            </div>
        </div>
    </div>

    <!-- 6. Product/Lot-Scoped Adjustment History (ONLY shown when product or lot is selected) -->
    <div id="recentAdjustmentsSection" style="display: none; margin-top: 10px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <div style="font-size: 12.5px; font-weight: 900; color: #0f172a;" id="recentAdjustmentsTitle">
                <i class="fa-solid fa-clock-rotate-left me-1" style="color: #0284c7;"></i> Adjustment History
            </div>
            <span id="recentAdjustmentsSubtitle" style="font-size: 10.5px; color: #64748b; font-weight: 600;">Selected item history</span>
        </div>
        <div id="recentAdjustmentsContainer"></div>
    </div>
</div>

<!-- Confirmation Bottom Sheet -->
<div class="modal-backdrop" id="adjConfirmModal" onclick="if(event.target === this) closeAdjConfirmSheet();">
    <div class="modal-sheet profile-modal-sheet" style="max-height: 85dvh;">
        <div class="sheet-handle"></div>
        <div class="sheet-body" style="padding: 18px;">
            <div style="font-size: 16px; font-weight: 900; color: #0f172a; margin-bottom: 12px;">Confirm Stock Adjustment</div>
            <div style="background: rgba(15, 23, 42, 0.03); border: 1px solid rgba(15, 23, 42, 0.08); border-radius: 18px; padding: 14px; margin-bottom: 14px;">
                <div style="font-size: 14px; font-weight: 900; color: #0f172a; margin-bottom: 2px;" id="confProdName">-</div>
                <div style="font-size: 11.5px; color: #64748b; margin-bottom: 10px;">Lot Number: <strong id="confLotNum" style="color: #0f172a;">-</strong></div>

                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 4px;">
                    <span style="color: #64748b;">Stock Before Adjustment:</span>
                    <strong id="confOldStock" style="color: #0f172a;">0</strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 4px;">
                    <span style="color: #64748b;">Stock After Adjustment:</span>
                    <strong id="confNewStock" style="color: #0284c7;">0</strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 900; border-top: 1px dashed rgba(15, 23, 42, 0.1); padding-top: 6px; margin-top: 6px;">
                    <span>Adjustment Delta:</span>
                    <span id="confDiffText" style="color: #0284c7;">-</span>
                </div>
            </div>

            <p style="font-size: 11px; color: #94a3b8; line-height: 1.4; margin-bottom: 14px;">
                <i class="fa-solid fa-shield-halved me-1"></i> Saving updates inventory balances, logs append-only movements, and posts balanced Chart of Accounts entries.
            </p>

            <div style="display: flex; gap: 8px;">
                <button type="button" style="flex: 1; height: 44px; border-radius: 999px; border: 1px solid #cbd5e1; background: #ffffff; color: #475569; font-size: 12.5px; font-weight: 800; cursor: pointer;" onclick="closeAdjConfirmSheet()">
                    Back
                </button>
                <button type="button" id="btnSubmitAdjustment" style="flex: 2; height: 44px; border-radius: 999px; border: none; background: #0f172a; color: #ffffff; font-size: 12.5px; font-weight: 800; cursor: pointer;" onclick="executeStockAdjustment()">
                    <i class="fa-solid fa-save me-1"></i> Confirm &amp; Post
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let activeProduct = null;
    let activeLots = [];
    let selectedLot = null;
    let currentAdjMode = 'counted'; // 'counted' or 'manual'
    let manualAdjType = 'increase'; // 'increase' or 'decrease'
    let calculatedDiff = 0;
    let calculatedType = 'increase';
    let calculatedQty = 0;

    // ── Camera Barcode Scanner ──
    function startStockAdjustCameraScan() {
        if (typeof curtissScanner === 'undefined') {
            CurtissMobile.toast('Barcode scanner module not loaded', 'error');
            return;
        }
        curtissScanner.open(async (barcode) => {
            const cleanCode = (barcode || '').trim();
            CurtissMobile.toast('Scanned: ' + cleanCode, 'info');
            document.getElementById('adjProductSearchInput').value = cleanCode;
            document.getElementById('adjSearchClearBtn').style.display = 'flex';

            CurtissMobile.showLoading('Fetching product details...');
            let res = await CurtissMobile.request('get_product_lots', { barcode: cleanCode }, 'GET');

            if (!res.success || !res.product) {
                const searchRes = await CurtissMobile.request('search_products', { q: cleanCode, limit: 5 }, 'GET');
                if (searchRes.success && searchRes.products && searchRes.products.length > 0) {
                    const bestMatch = searchRes.products[0];
                    res = await CurtissMobile.request('get_product_lots', { product_id: bestMatch.id }, 'GET');
                }
            }
            CurtissMobile.hideLoading();

            if (res.success && res.product) {
                renderSelectedProduct(res.product, res.lots || []);
                CurtissMobile.toast('Loaded: ' + res.product.name, 'success');
            } else {
                CurtissMobile.toast('No product found for code: ' + cleanCode, 'error');
                handleAdjSearchInput(cleanCode);
            }
        });
    }

    // ── Search Handling ──
    let adjSearchTimer = null;
    function handleAdjSearchInput(val) {
        const q = (val || '').trim();
        document.getElementById('adjSearchClearBtn').style.display = q ? 'flex' : 'none';
        clearTimeout(adjSearchTimer);
        if (q.length < 2) {
            document.getElementById('adjSearchResults').style.display = 'none';
            return;
        }

        adjSearchTimer = setTimeout(async () => {
            const res = await CurtissMobile.request('search_products', { q: q, limit: 8 }, 'GET');
            const container = document.getElementById('adjSearchResults');
            if (res.success && res.products && res.products.length > 0) {
                container.innerHTML = res.products.map(p => `
                    <div class="adj-search-item" onclick="fetchProductForAdjust(${p.id})">
                        <div style="font-weight: 800; font-size: 13px; color: #0f172a;">${CurtissMobile.escapeHtml(p.name)}</div>
                        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                            ${CurtissMobile.escapeHtml(p.barcode || p.sku || 'No Code')} &bull; Total Stock: <strong style="color: #0284c7;">${p.total_stock}</strong>
                        </div>
                    </div>
                `).join('');
                container.style.display = 'block';
            } else {
                container.innerHTML = '<div style="font-size: 12px; color: #94a3b8; padding: 10px; text-align: center;">No matching products found</div>';
                container.style.display = 'block';
            }
        }, 300);
    }

    function clearAdjSearch() {
        document.getElementById('adjProductSearchInput').value = '';
        document.getElementById('adjSearchClearBtn').style.display = 'none';
        document.getElementById('adjSearchResults').style.display = 'none';
    }

    async function fetchProductForAdjust(productId) {
        document.getElementById('adjSearchResults').style.display = 'none';
        CurtissMobile.showLoading('Loading product details...');
        const res = await CurtissMobile.request('get_product_lots', { product_id: productId }, 'GET');
        CurtissMobile.hideLoading();

        if (res.success && res.product) {
            renderSelectedProduct(res.product, res.lots || []);
        } else {
            CurtissMobile.toast('Unable to load product lots', 'error');
        }
    }

    function renderSelectedProduct(prod, lots) {
        activeProduct = prod;
        activeLots = lots;
        selectedLot = null;

        document.getElementById('adjProdName').textContent = prod.name;
        document.getElementById('adjProdBarcode').textContent = prod.barcode || prod.sku || 'N/A';
        document.getElementById('adjProdCat').textContent = prod.category_name || 'General';

        const lotsContainer = document.getElementById('adjLotsListContainer');
        if (lots.length === 0) {
            lotsContainer.innerHTML = '<div style="font-size: 12px; color: #94a3b8; padding: 8px; text-align: center;">No stock lots found for this product.</div>';
        } else {
            lotsContainer.innerHTML = lots.map((l) => `
                <div class="adj-lot-card" id="lotCard_${l.id}" onclick="selectAdjustmentLot(${l.id})">
                    <div class="adj-lot-header">
                        <span class="adj-lot-pill"><i class="fa-solid fa-cube me-1" style="color: #0284c7;"></i> Lot: ${CurtissMobile.escapeHtml(l.lot_number)}</span>
                        <span class="adj-lot-qty">${parseFloat(l.quantity)} Units</span>
                    </div>
                    <div class="adj-lot-sub">
                        <span>Cost: LKR ${CurtissMobile.formatMoney(l.cost)}</span>
                        <span>Exp: ${CurtissMobile.escapeHtml(l.expiry_date || 'N/A')}</span>
                    </div>
                </div>
            `).join('');
        }

        document.getElementById('adjActiveProductCard').style.display = 'block';
        document.getElementById('adjEditorPanel').style.display = 'none';

        // Auto select if exactly 1 lot
        if (lots.length === 1) {
            selectAdjustmentLot(lots[0].id);
        } else {
            // Multiple lots: show product-wide adjustments until lot is tapped
            loadProductScopedAdjustments(prod.id, 0);
        }
    }

    function selectAdjustmentLot(lotId) {
        selectedLot = activeLots.find(l => l.id == lotId);
        if (!selectedLot) return;

        document.querySelectorAll('.adj-lot-card').forEach(el => el.classList.remove('selected'));
        const el = document.getElementById('lotCard_' + lotId);
        if (el) el.classList.add('selected');

        const systemStock = parseFloat(selectedLot.quantity);
        document.getElementById('adjCurrentLotNum').textContent = selectedLot.lot_number;
        document.getElementById('adjCurrentSystemStock').textContent = systemStock;

        // Reset inputs
        document.getElementById('adjCountedQtyInput').value = systemStock;
        document.getElementById('adjManualQtyInput').value = '';
        calcDifferenceFromCounted();

        document.getElementById('adjEditorPanel').style.display = 'block';

        // Load lot-specific adjustment history
        if (activeProduct) {
            loadProductScopedAdjustments(activeProduct.id, selectedLot.id);
        }
    }

    function resetSelectedProduct() {
        activeProduct = null;
        activeLots = [];
        selectedLot = null;
        document.getElementById('adjActiveProductCard').style.display = 'none';
        document.getElementById('adjEditorPanel').style.display = 'none';
        const histSec = document.getElementById('recentAdjustmentsSection');
        if (histSec) histSec.style.display = 'none';
        clearAdjSearch();
    }

    // ── Adjustment Modes & Diff Calculation ──
    function switchAdjMode(mode) {
        currentAdjMode = mode;
        const tabCounted = document.getElementById('tabModeCounted');
        const tabManual = document.getElementById('tabModeManual');
        const secCounted = document.getElementById('modeCountedSection');
        const secManual = document.getElementById('modeManualSection');

        if (mode === 'counted') {
            tabCounted.classList.add('active');
            tabManual.classList.remove('active');
            secCounted.style.display = 'block';
            secManual.style.display = 'none';
            calcDifferenceFromCounted();
        } else {
            tabManual.classList.add('active');
            tabCounted.classList.remove('active');
            secCounted.style.display = 'none';
            secManual.style.display = 'block';
            calcDifferenceFromManual();
        }
    }

    function selectManualType(type) {
        manualAdjType = type;
        const btnInc = document.getElementById('btnTypeIncrease');
        const btnDec = document.getElementById('btnTypeDecrease');

        if (type === 'increase') {
            btnInc.style.borderColor = '#16a34a';
            btnInc.style.background = 'rgba(34,197,94,0.1)';
            btnInc.style.color = '#15803d';
            btnDec.style.borderColor = 'rgba(15,23,42,0.1)';
            btnDec.style.background = 'transparent';
            btnDec.style.color = '#475569';
        } else {
            btnDec.style.borderColor = '#dc2626';
            btnDec.style.background = 'rgba(239,68,68,0.1)';
            btnDec.style.color = '#b91c1c';
            btnInc.style.borderColor = 'rgba(15,23,42,0.1)';
            btnInc.style.background = 'transparent';
            btnInc.style.color = '#475569';
        }
        calcDifferenceFromManual();
    }

    function calcDifferenceFromCounted() {
        if (!selectedLot) return;
        const systemStock = parseFloat(selectedLot.quantity);
        const counted = parseFloat(document.getElementById('adjCountedQtyInput').value);

        if (isNaN(counted)) {
            renderDiffBadge('0 Difference', 'zero');
            calculatedQty = 0;
            return;
        }

        const diff = counted - systemStock;
        calculatedDiff = diff;

        if (diff > 0) {
            calculatedType = 'increase';
            calculatedQty = diff;
            renderDiffBadge(`+${diff} Units (Increase)`, 'plus');
        } else if (diff < 0) {
            calculatedType = 'decrease';
            calculatedQty = Math.abs(diff);
            renderDiffBadge(`${diff} Units (Decrease)`, 'minus');
        } else {
            renderDiffBadge('0 Difference', 'zero');
            calculatedQty = 0;
        }
    }

    function calcDifferenceFromManual() {
        if (!selectedLot) return;
        const qty = parseFloat(document.getElementById('adjManualQtyInput').value || 0);
        calculatedQty = Math.abs(qty);
        calculatedType = manualAdjType;

        if (qty <= 0) {
            renderDiffBadge('0 Difference', 'zero');
            return;
        }

        if (manualAdjType === 'increase') {
            calculatedDiff = qty;
            renderDiffBadge(`+${qty} Units (Increase)`, 'plus');
        } else {
            calculatedDiff = -qty;
            renderDiffBadge(`-${qty} Units (Decrease)`, 'minus');
        }
    }

    function renderDiffBadge(text, cls) {
        const badge = document.getElementById('adjDiffBadge');
        badge.className = 'diff-badge ' + cls;
        badge.textContent = text;

        if (selectedLot) {
            const beforeVal = parseFloat(selectedLot.quantity || 0);
            const afterVal = calculatedQty > 0
                ? (calculatedType === 'increase' ? (beforeVal + calculatedQty) : (beforeVal - calculatedQty))
                : beforeVal;
            const prevEl = document.getElementById('adjPreviewBefore');
            const afterEl = document.getElementById('adjPreviewAfter');
            if (prevEl) prevEl.textContent = beforeVal;
            if (afterEl) {
                afterEl.textContent = afterVal;
                afterEl.style.color = afterVal < 0 ? '#dc2626' : (afterVal > beforeVal ? '#15803d' : (afterVal < beforeVal ? '#dc2626' : '#0f172a'));
            }
        }
    }

    // ── Product/Lot Scoped Adjustment History ──
    async function loadProductScopedAdjustments(productId, lotId = 0) {
        const histSection = document.getElementById('recentAdjustmentsSection');
        const container = document.getElementById('recentAdjustmentsContainer');
        const titleEl = document.getElementById('recentAdjustmentsTitle');
        const subEl = document.getElementById('recentAdjustmentsSubtitle');
        if (!histSection || !container || !productId) return;

        histSection.style.display = 'block';
        container.innerHTML = '<div style="text-align: center; padding: 14px; color: #94a3b8; font-size: 11.5px;"><i class="fa-solid fa-circle-notch fa-spin me-1"></i> Loading history...</div>';

        if (lotId > 0 && selectedLot) {
            if (titleEl) titleEl.innerHTML = `<i class="fa-solid fa-clock-rotate-left me-1" style="color: #0284c7;"></i> Adjustment History: Lot ${CurtissMobile.escapeHtml(selectedLot.lot_number)}`;
            if (subEl) subEl.textContent = 'Filtered to selected lot';
        } else {
            if (titleEl) titleEl.innerHTML = `<i class="fa-solid fa-clock-rotate-left me-1" style="color: #0284c7;"></i> Adjustment History: ${CurtissMobile.escapeHtml(activeProduct?.name || 'Product')}`;
            if (subEl) subEl.textContent = activeLots.length > 1 ? 'Showing all product lots' : 'Single lot history';
        }

        const params = { product_id: productId, limit: 15 };
        if (lotId > 0) params.lot_id = lotId;

        const res = await CurtissMobile.request('get_recent_adjustments', params, 'GET');

        if (!res.success || !res.adjustments || res.adjustments.length === 0) {
            container.innerHTML = `
                <div class="adj-glass-card" style="text-align: center; padding: 16px; color: #94a3b8; font-size: 11.5px;">
                    No previous stock adjustments recorded for this ${lotId > 0 ? 'lot' : 'product'}.
                </div>
            `;
            return;
        }

        container.innerHTML = res.adjustments.map(a => {
            const isInc = (a.adjustment_type || '').toLowerCase() === 'increase';
            const qty = parseFloat(a.quantity || 0);
            const beforeTxt = (a.stock_before !== null && a.stock_before !== undefined && a.stock_before !== '') ? parseFloat(a.stock_before) : '—';
            const afterTxt  = (a.stock_after !== null && a.stock_after !== undefined && a.stock_after !== '') ? parseFloat(a.stock_after) : '—';
            const badgeColor = isInc ? 'background:#dcfce7; color:#15803d; border:1px solid #bbf7d0;' : 'background:#fee2e2; color:#b91c1c; border:1px solid #fecaca;';
            const sign = isInc ? '+' : '-';

            return `
                <div class="adj-glass-card" style="padding: 12px 14px; margin-bottom: 8px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                        <span style="font-size: 10.5px; font-weight: 800; color: #0284c7; background: rgba(2,132,199,0.1); border: 1px solid rgba(2,132,199,0.2); padding: 2px 8px; border-radius: 999px;">
                            ${CurtissMobile.escapeHtml(a.adjustment_number || '')}
                        </span>
                        <span style="font-size: 11px; font-weight: 900; padding: 2px 8px; border-radius: 999px; ${badgeColor}">
                            ${sign}${qty} Units
                        </span>
                    </div>
                    <div style="font-size: 11.5px; color: #475569; margin-bottom: 6px;">
                        Lot: <strong style="color: #0f172a;">${CurtissMobile.escapeHtml(a.lot_number || '-')}</strong>${a.reason ? ' &bull; ' + CurtissMobile.escapeHtml(a.reason) : ''}
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11.5px; background: rgba(15,23,42,0.04); border-radius: 10px; padding: 6px 10px; margin-bottom: 6px;">
                        <span style="color: #64748b;">Before: <strong style="color: #0f172a;">${beforeTxt}</strong></span>
                        <i class="fa-solid fa-arrow-right" style="font-size: 9px; color: #94a3b8;"></i>
                        <span style="color: #64748b;">After: <strong style="color: ${isInc ? '#15803d' : '#b91c1c'};">${afterTxt}</strong></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 10px; color: #94a3b8;">
                        <span><i class="fa-solid fa-user me-1"></i>${CurtissMobile.escapeHtml(a.creator_name || 'Staff')}</span>
                        <span>${CurtissMobile.formatDateTime(a.created_at)}</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    // ── Confirmation & Execution ──
    function openAdjConfirmationSheet() {
        if (!selectedLot || !activeProduct) {
            CurtissMobile.toast('Please select a product and stock lot.', 'warning');
            return;
        }

        if (calculatedQty <= 0) {
            CurtissMobile.toast('Counted quantity equals current system stock. No adjustment needed.', 'warning');
            return;
        }

        const systemStock = parseFloat(selectedLot.quantity);
        const newStock = calculatedType === 'increase' ? (systemStock + calculatedQty) : (systemStock - calculatedQty);

        if (newStock < 0) {
            CurtissMobile.toast('Adjustment cannot result in negative stock balance.', 'error');
            return;
        }

        document.getElementById('confProdName').textContent = activeProduct.name;
        document.getElementById('confLotNum').textContent = selectedLot.lot_number;
        document.getElementById('confOldStock').textContent = systemStock;
        document.getElementById('confNewStock').textContent = newStock;
        document.getElementById('confDiffText').textContent = (calculatedType === 'increase' ? '+' : '-') + calculatedQty + ' Units';
        document.getElementById('confDiffText').style.color = calculatedType === 'increase' ? '#15803d' : '#dc2626';

        document.getElementById('adjConfirmModal').classList.add('active');
    }

    function closeAdjConfirmSheet() {
        document.getElementById('adjConfirmModal').classList.remove('active');
    }

    async function executeStockAdjustment() {
        const btn = document.getElementById('btnSubmitAdjustment');
        btn.disabled = true;
        CurtissMobile.showLoading('Posting stock adjustment...');

        const payload = {
            product_id: activeProduct.id,
            lot_id: selectedLot.id,
            adjustment_type: calculatedType,
            quantity: calculatedQty
        };

        const res = await CurtissMobile.request('save_stock_adjustment', payload);
        CurtissMobile.hideLoading();
        btn.disabled = false;

        if (res.success) {
            closeAdjConfirmSheet();
            const sb = res.stock_before !== undefined ? res.stock_before : (selectedLot ? selectedLot.quantity : '0');
            const sa = res.stock_after !== undefined ? res.stock_after : '0';
            const deltaTxt = (calculatedType === 'increase' ? '+' : '-') + calculatedQty;

            const card = document.getElementById('adjLastSuccessCard');
            if (card) {
                document.getElementById('lastAdjNum').textContent = (res.adjustment_number || 'Posted') + ' Saved';
                document.getElementById('lastAdjAuditBadge').textContent = res.audit_id ? ('Audit #' + res.audit_id + ' Recorded') : 'Audit Recorded';
                document.getElementById('lastAdjProdTitle').textContent = (res.product_name || activeProduct?.name || '') + ' (Lot: ' + (res.lot_number || selectedLot?.lot_number || '') + ')';
                document.getElementById('lastAdjBefore').textContent = sb;
                document.getElementById('lastAdjDelta').textContent = deltaTxt;
                document.getElementById('lastAdjDelta').style.color = calculatedType === 'increase' ? '#15803d' : '#dc2626';
                document.getElementById('lastAdjAfter').textContent = sa;
                card.style.display = 'block';
            }

            CurtissMobile.toast((res.adjustment_number || 'Adjustment') + ': Before ' + sb + ' → After ' + sa, 'success', 3500);

            // Refresh scoped adjustments for this product/lot
            if (activeProduct) {
                loadProductScopedAdjustments(activeProduct.id, selectedLot ? selectedLot.id : 0);
            }

            setTimeout(() => {
                resetSelectedProduct();
            }, 600);
        } else {
            CurtissMobile.toast(res.message || 'Failed to post stock adjustment.', 'error');
        }
    }
</script>

<?php require_once __DIR__ . '/nav.php'; ?>
