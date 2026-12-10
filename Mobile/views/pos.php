<?php
/**
 * Curtiss POS Mobile - POS Terminal View
 */
$pageTitle = 'Mobile POS';
$activePage = 'pos';
require_once __DIR__ . '/header.php';
?>

<div class="mobile-content">
    <!-- Search & Scan Bar -->
    <div class="search-scan-bar">
        <div class="search-input-wrap">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text" id="posProductSearchInput" placeholder="Search name, barcode or SKU..." oninput="handleSearchInput(this.value)">
            <button type="button" id="posSearchClearBtn" class="search-clear-btn" onclick="clearSearch()">&times;</button>
        </div>
        <button type="button" class="btn-scan-camera" onclick="startCameraBarcodeScan()" title="Scan Barcode with Camera">
            <i class="fa-solid fa-barcode"></i>
        </button>
    </div>

    <!-- Category Pills Scroll -->
    <div class="cat-pills-scroll" id="posCategoryPills">
        <button type="button" class="cat-pill active" onclick="filterByCategory(0, this)">All Items</button>
    </div>

    <!-- Product List -->
    <div id="posProductList">
        <div style="text-align: center; padding: 40px 10px; color: #94a3b8;">
            <i class="fa-solid fa-spinner fa-spin" style="font-size: 24px; color: var(--primary);"></i>
            <div style="margin-top: 10px; font-weight: 600; font-size: 13px;">Loading products...</div>
        </div>
    </div>
</div>

<!-- Floating Cart Bar -->
<div class="floating-cart-bar" id="floatingCartBar" style="display: none;" onclick="openCartSheet()">
    <div class="cart-bar-left">
        <div class="cart-badge-count" id="cartItemBadge">0</div>
        <div>
            <div style="font-size: 10.5px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Cart Total</div>
            <div class="cart-bar-total">LKR <span id="cartBarTotalAmount">0.00</span></div>
        </div>
    </div>
    <div class="cart-bar-right">
        <span>Review Cart</span>
        <i class="fa-solid fa-chevron-up"></i>
    </div>
</div>

<!-- Cart Review Bottom Sheet -->
<div class="modal-backdrop" id="cartReviewModal">
    <div class="modal-sheet" style="max-height: 90vh;">
        <div class="sheet-handle"></div>
        <div class="sheet-header">
            <div class="sheet-title">Current Cart (<span id="cartCountTitle">0</span>)</div>
            <button class="sheet-close" onclick="closeCartSheet()">&times;</button>
        </div>
        <div class="sheet-body">
            <!-- Line Items List -->
            <div id="cartLineItemsContainer" style="margin-bottom: 16px;"></div>

            <!-- Discount & Customer -->
            <div style="background: var(--slate-50); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 12px; margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <span style="font-size: 12px; font-weight: 700; color: var(--slate-700);">Customer:</span>
                    <span style="font-size: 12px; font-weight: 800; color: var(--primary);">Walk-in Customer</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 12px; font-weight: 700; color: var(--slate-700);">Bill Discount (LKR):</span>
                    <input type="number" id="cartDiscountInput" step="0.01" min="0" placeholder="0.00" style="width: 100px; height: 32px; padding: 0 8px; border-radius: 6px; border: 1px solid var(--border); font-size: 12.5px; font-weight: 700; text-align: right;" onchange="updateCartTotals()">
                </div>
            </div>

            <!-- Summary Totals -->
            <div style="border-top: 1px dashed var(--border); padding-top: 12px; margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">
                    <span>Subtotal:</span>
                    <span>LKR <span id="cartSubtotalText">0.00</span></span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 13px; color: var(--danger); margin-bottom: 6px;">
                    <span>Discount:</span>
                    <span>- LKR <span id="cartDiscountText">0.00</span></span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 16px; font-weight: 900; color: var(--slate-900);">
                    <span>Payable Total:</span>
                    <span>LKR <span id="cartPayableText">0.00</span></span>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn-secondary" style="flex: 1;" onclick="clearCart()">
                    <i class="fa-solid fa-trash-can"></i> Clear
                </button>
                <button type="button" class="btn-primary" style="flex: 2;" onclick="openPaymentSheet()">
                    Proceed to Pay <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Lot Selection Bottom Sheet -->
<div class="modal-backdrop" id="lotSelectModal">
    <div class="modal-sheet">
        <div class="sheet-handle"></div>
        <div class="sheet-header">
            <div class="sheet-title" id="lotSelectProdTitle">Select Lot</div>
            <button class="sheet-close" onclick="closeLotModal()">&times;</button>
        </div>
        <div class="sheet-body" id="lotSelectContainer"></div>
    </div>
</div>

<!-- Payment Settlement Bottom Sheet -->
<div class="modal-backdrop" id="paymentModal">
    <div class="modal-sheet" style="max-height: 92vh;">
        <div class="sheet-handle"></div>
        <div class="sheet-header">
            <div class="sheet-title">Payment Settlement</div>
            <button class="sheet-close" onclick="closePaymentSheet()">&times;</button>
        </div>
        <div class="sheet-body">
            <!-- Payable Header -->
            <div style="text-align: center; padding: 14px; background: var(--slate-900); color: #fff; border-radius: var(--radius-md); margin-bottom: 16px;">
                <div style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700;">Remaining Balance</div>
                <div style="font-size: 24px; font-weight: 900; margin-top: 2px;">LKR <span id="payDueAmountText">0.00</span></div>
            </div>

            <!-- Payment Methods Grid -->
            <div style="font-size: 12px; font-weight: 700; color: var(--slate-700); margin-bottom: 8px;">Select Payment Method:</div>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin-bottom: 16px;">
                <button type="button" class="btn-secondary active-method" id="payMethod_cash" onclick="selectPayMethod('Cash in Hand', this)">
                    <i class="fa-solid fa-money-bill-wave" style="color: var(--success);"></i> Cash
                </button>
                <button type="button" class="btn-secondary" id="payMethod_bank" onclick="selectPayMethod('Bank Transfer', this)">
                    <i class="fa-solid fa-building-columns" style="color: var(--primary);"></i> Bank
                </button>
                <button type="button" class="btn-secondary" id="payMethod_card" onclick="selectPayMethod('Card', this)">
                    <i class="fa-solid fa-credit-card" style="color: var(--warning);"></i> Card
                </button>
                <button type="button" class="btn-secondary" id="payMethod_credit" onclick="selectPayMethod('Customer Credit', this)">
                    <i class="fa-solid fa-handshake" style="color: #6366f1;"></i> Credit
                </button>
            </div>

            <!-- Paid Amount Input & Quick Shortcuts -->
            <div style="margin-bottom: 18px;">
                <label style="font-size: 12px; font-weight: 700; color: var(--slate-700); display: block; margin-bottom: 6px;">
                    Tendered / Paid Amount (LKR):
                </label>
                <input type="number" id="payTenderedInput" step="0.01" style="width: 100%; height: 46px; font-size: 18px; font-weight: 800; padding: 0 14px; border-radius: var(--radius-md); border: 2px solid var(--primary); outline: none; margin-bottom: 8px;" oninput="updateChangeCalculation()">
                
                <div style="display: flex; gap: 6px; overflow-x: auto;">
                    <button type="button" class="btn-secondary" style="height: 32px; padding: 0 10px; font-size: 11.5px;" onclick="setExactAmount()">Exact</button>
                    <button type="button" class="btn-secondary" style="height: 32px; padding: 0 10px; font-size: 11.5px;" onclick="addQuickCash(500)">+500</button>
                    <button type="button" class="btn-secondary" style="height: 32px; padding: 0 10px; font-size: 11.5px;" onclick="addQuickCash(1000)">+1,000</button>
                    <button type="button" class="btn-secondary" style="height: 32px; padding: 0 10px; font-size: 11.5px;" onclick="addQuickCash(5000)">+5,000</button>
                </div>
            </div>

            <!-- Change Preview -->
            <div id="payChangeRow" style="display: flex; justify-content: space-between; padding: 10px 14px; background: var(--success-bg); border-radius: var(--radius-md); margin-bottom: 18px;">
                <span style="font-size: 13px; font-weight: 700; color: var(--success);">Change to Return:</span>
                <span style="font-size: 15px; font-weight: 900; color: var(--success);">LKR <span id="payChangeAmountText">0.00</span></span>
            </div>

            <button type="button" class="btn-primary" id="btnFinalizeSale" style="width: 100%; height: 48px; font-size: 15px;" onclick="submitFinalizeSale()">
                <i class="fa-solid fa-circle-check"></i> Finalize Sale
            </button>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal-backdrop" id="receiptModal">
    <div class="modal-sheet">
        <div class="sheet-handle"></div>
        <div class="sheet-header">
            <div class="sheet-title">Sale Complete!</div>
        </div>
        <div class="sheet-body" style="text-align: center; padding: 10px 0 20px;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--success-bg); color: var(--success); display: flex; align-items: center; justify-content: center; font-size: 26px; margin: 0 auto 12px;">
                <i class="fa-solid fa-check"></i>
            </div>
            <div style="font-size: 17px; font-weight: 800; color: var(--slate-900);">Payment Successful</div>
            <div style="font-size: 13px; color: var(--slate-500); margin-top: 2px;">Invoice: <strong id="recSaleNumberText">-</strong></div>
            <div style="font-size: 14px; color: var(--slate-700); margin-top: 8px;">
                Total Paid: <strong>LKR <span id="recTotalPaidText">0.00</span></strong>
            </div>
            <div id="recChangeReturnBox" style="font-size: 14px; font-weight: 800; color: var(--success); margin-top: 4px;">
                Change: LKR <span id="recChangeText">0.00</span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 24px;">
                <a href="#" id="recPrintBtn" target="_blank" class="btn-primary" style="text-decoration: none;">
                    <i class="fa-solid fa-print"></i> Print Receipt
                </a>
                <a href="#" id="recWhatsappBtn" target="_blank" class="btn-success" style="text-decoration: none;">
                    <i class="fa-brands fa-whatsapp"></i> Share WhatsApp
                </a>
                <button type="button" class="btn-secondary" onclick="resetSaleScreen()">
                    <i class="fa-solid fa-plus"></i> New Sale
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let cart = [];
    let allProducts = [];
    let currentCategoryId = 0;
    let selectedPayMethod = 'Cash in Hand';
    let currentSearchQuery = '';

    document.addEventListener('DOMContentLoaded', () => {
        loadCategories();
        loadProducts();

        // Silent background sync for real-time stock and catalog changes
        window.addEventListener('curtiss:sync', (e) => {
            if (!currentSearchQuery) {
                loadProducts('', currentCategoryId);
            }
        });
    });

    // ── Products & Search ──
    async function loadCategories() {
        const res = await CurtissMobile.request('get_categories', {}, 'GET');
        if (res.success && res.categories) {
            const container = document.getElementById('posCategoryPills');
            res.categories.forEach(c => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cat-pill';
                btn.textContent = c.name;
                btn.onclick = () => filterByCategory(c.id, btn);
                container.appendChild(btn);
            });
        }
    }

    async function loadProducts(query = '', catId = 0) {
        const res = await CurtissMobile.request('search_products', { q: query, category_id: catId }, 'GET');
        const container = document.getElementById('posProductList');
        if (!res.success || !res.products || res.products.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 40px 10px; color: #94a3b8;">
                    <i class="fa-solid fa-box-open" style="font-size: 32px; margin-bottom: 8px;"></i>
                    <div style="font-weight: 600; font-size: 13.5px;">No matching products found</div>
                </div>
            `;
            return;
        }

        allProducts = res.products;
        container.innerHTML = res.products.map(p => {
            const stock = parseFloat(p.total_stock || 0);
            let stockClass = 'out-stock';
            let stockLabel = 'Out of Stock';
            if (stock > 5) {
                stockClass = 'in-stock';
                stockLabel = `${stock} in stock`;
            } else if (stock > 0) {
                stockClass = 'low-stock';
                stockLabel = `Low: ${stock}`;
            }

            const priceFormatted = CurtissMobile.formatMoney(p.min_price);

            return `
                <div class="mobile-card" onclick="handleProductTap(${p.id})">
                    <div class="prod-card-row">
                        <div class="prod-card-info">
                            <div class="prod-card-name">${CurtissMobile.escapeHtml(p.name)}</div>
                            <div class="prod-card-meta">
                                <span>${CurtissMobile.escapeHtml(p.barcode || p.sku || 'No Code')}</span>
                                <span>•</span>
                                <span class="stock-tag ${stockClass}">${stockLabel}</span>
                            </div>
                            <div class="prod-card-price">LKR ${priceFormatted}</div>
                        </div>
                        <button type="button" class="btn-add-cart" onclick="event.stopPropagation(); handleProductTap(${p.id});">
                            <i class="fa-solid fa-plus"></i> Add
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }

    let searchDebounceTimer = null;
    function handleSearchInput(val) {
        currentSearchQuery = (val || '').trim();
        document.getElementById('posSearchClearBtn').style.display = currentSearchQuery ? 'block' : 'none';
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            loadProducts(currentSearchQuery, currentCategoryId);
        }, 300);
    }

    function clearSearch() {
        const inp = document.getElementById('posProductSearchInput');
        inp.value = '';
        currentSearchQuery = '';
        document.getElementById('posSearchClearBtn').style.display = 'none';
        loadProducts('', currentCategoryId);
    }

    function filterByCategory(catId, btnEl) {
        currentCategoryId = catId;
        document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');
        loadProducts(currentSearchQuery, currentCategoryId);
    }

    // Camera Scan Trigger
    function startCameraBarcodeScan() {
        curtissScanner.open(async (scannedBarcode) => {
            const cleanCode = (scannedBarcode || '').trim();
            CurtissMobile.toast('Scanned: ' + cleanCode, 'info');
            document.getElementById('posProductSearchInput').value = cleanCode;
            currentSearchQuery = cleanCode;
            document.getElementById('posSearchClearBtn').style.display = 'block';

            // Auto-fetch lots by barcode with intelligent fallback
            CurtissMobile.showLoading('Finding product...');
            let res = await CurtissMobile.request('get_product_lots', { barcode: cleanCode }, 'GET');
            if (!res.success || !res.product) {
                const searchRes = await CurtissMobile.request('search_products', { q: cleanCode, limit: 5 }, 'GET');
                if (searchRes.success && searchRes.products && searchRes.products.length > 0) {
                    res = await CurtissMobile.request('get_product_lots', { product_id: searchRes.products[0].id }, 'GET');
                }
            }
            CurtissMobile.hideLoading();

            if (res.success && res.product) {
                if (res.lots && res.lots.length === 1) {
                    addToCart(res.product, res.lots[0]);
                } else if (res.lots && res.lots.length > 1) {
                    showLotSelectionModal(res.product, res.lots);
                } else {
                    CurtissMobile.toast('Product has no active lots with stock.', 'warning');
                }
            } else {
                CurtissMobile.toast('No product matched barcode: ' + cleanCode, 'error');
                loadProducts(cleanCode, 0);
            }
        });
    }

    // Handle product tap
    async function handleProductTap(productId) {
        CurtissMobile.showLoading('Checking stock lots...');
        const res = await CurtissMobile.request('get_product_lots', { product_id: productId }, 'GET');
        CurtissMobile.hideLoading();

        if (!res.success || !res.lots || res.lots.length === 0) {
            CurtissMobile.toast('No stock available for this product.', 'warning');
            return;
        }

        // Filter lots with available stock
        const availableLots = res.lots.filter(l => parseFloat(l.quantity) > 0);
        if (availableLots.length === 0) {
            CurtissMobile.toast('All stock lots are empty.', 'warning');
            return;
        }

        if (availableLots.length === 1) {
            addToCart(res.product, availableLots[0]);
        } else {
            showLotSelectionModal(res.product, availableLots);
        }
    }

    function showLotSelectionModal(product, lots) {
        document.getElementById('lotSelectProdTitle').textContent = product.name;
        const container = document.getElementById('lotSelectContainer');
        container.innerHTML = lots.map(l => {
            const stock = parseFloat(l.quantity);
            const price = CurtissMobile.formatMoney(l.selling_price);
            return `
                <div class="lot-card-selectable" onclick="addToCartFromLot(${product.id}, ${l.id})">
                    <div class="lot-card-header">
                        <span class="lot-badge">Lot: ${CurtissMobile.escapeHtml(l.lot_number)}</span>
                        <span class="lot-stock-val">${stock} Available</span>
                    </div>
                    <div class="lot-pricing-row">
                        <span>Price: <strong>LKR ${price}</strong></span>
                        <span>Exp: ${CurtissMobile.escapeHtml(l.expiry_date || 'N/A')}</span>
                    </div>
                </div>
            `;
        }).join('');

        // Store temp reference
        window._tempProduct = product;
        window._tempLots = lots;
        document.getElementById('lotSelectModal').classList.add('active');
    }

    function addToCartFromLot(productId, lotId) {
        const prod = window._tempProduct;
        const lot = (window._tempLots || []).find(l => l.id == lotId);
        closeLotModal();
        if (prod && lot) {
            addToCart(prod, lot);
        }
    }

    function closeLotModal() {
        document.getElementById('lotSelectModal').classList.remove('active');
    }

    // ── Cart State Management ──
    function addToCart(product, lot) {
        const existingIndex = cart.findIndex(c => c.product_id == product.id && c.lot_id == lot.id);
        const maxStock = parseFloat(lot.quantity || 0);

        if (existingIndex > -1) {
            if (cart[existingIndex].quantity + 1 > maxStock) {
                CurtissMobile.toast(`Cannot exceed available lot stock (${maxStock})`, 'warning');
                return;
            }
            cart[existingIndex].quantity += 1;
        } else {
            cart.push({
                product_id: product.id,
                lot_id: lot.id,
                lot_number: lot.lot_number,
                name: product.name,
                barcode: product.barcode,
                unit_price: parseFloat(lot.selling_price || product.unit_price || 0),
                quantity: 1,
                max_stock: maxStock,
                discount: 0
            });
        }

        CurtissMobile.toast(`Added "${product.name}"`, 'success', 1500);
        updateCartTotals();
    }

    function updateCartItemQty(index, delta) {
        if (!cart[index]) return;
        const newQty = cart[index].quantity + delta;
        if (newQty <= 0) {
            cart.splice(index, 1);
        } else if (newQty > cart[index].max_stock) {
            CurtissMobile.toast(`Cannot exceed available lot stock (${cart[index].max_stock})`, 'warning');
            return;
        } else {
            cart[index].quantity = newQty;
        }
        updateCartTotals();
        renderCartSheetItems();
    }

    function updateCartTotals() {
        let subtotal = 0;
        let totalItems = 0;

        cart.forEach(item => {
            subtotal += (item.unit_price * item.quantity);
            totalItems += item.quantity;
        });

        const discountInput = parseFloat(document.getElementById('cartDiscountInput').value || 0);
        const payable = Math.max(0, subtotal - discountInput);

        // Update Floating Cart Bar
        const bar = document.getElementById('floatingCartBar');
        if (cart.length > 0) {
            bar.style.display = 'flex';
            document.getElementById('cartItemBadge').textContent = totalItems;
            document.getElementById('cartBarTotalAmount').textContent = CurtissMobile.formatMoney(payable);
        } else {
            bar.style.display = 'none';
            closeCartSheet();
        }

        // Update Review Sheet
        document.getElementById('cartCountTitle').textContent = totalItems;
        document.getElementById('cartSubtotalText').textContent = CurtissMobile.formatMoney(subtotal);
        document.getElementById('cartDiscountText').textContent = CurtissMobile.formatMoney(discountInput);
        document.getElementById('cartPayableText').textContent = CurtissMobile.formatMoney(payable);
        document.getElementById('payDueAmountText').textContent = CurtissMobile.formatMoney(payable);

        updateChangeCalculation();
    }

    function openCartSheet() {
        renderCartSheetItems();
        document.getElementById('cartReviewModal').classList.add('active');
    }

    function closeCartSheet() {
        document.getElementById('cartReviewModal').classList.remove('active');
    }

    function renderCartSheetItems() {
        const container = document.getElementById('cartLineItemsContainer');
        if (cart.length === 0) {
            container.innerHTML = '<div style="text-align: center; color: #94a3b8; padding: 20px;">Cart is empty</div>';
            return;
        }

        container.innerHTML = cart.map((item, idx) => {
            const lineTotal = CurtissMobile.formatMoney(item.unit_price * item.quantity);
            return `
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border);">
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-weight: 700; font-size: 13px; color: var(--slate-900); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${CurtissMobile.escapeHtml(item.name)}</div>
                        <div style="font-size: 11px; color: var(--slate-500);">LKR ${CurtissMobile.formatMoney(item.unit_price)} • Lot: ${CurtissMobile.escapeHtml(item.lot_number)}</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" style="width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--border); background: var(--slate-100); font-weight: 800;" onclick="updateCartItemQty(${idx}, -1)">-</button>
                        <span style="font-weight: 800; font-size: 13px; min-width: 18px; text-align: center;">${item.quantity}</span>
                        <button type="button" style="width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--border); background: var(--slate-100); font-weight: 800;" onclick="updateCartItemQty(${idx}, 1)">+</button>
                        <div style="font-weight: 800; font-size: 13px; color: var(--slate-900); min-width: 70px; text-align: right;">LKR ${lineTotal}</div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function clearCart() {
        CurtissMobile.confirm('Clear Cart', 'Remove all items from current cart?', () => {
            cart = [];
            document.getElementById('cartDiscountInput').value = '';
            updateCartTotals();
        }, 'Clear All', 'btn-danger');
    }

    // ── Payment Settlement ──
    function openPaymentSheet() {
        closeCartSheet();
        const subtotal = cart.reduce((acc, i) => acc + (i.unit_price * i.quantity), 0);
        const discount = parseFloat(document.getElementById('cartDiscountInput').value || 0);
        const payable = Math.max(0, subtotal - discount);

        document.getElementById('payDueAmountText').textContent = CurtissMobile.formatMoney(payable);
        document.getElementById('payTenderedInput').value = payable.toFixed(2);
        updateChangeCalculation();

        document.getElementById('paymentModal').classList.add('active');
    }

    function closePaymentSheet() {
        document.getElementById('paymentModal').classList.remove('active');
    }

    function selectPayMethod(method, btnEl) {
        selectedPayMethod = method;
        document.querySelectorAll('#paymentModal .btn-secondary').forEach(b => b.style.borderColor = 'var(--border)');
        if (btnEl) btnEl.style.borderColor = 'var(--primary)';
    }

    function setExactAmount() {
        const subtotal = cart.reduce((acc, i) => acc + (i.unit_price * i.quantity), 0);
        const discount = parseFloat(document.getElementById('cartDiscountInput').value || 0);
        const payable = Math.max(0, subtotal - discount);
        document.getElementById('payTenderedInput').value = payable.toFixed(2);
        updateChangeCalculation();
    }

    function addQuickCash(amount) {
        const current = parseFloat(document.getElementById('payTenderedInput').value || 0);
        document.getElementById('payTenderedInput').value = (current + amount).toFixed(2);
        updateChangeCalculation();
    }

    function updateChangeCalculation() {
        const subtotal = cart.reduce((acc, i) => acc + (i.unit_price * i.quantity), 0);
        const discount = parseFloat(document.getElementById('cartDiscountInput').value || 0);
        const payable = Math.max(0, subtotal - discount);

        const tendered = parseFloat(document.getElementById('payTenderedInput').value || 0);
        const change = Math.max(0, tendered - payable);

        document.getElementById('payChangeAmountText').textContent = CurtissMobile.formatMoney(change);
    }

    async function submitFinalizeSale() {
        if (cart.length === 0) {
            CurtissMobile.toast('Cart is empty', 'warning');
            return;
        }

        const subtotal = cart.reduce((acc, i) => acc + (i.unit_price * i.quantity), 0);
        const discount = parseFloat(document.getElementById('cartDiscountInput').value || 0);
        const payable = Math.max(0, subtotal - discount);
        const paidAmount = parseFloat(document.getElementById('payTenderedInput').value || 0);

        if (paidAmount < payable && selectedPayMethod !== 'Customer Credit') {
            CurtissMobile.toast('Tendered amount is less than total payable.', 'error');
            return;
        }

        const btn = document.getElementById('btnFinalizeSale');
        btn.disabled = true;
        CurtissMobile.showLoading('Finalizing transaction...');

        const payload = {
            customer_id: 1, // Walk-in
            items: cart.map(i => ({
                product_id: i.product_id,
                lot_id: i.lot_id,
                quantity: i.quantity,
                unit_price: i.unit_price,
                discount: 0
            })),
            discount_amount: discount,
            payment_method: selectedPayMethod,
            paid_amount: paidAmount
        };

        const res = await CurtissMobile.request('checkout_sale', payload);
        CurtissMobile.hideLoading();
        btn.disabled = false;

        if (res.success) {
            closePaymentSheet();
            showReceiptSuccess(res, paidAmount, payable);
        } else {
            CurtissMobile.toast(res.message || 'Sale checkout failed.', 'error');
        }
    }

    function showReceiptSuccess(saleRes, paid, payable) {
        document.getElementById('recSaleNumberText').textContent = saleRes.sale_number || saleRes.sale_id;
        document.getElementById('recTotalPaidText').textContent = CurtissMobile.formatMoney(payable);
        
        const change = Math.max(0, paid - payable);
        document.getElementById('recChangeText').textContent = CurtissMobile.formatMoney(change);
        document.getElementById('recChangeReturnBox').style.display = change > 0 ? 'block' : 'none';

        if (saleRes.receipt_url) {
            document.getElementById('recPrintBtn').href = saleRes.receipt_url;
        }
        if (saleRes.whatsapp_url) {
            document.getElementById('recWhatsappBtn').href = saleRes.whatsapp_url;
        }

        document.getElementById('receiptModal').classList.add('active');
    }

    function resetSaleScreen() {
        document.getElementById('receiptModal').classList.remove('active');
        cart = [];
        document.getElementById('cartDiscountInput').value = '';
        updateCartTotals();
        loadProducts(currentSearchQuery, currentCategoryId);
    }
</script>

<?php require_once __DIR__ . '/nav.php'; ?>

