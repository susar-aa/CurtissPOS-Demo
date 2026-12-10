<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($businessName) ?> - Modern POS Billing Terminal</title>
    <?php
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $posDir = preg_replace('/\/[^\/]+\.php$/', '', $scriptName);
    if (!str_ends_with($posDir, '/')) {
        $posDir .= '/';
    }
    $baseUrl = $protocol . $host . $posDir;
    $companyLogo = $companyLogo ?? Settings::get('company_logo', '');
    ?>
    <base href="<?= htmlspecialchars($baseUrl) ?>">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/css/pos_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --pos-bg: #f8fafc;
            --pos-card-bg: rgba(255, 255, 255, 0.94);
            --pos-border: #e2e8f0;
            --pos-border-subtle: #f1f5f9;
            --pos-text: #0f172a;
            --pos-text-muted: #64748b;
            --pos-primary: #0f172a;
            --pos-primary-hover: #1e293b;
            --pos-primary-light: #f1f5f9;
            --pos-success: #16a34a;
            --pos-success-hover: #15803d;
            --pos-warning: #d97706;
            --pos-danger: #dc2626;
            --pos-accent: #0f172a;
        }

        *, *::before, *::after { 
            box-sizing: border-box; 
            margin: 0; 
            padding: 0; 
            transition-duration: 0s !important;
            animation-duration: 0.001s !important;
        }
        .fa-spin {
            animation: fa-spin 1s infinite linear !important;
        }
        button, a, input, select, .btn-qty, .btn-pos-pay-hero, .pos-side-btn, .cust-item-card, .lot-card {
            touch-action: manipulation;
        }
        body, html { 
            height: 100%; 
            width: 100%; 
            font-family: 'SF Pro Display', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--pos-bg);
            color: var(--pos-text);
            overflow: hidden;
            -webkit-font-smoothing: antialiased;
            font-variant-numeric: tabular-nums;
        }

        .pos-container {
            display: flex;
            flex-direction: column;
            height: 100vh;
            width: 100vw;
            background-color: #f8fafc;
        }

        /* ── Top Header - Sleek Obsidian Enterprise Theme ── */
        .pos-header {
            background: #090d16;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding: 0 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 54px;
            min-height: 54px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
            z-index: 20;
            color: #ffffff;
        }

        .header-brand-lockup {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-curtiss-logo {
            height: 24px;
            width: auto;
            object-fit: contain;
            display: block;
            vertical-align: middle;
        }

        .header-collab-x {
            color: #475569;
            font-size: 0.8rem;
            font-weight: 800;
            line-height: 1;
            user-select: none;
            opacity: 0.65;
        }

        .header-company-logo {
            height: 28px;
            max-width: 160px;
            width: auto;
            object-fit: contain;
            display: block;
            vertical-align: middle;
        }

        .header-company-name {
            font-family: 'Outfit', -apple-system, sans-serif;
            font-size: 1.05rem;
            font-weight: 800;
            color: #f8fafc;
            letter-spacing: -0.01em;
        }

        .pos-info-bar {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.82rem;
        }

        .header-divider {
            width: 1px;
            height: 18px;
            background: rgba(255, 255, 255, 0.12);
            margin: 0 2px;
        }
            50% { opacity: 0.3; transform: scale(0.85); }
            100% { opacity: 1; transform: scale(1); }
        }

        .header-ghost-btn {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            cursor: pointer;
            padding: 5px 8px;
            border-radius: 6px;
            transition: all 0.15s ease;
        }

        .header-ghost-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
        }

        .header-pending-pill {
            background: #f59e0b;
            color: #ffffff;
            border-radius: 10px;
            padding: 0.05rem 0.4rem;
            font-size: 0.7rem;
            font-weight: 800;
        }

        .header-returns-btn {
            background: rgba(244, 63, 94, 0.12);
            border: 1px solid rgba(244, 63, 94, 0.28);
            color: #fda4af;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            cursor: pointer;
            padding: 4px 9px;
            border-radius: 6px;
            transition: all 0.15s ease;
        }

        .header-returns-btn:hover {
            background: rgba(244, 63, 94, 0.22);
            color: #ffffff;
            border-color: rgba(244, 63, 94, 0.45);
        }

        .header-shortcut-key {
            background: rgba(0, 0, 0, 0.35);
            border: 1px solid rgba(244, 63, 94, 0.3);
            color: #fecdd3;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 1px 5px;
            border-radius: 4px;
            font-family: monospace;
        }

        .header-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.8rem;
            color: #94a3b8;
            font-weight: 600;
            padding: 4px 6px;
            border-radius: 6px;
            user-select: none;
        }

        .header-meta-item span {
            color: #e2e8f0;
            font-weight: 700;
        }

        .header-meta-item i {
            color: #64748b;
            font-size: 0.82rem;
        }

        .header-clock {
            font-family: 'JetBrains Mono', 'SF Mono', monospace;
            font-size: 0.78rem;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 0.02em;
            padding: 0 4px;
        }

        .header-exit-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #cbd5e1;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            padding: 5px 11px;
            border-radius: 6px;
            transition: all 0.15s ease;
        }

        .header-exit-btn:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
        }

        /* ── POS Workspace Layout ── */
        .pos-body {
            display: flex;
            flex: 1;
            overflow: hidden;
            position: relative;
        }

        /* ── POS Quick Action Left Sidebar ── */
        .pos-sidebar {
            width: 88px;
            min-width: 88px;
            max-width: 88px;
            background: #ffffff;
            border-right: 1px solid var(--pos-border);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 0.75rem 0.5rem;
            gap: 0.65rem;
            z-index: 105;
            flex-shrink: 0;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.02);
        }

        .pos-sidebar-actions {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.65rem;
            width: 100%;
        }

        .pos-side-btn {
            width: 72px;
            height: 72px;
            border-radius: 14px;
            border: 1.5px solid transparent;
            background: #ffffff;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 5px 3px;
            transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            user-select: none;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            font-family: inherit;
            position: relative;
        }

        .pos-side-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.09);
        }

        .pos-side-btn:active {
            transform: translateY(0);
        }

        .pos-side-icon-box {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            transition: all 0.18s ease;
        }

        .pos-side-label {
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: -0.01em;
            text-align: center;
            line-height: 1.12;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .pos-side-label small {
            font-size: 8.5px;
            font-weight: 700;
            opacity: 0.85;
            margin-top: 1px;
            font-family: monospace;
        }

        /* Side Button 0: Returns & Exchanges (F1) - Emerald Teal Luxury */
        .btn-side-returns {
            background: linear-gradient(145deg, #f0fdf4, #dcfce7);
            border-color: #bbf7d0;
            color: #166534;
        }
        .btn-side-returns .pos-side-icon-box {
            background: rgba(22, 163, 74, 0.18);
            color: #16a34a;
        }
        .btn-side-returns:hover {
            background: #bbf7d0;
            border-color: #16a34a;
            box-shadow: 0 8px 18px rgba(22, 163, 74, 0.28);
        }

        /* Side Button: Redeem Return Note / Credit Note - Royal Indigo Luxury */
        .btn-side-redeem-credit {
            background: linear-gradient(145deg, #eef2ff, #e0e7ff);
            border-color: #c7d2fe;
            color: #3730a3;
        }
        .btn-side-redeem-credit .pos-side-icon-box {
            background: rgba(79, 70, 229, 0.18);
            color: #4f46e5;
        }
        .btn-side-redeem-credit:hover {
            background: #c7d2fe;
            border-color: #4f46e5;
            box-shadow: 0 8px 18px rgba(79, 70, 229, 0.28);
        }

        /* Side Button: Customer Credit Outstanding & Collections - Azure Cyan Luxury */
        .btn-side-credit-collect {
            background: linear-gradient(145deg, #f0fdfa, #ccfbf1);
            border-color: #99f6e4;
            color: #0f766e;
        }
        .btn-side-credit-collect .pos-side-icon-box {
            background: rgba(13, 148, 136, 0.18);
            color: #0d9488;
        }
        .btn-side-credit-collect:hover {
            background: #99f6e4;
            border-color: #0d9488;
            box-shadow: 0 8px 18px rgba(13, 148, 136, 0.28);
        }

        /* Side Button: Issue Gift Card - Royal Amethyst / Purple Luxury */
        .btn-side-giftcard {
            background: linear-gradient(145deg, #fbf7ff, #f3e8ff);
            border-color: #e9d5ff;
            color: #6b21a8;
        }
        .btn-side-giftcard .pos-side-icon-box {
            background: rgba(147, 51, 234, 0.18);
            color: #9333ea;
        }
        .btn-side-giftcard:hover {
            background: #e9d5ff;
            border-color: #9333ea;
            box-shadow: 0 8px 18px rgba(147, 51, 234, 0.28);
        }

        /* Side Button 1: Hold Invoice (F6) - Warm Amber Gold */
        .btn-side-hold {
            background: linear-gradient(145deg, #fffdf5, #fef3c7);
            border-color: #fde68a;
            color: #92400e;
        }
        .btn-side-hold .pos-side-icon-box {
            background: rgba(245, 158, 11, 0.18);
            color: #d97706;
        }
        .btn-side-hold:hover {
            background: #fde68a;
            border-color: #f59e0b;
            box-shadow: 0 8px 18px rgba(245, 158, 11, 0.28);
        }

        /* Side Button 2: Held List (F7) - Royal Indigo / Purple */
        .btn-side-held-list {
            background: linear-gradient(145deg, #faf5ff, #ede9fe);
            border-color: #ddd6fe;
            color: #5b21b6;
        }
        .btn-side-held-list .pos-side-icon-box {
            background: rgba(124, 58, 237, 0.18);
            color: #7c3aed;
        }
        .btn-side-held-list:hover {
            background: #ddd6fe;
            border-color: #7c3aed;
            box-shadow: 0 8px 18px rgba(124, 58, 237, 0.28);
        }

        /* Side Button: Sales History - Ocean Blue Luxury */
        .btn-side-history {
            background: linear-gradient(145deg, #f0f9ff, #e0f2fe);
            border-color: #bae6fd;
            color: #0369a1;
        }
        .btn-side-history .pos-side-icon-box {
            background: rgba(2, 132, 199, 0.18);
            color: #0284c7;
        }
        .btn-side-history:hover {
            background: #bae6fd;
            border-color: #0284c7;
            box-shadow: 0 8px 18px rgba(2, 132, 199, 0.28);
        }

        /* Sales History Modal & Table Styles */
        .hist-preset-btn {
            height: 32px;
            padding: 0 14px;
            border-radius: 999px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .hist-preset-btn:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }
        .hist-preset-btn.active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.2);
        }
        .sales-hist-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.65); }
        .sales-hist-table tbody tr:nth-child(odd)  { background: #ffffff; }
        .sales-hist-table tbody tr:hover            { background: #f1f5f9 !important; }
        .sales-hist-table tbody tr { height: 48px; min-height: 48px; cursor: pointer; }
        .sales-hist-table tbody td { height: 48px; padding: 0 14px; font-size: 12.5px; color: #1e293b; vertical-align: middle; box-sizing: border-box; }
        .btn-hist-print {
            height: 30px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1.5px solid #86efac;
            background: #f0fdf4;
            color: #166534;
            font-size: 0.78rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
        }
        .btn-hist-print:hover {
            background: #16a34a;
            border-color: #16a34a;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(22, 163, 74, 0.25);
        }
        .btn-hist-view {
            height: 30px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
        }
        .btn-hist-view:hover {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.18);
        }

        /* Side Button 3: Clear Sale (F8) - Cool Sky Slate */
        .btn-side-clear {
            background: linear-gradient(145deg, #f0fdfa, #e0f2fe);
            border-color: #bae6fd;
            color: #0369a1;
        }
        .btn-side-clear .pos-side-icon-box {
            background: rgba(2, 132, 199, 0.18);
            color: #0284c7;
        }
        .btn-side-clear:hover {
            background: #bae6fd;
            border-color: #0284c7;
            box-shadow: 0 8px 18px rgba(2, 132, 199, 0.28);
        }

        /* Side Button 4: Cancel Sale (F9) - Coral Crimson */
        .btn-side-cancel {
            background: linear-gradient(145deg, #fff1f2, #fee2e2);
            border-color: #fecaca;
            color: #9f1239;
        }
        .btn-side-cancel .pos-side-icon-box {
            background: rgba(225, 29, 72, 0.18);
            color: #e11d48;
        }
        .btn-side-cancel:hover {
            background: #fecaca;
            border-color: #e11d48;
            box-shadow: 0 8px 18px rgba(225, 29, 72, 0.28);
        }

        .pos-left {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--pos-border);
            background-color: #f8fafc;
            padding: 0.75rem;
            gap: 0.75rem;
            position: relative;
            z-index: 100;
        }

        .pos-right {
            width: clamp(340px, 28vw, 410px);
            min-width: 320px;
            background-color: #f8fafc;
            display: flex;
            flex-direction: column;
            padding: 0.75rem;
            gap: 0.65rem;
            border-left: 1px solid var(--pos-border);
            z-index: 10;
            overflow-y: auto;
        }

        /* ── Search Barcode Input & Dropdown ── */
        .search-box-container {
            position: relative;
            z-index: 9999;
        }

        .search-input {
            width: 100%;
            background-color: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: var(--pos-text);
            padding: 0.85rem 1rem 0.85rem 3.2rem;
            font-size: 1.05rem;
            font-weight: 700;
            border-radius: 14px;
            outline: none;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
            transition: all 0.18s ease;
        }

        .search-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }

        .search-icon {
            position: absolute;
            left: 1.15rem;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 1.25rem;
        }

        .search-dropdown {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 16px;
            max-height: 420px;
            overflow-y: auto;
            z-index: 99999;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.15);
            display: none;
        }

        .search-item {
            padding: 0.85rem 1.15rem;
            border-bottom: 1px solid var(--pos-border-subtle);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .search-item:hover, .search-item.selected {
            background-color: #eff6ff;
            border-left: 4px solid #2563eb;
            padding-left: calc(1.15rem - 3px);
        }

        .search-item.selected {
            font-weight: 800;
        }

        /* ── Cart Container & Clean Table ── */
        .cart-container {
            flex: 1;
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--pos-border);
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
            position: relative;
            z-index: 1;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }

        .cart-table th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.07em;
            text-align: left;
            padding: 0.85rem 0.8rem;
            position: sticky;
            top: 0;
            z-index: 5;
            border-bottom: 1px solid var(--pos-border);
        }

        .cart-table td {
            padding: 0.75rem 0.8rem;
            border-bottom: 1px solid var(--pos-border-subtle);
            vertical-align: middle;
        }

        .cart-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
        .cart-table tbody tr:nth-child(odd)  { background: #ffffff; }
        .cart-table tbody tr:hover            { background: #f1f5f9 !important; }

        .held-table tbody tr:nth-child(even), .customer-table tbody tr:nth-child(even), .sales-rep-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
        .held-table tbody tr:nth-child(odd), .customer-table tbody tr:nth-child(odd), .sales-rep-table tbody tr:nth-child(odd)  { background: #ffffff; }
        .held-table tbody tr:hover, .customer-table tbody tr:hover, .sales-rep-table tbody tr:hover            { background: #f1f5f9 !important; }

        .qty-controls {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .btn-qty {
            background: #f1f5f9;
            color: #0f172a;
            border: 1.5px solid #cbd5e1;
            width: 28px;
            height: 28px;
            border-radius: 7px;
            font-weight: 800;
            font-size: 0.9rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
            user-select: none;
        }

        .btn-qty:hover { 
            background: #0f172a; 
            color: #ffffff;
            border-color: #0f172a;
        }

        .qty-input {
            width: 52px;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: #0f172a;
            text-align: center;
            padding: 0.25rem 0.3rem;
            border-radius: 7px;
            font-weight: 800;
            font-size: 0.9rem;
            font-family: 'Outfit', -apple-system, sans-serif;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .qty-input:focus {
            border-color: #0f172a;
            outline: none;
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
        }

        .cart-avail-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.72rem;
            font-weight: 700;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 1px 7px;
            border-radius: 999px;
            line-height: 1.35;
            white-space: nowrap;
            margin-top: 3px;
        }

        .cart-avail-badge .avail-dot {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #10b981;
            display: inline-block;
        }

        .price-override-input, .item-discount-input {
            width: 86px;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: #0f172a;
            font-family: 'Outfit', -apple-system, sans-serif;
            font-weight: 700;
            text-align: right;
            padding: 0.32rem 0.5rem;
            border-radius: 7px;
            font-size: 0.88rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .price-override-input:focus, .item-discount-input:focus {
            border-color: #0f172a;
            outline: none;
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
        }

        .price-override-input:disabled, .item-discount-input:disabled {
            background: #f8fafc;
            border-color: #e2e8f0;
            color: #64748b;
            cursor: not-allowed;
        }

        .lot-badge {
            background: #f1f5f9;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            font-size: 0.75rem;
            padding: 0.25rem 0.55rem;
            border-radius: 9999px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-weight: 700;
            transition: all 0.15s ease;
        }

        .lot-badge:hover {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }

        .lot-badge-inline {
            background: #f1f5f9;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            font-size: 0.72rem;
            padding: 0.18rem 0.55rem;
            border-radius: 9999px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-weight: 700;
            transition: all 0.15s ease;
        }

        .lot-badge-inline:hover {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }

        .cart-barcode-pill {
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
            font-size: 0.72rem;
            font-family: monospace;
            padding: 0.18rem 0.5rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-weight: 700;
        }

        .cart-row-idx {
            font-weight: 700;
            color: #94a3b8;
            font-size: 0.85rem;
        }

        .btn-cart-delete {
            background: #fef2f2;
            border: 1px solid #fee2e2;
            color: #ef4444;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.88rem;
            transition: all 0.15s ease;
        }

        .btn-cart-delete:hover {
            background: #ef4444;
            color: #ffffff;
            border-color: #ef4444;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.25);
        }

        /* ── Right Panel Dark Luxury Cards System ── */
        /* 1. TOP: Total Payable Card - Dark Emerald Green Luxury */
        .pos-payable-hero-card {
            background: linear-gradient(135deg, #042614 0%, #083c21 50%, #0d4a2b 100%);
            border: 1.5px solid rgba(52, 211, 153, 0.35);
            border-radius: 18px;
            padding: 1rem 1.25rem;
            box-shadow: 0 14px 30px -8px rgba(4, 38, 20, 0.6), 0 0 0 1px rgba(16, 185, 129, 0.15) inset;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            position: relative;
            overflow: hidden;
        }
        .pos-payable-hero-card::after {
            content: '';
            position: absolute;
            top: -40%;
            right: -25%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(52, 211, 153, 0.2) 0%, transparent 70%);
            pointer-events: none;
        }
        .payable-hero-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .payable-hero-badge {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #6ee7b7;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .payable-hero-badge i {
            color: #34d399;
            font-size: 0.85rem;
        }
        .payable-hero-amount {
            font-family: 'Outfit', 'SF Pro Display', sans-serif;
            font-size: 2.75rem;
            font-weight: 900;
            color: #ffffffff;
            letter-spacing: -0.025em;
            line-height: 1.1;
            text-shadow: 0 4px 25px rgba(52, 211, 153, 0.45);
            margin: 0.15rem 0;
            display: flex;
            align-items: baseline;
            gap: 0.5rem;
        }
        .payable-hero-savings {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(52, 211, 153, 0.35);
            color: #a7f3d0;
            font-size: 0.75rem;
            font-weight: 800;
            border-radius: 9999px;
            padding: 0.2rem 0.65rem;
            width: fit-content;
            margin-top: 2px;
        }

        /* 2. Total Discount Card - Dark Luxury Rose / Ruby Card */
        .pos-discount-card {
            background: linear-gradient(135deg, #1f0712 0%, #350c1e 50%, #4d102c 100%);
            border: 1.5px solid rgba(244, 63, 94, 0.35);
            border-radius: 18px;
            padding: 0.9rem 1.25rem;
            box-shadow: 0 12px 26px -6px rgba(31, 7, 18, 0.55), 0 0 0 1px rgba(244, 63, 94, 0.15) inset;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
            position: relative;
            overflow: hidden;
        }
        .pos-discount-card::after {
            content: '';
            position: absolute;
            top: -40%;
            right: -25%;
            width: 160px;
            height: 160px;
            background: radial-gradient(circle, rgba(244, 63, 94, 0.2) 0%, transparent 70%);
            pointer-events: none;
        }
        .discount-card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .discount-card-badge {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #fda4af;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .discount-card-badge i {
            color: #fb7185;
            font-size: 0.85rem;
        }
        .discount-card-pill {
            font-size: 0.68rem;
            color: #fecdd3;
            font-weight: 900;
            background: rgba(244, 63, 94, 0.22);
            border: 1px solid rgba(251, 113, 133, 0.35);
            padding: 2px 7.5px;
            border-radius: 999px;
            letter-spacing: 0.04em;
        }
        .discount-card-amount {
            font-family: 'Outfit', 'SF Pro Display', sans-serif;
            font-size: 2.15rem;
            font-weight: 900;
            color: #fb7185;
            letter-spacing: -0.02em;
            line-height: 1.15;
            text-shadow: 0 2px 18px rgba(244, 63, 94, 0.45);
            margin: 0.1rem 0 0 0;
            display: flex;
            align-items: baseline;
            gap: 0.5rem;
        }

        /* 3. Order Breakdown Card - Deep Midnight Luxury */
        .pos-breakdown-card {
            background: linear-gradient(135deg, #0b1320 0%, #111d33 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.09);
            border-radius: 16px;
            padding: 0.85rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            box-shadow: 0 8px 22px -6px rgba(0, 0, 0, 0.4);
            color: #f8fafc;
        }
        .breakdown-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 0.4rem;
            margin-bottom: 0.15rem;
        }
        .breakdown-card-header .breakdown-title {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #94a3b8;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .pos-breakdown-card .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.88rem;
            color: #cbd5e1;
        }
        .pos-breakdown-card .summary-row span:last-child {
            color: #f8fafc;
        }
        .pos-breakdown-card .item-discount-input {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #ffffff;
            border-radius: 8px;
            padding: 0.3rem 0.5rem;
        }
        .pos-breakdown-card .item-discount-input:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
            outline: none;
        }
        .pos-breakdown-card .btn-qty {
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        .pos-breakdown-card .btn-qty:hover {
            background: #3b82f6;
            color: #ffffff;
            border-color: #3b82f6;
        }

        /* 3. Customer Selection Card - Dark Blue Luxury */
        .customer-card-blue {
            background: linear-gradient(135deg, #071529 0%, #0d2344 100%);
            border: 1.5px solid rgba(56, 189, 248, 0.28);
            border-radius: 16px;
            padding: 0.75rem 0.95rem;
            box-shadow: 0 8px 22px -6px rgba(7, 21, 41, 0.5);
            cursor: pointer;
            transition: all 0.2s ease;
            color: #ffffff;
        }
        .customer-card-blue:hover {
            border-color: #38bdf8;
            box-shadow: 0 10px 25px -4px rgba(56, 189, 248, 0.35);
            transform: translateY(-1px);
        }
        .card-header-clean {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.45rem;
        }
        .card-header-clean .card-tag {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .btn-clean-action {
            border: none;
            padding: 0.28rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: all 0.15s ease;
            user-select: none;
        }
        .btn-clean-blue {
            background: rgba(56, 189, 248, 0.18);
            color: #7dd3fc !important;
            border: 1px solid rgba(56, 189, 248, 0.35);
        }
        .btn-clean-blue:hover {
            background: #0284c7;
            color: #ffffff !important;
            border-color: #0284c7;
        }
        .card-body-clean {
            display: flex;
            align-items: center;
            gap: 0.7rem;
        }
        .card-avatar-box {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .avatar-blue {
            background: rgba(56, 189, 248, 0.16);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.25);
        }
        .card-chevron-clean {
            color: #64748b;
            font-size: 0.8rem;
            transition: transform 0.15s ease;
        }
        .customer-card-blue:hover .card-chevron-clean {
            color: #38bdf8;
            transform: translateX(2px);
        }

        /* 4. Sales Rep Selection Card - Cherry Red Luxury */
        .salesrep-card-cherry {
            background: linear-gradient(135deg, #270611 0%, #400b1d 100%);
            border: 1.5px solid rgba(251, 113, 133, 0.28);
            border-radius: 16px;
            padding: 0.75rem 0.95rem;
            box-shadow: 0 8px 22px -6px rgba(39, 6, 17, 0.5);
            cursor: pointer;
            transition: all 0.2s ease;
            color: #ffffff;
        }
        .salesrep-card-cherry:hover {
            border-color: #fb7185;
            box-shadow: 0 10px 25px -4px rgba(251, 113, 133, 0.35);
            transform: translateY(-1px);
        }
        .btn-clean-cherry {
            background: rgba(251, 113, 133, 0.18);
            color: #fca5a5 !important;
            border: 1px solid rgba(251, 113, 133, 0.35);
        }
        .btn-clean-cherry:hover {
            background: #e11d48;
            color: #ffffff !important;
            border-color: #e11d48;
        }
        .avatar-cherry {
            background: rgba(251, 113, 133, 0.16);
            color: #fb7185;
            border: 1px solid rgba(251, 113, 133, 0.25);
        }
        .salesrep-card-cherry:hover .card-chevron-clean {
            color: #fb7185;
            transform: translateX(2px);
        }

        /* Fallback classes for legacy/compatibility */
        .customer-card {
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid var(--pos-border);
            border-radius: 16px;
            padding: 0.95rem;
            cursor: pointer;
        }
        .summary-card {
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid var(--pos-border);
            border-radius: 16px;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.95rem;
        }
        .summary-row-total {
            border-top: 2px dashed var(--pos-border);
            padding-top: 0.85rem;
            font-family: 'SF Pro Display', sans-serif;
            font-size: 1.85rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.02em;
        }

        .roundup-pill {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
            font-size: 0.8rem;
            padding: 0.45rem 0.85rem;
            border-radius: 9999px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.45rem;
            margin-top: 0.2rem;
            transition: all 0.18s ease;
            font-weight: 700;
        }

        .roundup-pill:hover { 
            background: #dbeafe; 
            border-color: #93c5fd; 
        }

        .action-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.65rem;
            margin-top: auto;
        }

        .btn-pos-action {
            padding: 0.85rem;
            border-radius: 12px;
            border: 1px solid transparent;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            font-size: 0.85rem;
            transition: all 0.18s ease;
            font-family: inherit;
        }

        .btn-pos-action:hover {
            transform: translateY(-1px);
        }

        .btn-pos-hold { 
            background: #f1f5f9; 
            color: #334155; 
            border-color: #cbd5e1;
        }
        .btn-pos-hold:hover { 
            background: #e2e8f0; 
            color: #0f172a; 
        }

        .btn-pos-held-list { 
            background: #f1f5f9; 
            color: #0f172a; 
            border-color: #cbd5e1;
        }
        .btn-pos-held-list:hover { 
            background: #e2e8f0; 
        }

        .btn-pos-clear { 
            background: #fef2f2; 
            color: #dc2626; 
            border-color: #fca5a5;
        }
        .btn-pos-clear:hover { 
            background: #fee2e2; 
        }

        .btn-pos-cancel { 
            background: #ffffff; 
            border: 1px solid #cbd5e1; 
            color: #475569; 
        }
        .btn-pos-cancel:hover { 
            background: #f1f5f9; 
            color: #0f172a; 
        }

        .btn-pos-pay {
            grid-column: span 2;
            background: #0f172a;
            color: #ffffff;
            padding: 1.15rem;
            font-family: 'SF Pro Display', sans-serif;
            font-size: 1.3rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            border-radius: 16px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.25);
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            transition: all 0.18s ease;
            border: none;
        }
        .btn-pos-pay:hover { 
            background: #1e293b;
            box-shadow: 0 6px 22px rgba(15, 23, 42, 0.35);
            transform: translateY(-1px);
        }

        /* ── Modern Hero Payable Amount Card ── */
        .summary-payable-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            border-radius: 14px;
            padding: 0.85rem 1.15rem;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.15);
            margin-top: 4px;
        }
        .summary-payable-hero .hero-label {
            font-size: 0.82rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #94a3b8;
        }
        .summary-payable-hero .hero-amount {
            font-family: 'Outfit', 'SF Pro Display', sans-serif;
            font-size: 1.85rem;
            font-weight: 900;
            color: #ffffffff;
            letter-spacing: -0.02em;
            text-shadow: 0 0 20px rgba(52, 211, 153, 0.25);
        }

        /* ── Modern Checkout Hero Action Button ── */
        .checkout-action-area {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .btn-pos-pay-hero {
            width: 100%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            border: none;
            border-radius: 14px;
            padding: 0.95rem 1.25rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.35);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
        }

        .btn-pos-pay-hero:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.45);
        }

        .btn-pos-pay-hero:active {
            transform: translateY(0);
        }

        .pay-hero-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .pay-hero-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .pay-hero-text {
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        .pay-hero-title {
            font-family: 'Outfit', 'SF Pro Display', sans-serif;
            font-size: 1.25rem;
            font-weight: 900;
            letter-spacing: 0.02em;
            line-height: 1.1;
        }

        .pay-hero-sub {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            opacity: 0.9;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .pay-hero-arrow {
            font-size: 1.15rem;
            opacity: 0.8;
            transition: transform 0.18s ease;
        }

        .btn-pos-pay-hero:hover .pay-hero-arrow {
            transform: translateX(4px);
            opacity: 1;
        }

        /* ── Dark Minimalist Shortcut Bar ── */
        .shortcut-bar {
            background-color: #0f172a;
            color: #94a3b8;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 0.5rem 1.25rem;
            display: flex;
            gap: 1.25rem;
            font-size: 0.78rem;
            overflow-x: auto;
            z-index: 10;
        }

        .sc-tag {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            padding: 0.15rem 0.45rem;
            border-radius: 6px;
            font-weight: 700;
            font-family: monospace;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* ── Comprehensive Responsive Screen-Fit Rules ── */
        @media (max-height: 800px) {
            .pos-header { height: 50px; min-height: 50px; padding: 0 1rem; }
            .header-curtiss-logo { height: 20px; }
            .header-company-logo { height: 24px; }
            .pos-sidebar { width: 78px; min-width: 78px; max-width: 78px; padding: 0.5rem 0.35rem; gap: 0.5rem; }
            .pos-side-btn { width: 64px; height: 64px; border-radius: 11px; }
            .pos-side-icon-box { width: 28px; height: 28px; font-size: 1rem; }
            .pos-side-label { font-size: 9.5px; }
            .pos-left { padding: 0.5rem; gap: 0.5rem; }
            .pos-right { padding: 0.5rem; gap: 0.5rem; }
            .customer-card { padding: 0.7rem; }
            .summary-card { padding: 0.75rem; gap: 0.5rem; }
            .summary-row { font-size: 0.88rem; }
            .summary-payable-hero { padding: 0.65rem 0.95rem; }
            .summary-payable-hero .hero-amount { font-size: 1.55rem; }
            .btn-pos-pay-hero { padding: 0.75rem 1rem; }
            .pay-hero-title { font-size: 1.1rem; }
            .cart-table th { padding: 0.6rem 0.7rem; }
            .cart-table td { padding: 0.5rem 0.7rem; }
            .shortcut-bar { padding: 0.35rem 1rem; font-size: 0.74rem; }
        }

        @media (max-width: 1024px) {
            .pos-sidebar { width: 78px; min-width: 78px; max-width: 78px; }
            .pos-side-btn { width: 64px; height: 64px; }
            .pos-right { width: 320px; min-width: 300px; }
            .pay-hero-sub { display: none; }
        }

        @media (max-width: 768px) {
            .pos-container { height: 100vh; overflow-y: auto; }
            .pos-header { flex-wrap: wrap; height: auto; padding: 0.65rem; gap: 0.5rem; }
            .pos-body { flex-direction: column; overflow-y: visible; flex: none; }
            .pos-sidebar {
                width: 100%;
                min-width: 100%;
                max-width: 100%;
                height: auto;
                border-right: none;
                border-bottom: 1px solid var(--pos-border);
                flex-direction: row;
                justify-content: center;
                padding: 0.65rem;
                overflow-x: auto;
            }
            .pos-sidebar-actions {
                flex-direction: row;
                justify-content: center;
                gap: 0.65rem;
                width: auto;
            }
            .pos-side-btn { width: 68px; height: 64px; }
            .pos-left { border-right: none; border-bottom: 1px solid var(--pos-border); min-height: 420px; }
            .pos-right { width: 100%; min-width: 100%; border-left: none; }
            .shortcut-bar { display: none; }
        }

        /* ── High-Performance Fast Modals & Dialogs ── */
        .pos-modal {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(15, 23, 42, 0.65);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 100000;
            opacity: 1;
            pointer-events: auto;
        }

        .pos-modal.active {
            display: flex;
        }

        .pos-modal-content {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 20px;
            width: 92%;
            max-width: 630px;
            max-height: 88vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
            color: var(--pos-text);
            transform: none !important;
            transition: none !important;
        }

        .pos-modal.active .pos-modal-content { transform: none !important; }

        .pos-modal-header {
            padding: 1.15rem 1.4rem;
            border-bottom: 1px solid var(--pos-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: 'SF Pro Display', sans-serif;
            font-weight: 800;
            font-size: 1.15rem;
            color: #0f172a;
        }

        .pos-modal-body {
            padding: 1.4rem;
            overflow-y: auto;
            flex: 1;
        }

        .pos-modal-footer {
            padding: 1rem 1.4rem;
            border-top: 1px solid var(--pos-border);
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            background: #f8fafc;
            border-bottom-left-radius: 20px;
            border-bottom-right-radius: 20px;
        }

        .lot-card {
            background: #f8fafc;
            border: 1px solid var(--pos-border);
            border-radius: 12px;
            padding: 0.9rem 1.15rem;
            margin-bottom: 0.65rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.15s ease;
        }

        .lot-card:hover, .lot-card.selected {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
        }

        /* ── Modern Modal UI: Customer & Sales Rep Selectors ── */
        .modal-shell-clean {
            max-width: 650px !important;
            padding: 0 !important;
            border-radius: 20px !important;
            overflow: hidden !important;
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.28) !important;
            border: 1px solid rgba(226, 232, 240, 0.95) !important;
        }

        .modal-header-dark {
            background: #0f172a;
            padding: 1.1rem 1.4rem;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .modal-header-icon-box {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .modal-header-icon-box.icon-customer {
            background: rgba(56, 189, 248, 0.16);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.25);
        }

        .modal-header-icon-box.icon-salesrep {
            background: rgba(251, 113, 133, 0.16);
            color: #fb7185;
            border: 1px solid rgba(251, 113, 133, 0.25);
        }

        .modal-header-title-wrap {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .modal-header-sub {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #94a3b8;
        }

        .modal-header-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1.15rem;
            font-weight: 800;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modal-sc-pill {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #f8fafc;
            padding: 1px 7px;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 800;
            font-family: monospace;
        }

        .modal-close-btn-round {
            background: rgba(255, 255, 255, 0.12);
            border: none;
            color: #f8fafc;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            transition: all 0.15s ease;
        }

        .modal-close-btn-round:hover {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
            transform: scale(1.05);
        }

        .modal-body-clean {
            padding: 1.25rem 1.4rem;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .modal-search-wrapper {
            position: relative;
            flex: 1;
        }

        .modal-search-wrapper .modal-search-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.95rem;
            pointer-events: none;
        }

        .modal-search-input {
            width: 100%;
            height: 46px;
            border-radius: 12px;
            padding: 0 14px 0 42px;
            font-size: 0.92rem;
            font-weight: 600;
            color: #0f172a;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            transition: all 0.18s ease;
            box-sizing: border-box;
            outline: none;
        }

        .modal-search-input:focus {
            border-color: #0284c7;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        .btn-modal-action-pill {
            height: 46px;
            padding: 0 18px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 0.85rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            transition: all 0.18s ease;
            border: none;
            user-select: none;
        }

        .btn-modal-walkin {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.28);
        }

        .btn-modal-walkin:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.38);
        }

        .btn-modal-direct-rep {
            background: linear-gradient(135deg, #e11d48 0%, #be123c 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(225, 29, 72, 0.28);
        }

        .btn-modal-direct-rep:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(225, 29, 72, 0.38);
        }

        /* Results List Styling */
        .modal-results-scroll {
            max-height: 390px;
            overflow-y: auto;
            padding-right: 4px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .cust-item-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 10px 14px;
            margin-bottom: 0;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: all 0.16s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            box-sizing: border-box;
        }

        .cust-item-card:hover, .cust-item-card.selected {
            border-color: #0284c7;
            background: #f0f9ff;
            box-shadow: 0 6px 18px rgba(2, 132, 199, 0.12);
            transform: translateY(-1px);
        }

        .cust-item-card.rep-card:hover, .cust-item-card.rep-card.selected {
            border-color: #e11d48;
            background: #fff1f2;
            box-shadow: 0 6px 18px rgba(225, 29, 72, 0.12);
        }

        .cust-item-card.quick-create-card {
            border: 1.5px dashed #0284c7 !important;
            background: #f0f9ff !important;
        }

        .cust-item-card.quick-create-card:hover,
        .cust-item-card.quick-create-card.selected {
            border-color: #0369a1 !important;
            background: #e0f2fe !important;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.25) !important;
            transform: translateY(-1px);
        }

        .cust-card-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
            min-width: 0;
        }

        .cust-avatar-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #f1f5f9;
            color: #475569;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
            transition: all 0.15s ease;
        }

        .cust-avatar-box.avatar-current {
            background: #dcfce7;
            color: #15803d;
            border-color: #bbf7d0;
        }

        .cust-avatar-box.avatar-loyalty {
            background: #ede9fe;
            color: #7c3aed;
            border-color: #ddd6fe;
        }

        .cust-avatar-box.avatar-rep {
            background: #ffe4e6;
            color: #e11d48;
            border-color: #fecdd3;
        }

        .cust-info-main {
            display: flex;
            flex-direction: column;
            gap: 3px;
            min-width: 0;
            flex: 1;
        }

        .cust-primary-line {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .cust-name {
            font-weight: 800;
            color: #0f172a;
            font-size: 0.98rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 290px;
        }

        .cust-code-badge {
            font-size: 0.74rem;
            font-weight: 700;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 1px 7px;
            border-radius: 6px;
            font-family: monospace;
        }

        .cust-loyalty-badge {
            font-size: 0.68rem;
            background: #f5f3ff;
            color: #7c3aed;
            border: 1px solid #ddd6fe;
            padding: 2px 8px;
            border-radius: 9999px;
            font-weight: 800;
        }

        .cust-current-badge {
            font-size: 0.68rem;
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
            padding: 2px 8px;
            border-radius: 9999px;
            font-weight: 800;
        }

        .cust-meta-line {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.78rem;
            color: #64748b;
            flex-wrap: wrap;
        }

        .cust-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .cust-meta-item strong {
            color: #334155;
            font-weight: 700;
        }

        .cust-outstanding-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 1px 7px;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 800;
        }

        .btn-customer-select {
            height: 34px;
            padding: 0 16px;
            border-radius: 9999px;
            font-weight: 800;
            font-size: 0.82rem;
            background: #f8fafc;
            color: #334155;
            border: 1.5px solid #cbd5e1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
            flex-shrink: 0;
            user-select: none;
        }

        .cust-item-card:hover .btn-customer-select,
        .cust-item-card.selected .btn-customer-select {
            background: #0284c7;
            color: #ffffff;
            border-color: #0284c7;
            box-shadow: 0 4px 10px rgba(2, 132, 199, 0.3);
        }

        .cust-item-card.rep-card:hover .btn-customer-select,
        .cust-item-card.rep-card.selected .btn-customer-select {
            background: #e11d48;
            color: #ffffff;
            border-color: #e11d48;
            box-shadow: 0 4px 10px rgba(225, 29, 72, 0.3);
        }

        .btn-customer-select.btn-customer-current {
            background: #dcfce7;
            color: #15803d;
            border-color: #86efac;
        }

        .modal-helper-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            padding: 0.65rem 1rem;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            font-size: 0.73rem;
            color: #64748b;
            font-weight: 600;
        }

        .modal-helper-bar kbd {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 1px 6px;
            color: #334155;
            font-weight: 700;
            font-size: 0.7rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        /* ── Pop-Up Payment Settlement Modal ── */
        #modal-payment.pos-modal {
            background: rgba(11, 19, 32, 0.75);
            padding: 1rem !important;
            display: none;
            align-items: center !important;
            justify-content: center !important;
        }

        #modal-payment.pos-modal.active {
            display: flex !important;
        }

        #modal-payment .pos-modal-content {
            width: 95% !important;
            max-width: 890px !important;
            max-height: 90vh !important;
            border-radius: 20px !important;
            border: 1.5px solid rgba(255, 255, 255, 0.14) !important;
            background: #f8fafc !important;
            display: flex !important;
            flex-direction: column !important;
            margin: auto !important;
            padding: 0 !important;
            box-shadow: 0 25px 70px -12px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(0, 0, 0, 0.08) !important;
            overflow: hidden !important;
            transform: none !important;
            transition: none !important;
        }

        #modal-payment.active .pos-modal-content {
            transform: none !important;
        }

        .pay-popup-header {
            background: linear-gradient(135deg, #0b1320 0%, #111d33 100%);
            border-bottom: 1.5px solid rgba(255, 255, 255, 0.08);
            padding: 0.85rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            color: #ffffff;
        }

        .pay-header-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #34d399;
            font-size: 1.2rem;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }

        .pay-badge-pill {
            background: rgba(255, 255, 255, 0.15);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 0.74rem;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 999px;
        }

        .pay-header-balance-wrap {
            text-align: right;
            padding-right: 12px;
        }

        .pay-header-balance-val {
            font-family: 'Outfit', sans-serif;
            font-size: 1.35rem;
            font-weight: 900;
            color: #34d399;
            line-height: 1.1;
            letter-spacing: -0.01em;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.4);
        }

        .btn-payment-close {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #cbd5e1;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-payment-close:hover {
            background: #ef4444;
            color: #ffffff;
            border-color: #ef4444;
            transform: scale(1.05);
        }

        .pay-popup-body {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 1rem 1.4rem;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            box-sizing: border-box;
            background: #f8fafc;
        }

        .pay-popup-footer {
            background: #ffffff;
            border-top: 1.5px solid #e2e8f0;
            padding: 0.75rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            box-shadow: 0 -4px 18px rgba(0, 0, 0, 0.04);
            z-index: 50;
        }

        /* ── Payment Methods Grid: 6 Method Cards with Dark Luxury Gradients (POS Theme) ── */
        .pm-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr) !important;
            gap: 0.6rem;
            margin-bottom: 0.25rem;
        }

        .payment-method-btn {
            padding: 0.55rem 0.25rem;
            border-radius: 14px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
            min-height: 74px;
            height: 74px;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            font-family: inherit;
            user-select: none;
            position: relative;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.25);
            border: 2px solid transparent;
            opacity: 0.62;
            filter: brightness(0.82) grayscale(0.25);
        }

        .payment-method-btn i {
            font-size: 1.45rem !important;
            color: #ffffff !important;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.5));
            transition: transform 0.18s ease;
        }

        .payment-method-btn span {
            font-size: 0.82rem !important;
            font-weight: 800 !important;
            color: #ffffff !important;
            letter-spacing: 0.02em;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.6);
        }

        .payment-method-btn .pm-badge-pill {
            position: absolute;
            top: 4px;
            right: 4px;
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff !important;
            font-size: 8px !important;
            font-weight: 900 !important;
            padding: 1px 4px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .payment-method-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.35);
            opacity: 0.95;
            filter: brightness(1.08) grayscale(0);
        }

        .payment-method-btn:hover i {
            transform: scale(1.08);
        }

        /* Dark Luxury Gradients for each method (Exact Match to POS Sidebar) */
        .payment-method-btn[data-method="Cash"] {
            background: linear-gradient(135deg, #042614 0%, #083c21 50%, #0d4a2b 100%);
            border-color: rgba(16, 185, 129, 0.35);
        }
        .payment-method-btn[data-method="Card"] {
            background: linear-gradient(135deg, #071529 0%, #0d2344 50%, #163765 100%);
            border-color: rgba(56, 189, 248, 0.35);
        }
        .payment-method-btn[data-method="Bank"] {
            background: linear-gradient(135deg, #190933 0%, #2b1354 50%, #3e1b78 100%);
            border-color: rgba(168, 85, 247, 0.35);
        }
        .payment-method-btn[data-method="Credit"] {
            background: linear-gradient(135deg, #270611 0%, #400b1d 50%, #591029 100%);
            border-color: rgba(244, 63, 94, 0.35);
        }
        .payment-method-btn[data-method="Voucher"] {
            background: linear-gradient(135deg, #041f1e 0%, #083634 50%, #0c4d4a 100%);
            border-color: rgba(20, 184, 166, 0.35);
        }
        .payment-method-btn[data-method="Koko"] {
            background: linear-gradient(135deg, #051a2e 0%, #0b3156 50%, #10487d 100%);
            border-color: rgba(14, 165, 233, 0.35);
        }
        .payment-method-btn[data-method="Split"] {
            background: linear-gradient(135deg, #1a0826 0%, #2e0f43 50%, #471766 100%);
            border-color: rgba(192, 132, 252, 0.35);
        }

        /* Active Luxury Highlight - State-of-the-Art High-Contrast Glow & Halo */
        .payment-method-btn.active {
            opacity: 1 !important;
            filter: brightness(1.25) grayscale(0) !important;
            transform: translateY(-6px) scale(1.06) !important;
            z-index: 20 !important;
        }

        /* Top luminous indicator bar on active card */
        .payment-method-btn.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 20%;
            right: 20%;
            height: 3.5px;
            background: #ffffff;
            border-radius: 0 0 5px 5px;
            box-shadow: 0 0 10px #ffffff, 0 0 4px #ffffff;
            z-index: 2;
        }

        /* Bottom floating active pill badge */
        .payment-method-btn.active::after {
            content: 'ACTIVE';
            position: absolute;
            bottom: -9px;
            left: 50%;
            transform: translateX(-50%);
            background: #0f172a;
            font-size: 7.5px;
            font-weight: 900;
            letter-spacing: 0.1em;
            padding: 2px 8px;
            border-radius: 999px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
            border: 1.5px solid currentColor;
            white-space: nowrap;
            pointer-events: none;
            z-index: 3;
        }

        /* Method-Tailored Active Glowing Borders, Rings & Badges (Ultra-Visible on Any Screen) */
        .payment-method-btn[data-method="Cash"].active {
            border: 2.5px solid #10b981 !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.45), 0 0 24px rgba(16, 185, 129, 0.75), 0 14px 28px rgba(0, 0, 0, 0.5) !important;
        }
        .payment-method-btn[data-method="Cash"].active::after { color: #34d399; border-color: #10b981; }

        .payment-method-btn[data-method="Card"].active {
            border: 2.5px solid #0ea5e9 !important;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.45), 0 0 24px rgba(14, 165, 233, 0.75), 0 14px 28px rgba(0, 0, 0, 0.5) !important;
        }
        .payment-method-btn[data-method="Card"].active::after { color: #38bdf8; border-color: #0ea5e9; }

        .payment-method-btn[data-method="Bank"].active {
            border: 2.5px solid #a855f7 !important;
            box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.45), 0 0 24px rgba(168, 85, 247, 0.75), 0 14px 28px rgba(0, 0, 0, 0.5) !important;
        }
        .payment-method-btn[data-method="Bank"].active::after { color: #c084fc; border-color: #a855f7; }

        .payment-method-btn[data-method="Credit"].active {
            border: 2.5px solid #f43f5e !important;
            box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.45), 0 0 24px rgba(244, 63, 94, 0.75), 0 14px 28px rgba(0, 0, 0, 0.5) !important;
        }
        .payment-method-btn[data-method="Credit"].active::after { color: #fb7185; border-color: #f43f5e; }

        .payment-method-btn[data-method="Voucher"].active {
            border: 2.5px solid #14b8a6 !important;
            box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.45), 0 0 24px rgba(20, 184, 166, 0.75), 0 14px 28px rgba(0, 0, 0, 0.5) !important;
        }
        .payment-method-btn[data-method="Voucher"].active::after { color: #2dd4bf; border-color: #14b8a6; }

        .payment-method-btn[data-method="Koko"].active {
            border: 2.5px solid #0284c7 !important;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.45), 0 0 24px rgba(2, 132, 199, 0.75), 0 14px 28px rgba(0, 0, 0, 0.5) !important;
        }
        .payment-method-btn[data-method="Koko"].active::after { color: #38bdf8; border-color: #0284c7; }

        .payment-method-btn[data-method="Split"].active {
            border: 2.5px solid #d946ef !important;
            box-shadow: 0 0 0 3px rgba(217, 70, 239, 0.45), 0 0 24px rgba(217, 70, 239, 0.75), 0 14px 28px rgba(0, 0, 0, 0.5) !important;
        }
        .payment-method-btn[data-method="Split"].active::after { color: #f0abfc; border-color: #d946ef; }

        /* Credit Customer Action Buttons Focus Highlight (Keyboard Navigation) */
        .btn-credit-cust-action:focus,
        #btn-credit-change-cust:focus,
        #btn-credit-select-cust:focus,
        #btn-credit-change-cust-warn:focus,
        #split-change-cust-btn:focus {
            outline: none !important;
            border-color: #b45309 !important;
            background: #fef3c7 !important;
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.45), 0 2px 8px rgba(180, 83, 9, 0.25) !important;
            transform: translateY(-1px) scale(1.03);
        }

        /* Centered & Clean Single Method Form Container (Constrained Width) */
        .single-method-content-wrap {
            max-width: 520px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }

        .pay-amount-box {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 0.85rem 1.15rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        }

        /* Split Cards Grid */
        .split-card {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.55rem 0.75rem;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            transition: all 0.18s ease;
        }

        .split-card:hover, .split-card:focus-within {
            border-color: #cbd5e1;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        }

        .split-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.15rem;
        }

        .split-card-title {
            font-size: 0.8rem;
            font-weight: 800;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-fill-exact {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-fill-exact:hover {
            background: #0284c7;
            color: #ffffff;
            border-color: #0284c7;
        }

        .split-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .split-input-wrapper .currency-prefix {
            position: absolute;
            left: 12px;
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 0.95rem;
            color: #94a3b8;
            pointer-events: none;
        }

        .split-amount-input {
            width: 100%;
            height: 44px;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1;
            padding: 0 12px 0 52px;
            font-family: 'Outfit', sans-serif;
            font-size: 1.45rem;
            font-weight: 900;
            text-align: right;
            color: #0f172a;
            box-sizing: border-box;
            background: #ffffff;
            transition: all 0.15s ease;
            outline: none;
        }

        .split-amount-input:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        .split-select-input {
            border-radius: 8px;
            border: 1.5px solid #cbd5e1;
            padding: 0 10px;
            font-size: 0.82rem;
            font-weight: 600;
            color: #0f172a;
            box-sizing: border-box;
            background: #ffffff;
            outline: none;
        }

        .split-select-input:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        /* Ultra-Clean Modern Footer Action Buttons */
        .btn-pay-action {
            height: 44px;
            border-radius: 12px;
            padding: 0 22px;
            font-weight: 800;
            font-size: 0.9rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
            letter-spacing: 0.01em;
        }

        .btn-pay-action:hover {
            transform: translateY(-2px);
        }

        .btn-pay-action:active {
            transform: translateY(0);
        }

        .btn-pay-whatsapp {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(5, 150, 105, 0.28);
        }

        .btn-pay-whatsapp:hover {
            box-shadow: 0 6px 20px rgba(5, 150, 105, 0.42);
            filter: brightness(1.08);
        }

        .btn-pay-print {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            color: #ffffff;
            padding: 0 26px;
            box-shadow: 0 4px 14px rgba(29, 78, 216, 0.28);
        }

        .btn-pay-print:hover {
            box-shadow: 0 6px 20px rgba(29, 78, 216, 0.42);
            filter: brightness(1.08);
        }

        .btn-payment-cancel {
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: #475569;
            height: 44px;
            padding: 0 18px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 0.86rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.15s ease;
        }

        .btn-payment-cancel:hover {
            background: #fee2e2;
            color: #b91c1c;
            border-color: #fca5a5;
        }

        /* ── Balance Banner ── */
        .balance-banner {
            background: linear-gradient(135deg, rgba(239, 246, 255, 0.95) 0%, rgba(255, 255, 255, 0.95) 100%);
            border: 1.5px solid #bfdbfe;
            border-radius: 16px;
            padding: 1.1rem;
            margin-top: 0.9rem;
            text-align: center;
        }

        .balance-banner-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #1e40af;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .balance-banner-amount {
            font-family: 'SF Pro Display', sans-serif;
            font-size: 2.3rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
        }

        .quick-cash-btns {
            display: flex;
            gap: 0.45rem;
            margin-top: 0.65rem;
            flex-wrap: wrap;
        }

        .btn-quick-cash {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: var(--pos-text);
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0.45rem 0.8rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-quick-cash:hover {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }

        /* ── Loyalty Prompt UI Modal Styles ── */
        .btn-loyalty-choice {
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.15s ease;
            outline: none;
            user-select: none;
            font-family: inherit;
        }
        .btn-loyalty-choice.btn-loyalty-cancel {
            background: #f1f5f9;
            color: #475569;
            border: 1.5px solid #cbd5e1;
        }
        .btn-loyalty-choice.btn-loyalty-cancel:hover,
        .btn-loyalty-choice.btn-loyalty-cancel.focused {
            background: #e2e8f0;
            color: #0f172a;
            border-color: #94a3b8;
            box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.45);
        }
        .btn-loyalty-choice.btn-loyalty-apply {
            background: #7c3aed;
            color: #ffffff;
            border: 1.5px solid #6d28d9;
            box-shadow: 0 4px 14px rgba(124, 58, 237, 0.25);
        }
        .btn-loyalty-choice.btn-loyalty-apply:hover,
        .btn-loyalty-choice.btn-loyalty-apply.focused {
            background: #6d28d9;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.45), 0 6px 18px rgba(124, 58, 237, 0.35);
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="pos-container">
        <!-- Top Navigation Header -->
        <header class="pos-header">
            <div class="header-brand-lockup">
                <img src="assets/CurtissPOS Text Logo.png" alt="CurtissPOS" class="header-curtiss-logo">
                <span class="header-collab-x">✕</span>
                <?php if (!empty($companyLogo) && file_exists(dirname(__DIR__, 2) . '/' . $companyLogo)): ?>
                    <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($businessName) ?>" class="header-company-logo">
                <?php else: ?>
                    <span class="header-company-name"><?= htmlspecialchars($businessName) ?></span>
                <?php endif; ?>
            </div>

            <div class="pos-info-bar">

                <div class="header-meta-item" title="Active Branch">
                    <i class="fa-solid fa-store"></i>
                    <span><?= htmlspecialchars($currentBranch['name']) ?></span>
                </div>

                <div class="header-meta-item" title="Active Cashier / User">
                    <i class="fa-solid fa-circle-user"></i>
                    <span><?= htmlspecialchars($currentUser['full_name']) ?></span>
                </div>

                <span class="header-divider"></span>

                <div id="pos-clock" class="header-clock"></div>

                <?php if (Auth::isCashier() || !Auth::hasPermission('dashboard.view')): ?>
                <a href="logout.php" class="header-exit-btn" title="Logout of System" onclick="return confirm('Are you sure you want to logout?');">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
                </a>
                <?php else: ?>
                <a href="dashboard.php" class="header-exit-btn" title="Back to Main ERP Dashboard">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Exit POS
                </a>
                <?php endif; ?>
            </div>
        </header>

        <!-- POS Workspace Body -->
        <div class="pos-body">
            <!-- Left Side Bar / Quick Action Panel -->
            <aside class="pos-sidebar" id="pos-sidebar" aria-label="POS Quick Actions">
                <div class="pos-sidebar-actions">
                    <button type="button" class="pos-side-btn btn-side-returns" id="btn-pos-returns" onclick="openReturnsModal()" title="Sales Returns & Exchanges (F1)">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-arrow-rotate-left"></i>
                        </div>
                        <span class="pos-side-label">Returns<small>F1</small></span>
                    </button>

                    <button type="button" class="pos-side-btn btn-side-redeem-credit" id="btn-pos-redeem-credit" onclick="openRedeemCreditModal()" title="Redeem Return Note / Credit Note (F2)">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <span class="pos-side-label">Redeem<small>Credit (F2)</small></span>
                    </button>

                    <button type="button" class="pos-side-btn btn-side-credit-collect" id="btn-credit-collect" onclick="openCreditCollectModal()" title="Customer Credit Outstanding & Collections">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-hand-holding-dollar"></i>
                        </div>
                        <span class="pos-side-label">Credit<small>Collect</small></span>
                    </button>

                    <button type="button" class="pos-side-btn btn-side-giftcard" id="btn-issue-giftcard" onclick="openPosGiftCardModal()" title="Issue Gift Card">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-gift"></i>
                        </div>
                        <span class="pos-side-label">Gift Card<small>Issue</small></span>
                    </button>

                    <button type="button" class="pos-side-btn btn-side-hold" id="btn-hold-sale" title="Park current invoice line items (F6)">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-pause"></i>
                        </div>
                        <span class="pos-side-label">Hold<small>F6</small></span>
                    </button>

                    <button type="button" class="pos-side-btn btn-side-held-list" id="btn-view-held" title="View list of parked invoices (F7)">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <span class="pos-side-label">Held List<small>F7</small></span>
                    </button>

                    <button type="button" class="pos-side-btn btn-side-history" id="btn-sales-history" onclick="openSalesHistoryModal()" title="View Sales History & Print Receipts (F5)">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                        <span class="pos-side-label">History<small>Sales</small></span>
                    </button>

                    <button type="button" class="pos-side-btn btn-side-clear" id="btn-clear-sale" title="Reset cart items (F8)">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-rotate-right"></i>
                        </div>
                        <span class="pos-side-label">Clear<small>F8</small></span>
                    </button>

                    <button type="button" class="pos-side-btn btn-side-cancel" id="btn-cancel-sale" title="Cancel active sale (F9)">
                        <div class="pos-side-icon-box">
                            <i class="fa-solid fa-ban"></i>
                        </div>
                        <span class="pos-side-label">Cancel<small>F9</small></span>
                    </button>
                </div>
            </aside>

            <!-- Center: Barcode Search & Cart Table -->
            <div class="pos-left">
                <!-- Barcode & Product Search Box -->
                <div class="search-box-container">
                    <i class="fa-solid fa-barcode search-icon"></i>
                    <input type="text" id="pos-search-input" class="search-input" placeholder="Scan Barcode or Type Product Name/Code (Ctrl+S / F2)" autocomplete="off" autofocus>
                    <div id="pos-search-dropdown" class="search-dropdown"></div>
                </div>

                <!-- Shopping Cart Table -->
                <div class="cart-container">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th style="width: 3.5%; text-align: center;">#</th>
                                <th style="width: 38.5%; text-align: left;">Product Item</th>
                                <th style="width: 15%; text-align: center;">Qty</th>
                                <th style="width: 13%; text-align: right;">Unit Price</th>
                                <th style="width: 14%; text-align: right;">Discount</th>
                                <th style="width: 12%; text-align: right;">Subtotal</th>
                                <th style="width: 4%; text-align: center;"></th>
                            </tr>
                        </thead>
                        <tbody id="cart-table-body">
                            <!-- JS Populated Cart Lines -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right Side: Customer & Checkout Panel -->
            <div class="pos-right">
                <!-- 1. TOP: Total Payable Amount (Bigger Card - Dark Green Luxury) -->
                <div class="pos-payable-hero-card" id="card-payable-amount">
                    <div class="payable-hero-top">
                        <span class="payable-hero-badge"><i class="fa-solid fa-receipt"></i> Total Payable Amount</span>
                        <span style="font-size: 0.72rem; color: #a7f3d0; font-weight: 800; background: rgba(52, 211, 153, 0.18); padding: 2px 8px; border-radius: 999px; letter-spacing: 0.04em;">DUE NOW</span>
                    </div>
                    <div class="payable-hero-amount" id="summary-payable">LKR 0.00</div>
                    <!-- Customer Savings Line inside Top Hero -->
                    <div id="summary-savings-row" style="display: none;">
                        <span class="payable-hero-savings">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> TOTAL SAVINGS: <b id="summary-savings-val">LKR 0.00</b>
                        </span>
                    </div>
                </div>

                <!-- 2. Total Discount Card (Dark Luxury Rose / Ruby Card) -->
                <div class="pos-discount-card" id="card-total-discount">
                    <div class="discount-card-top">
                        <span class="discount-card-badge"><i class="fa-solid fa-tags"></i> Total Discount</span>
                        <span class="discount-card-pill">SAVINGS</span>
                    </div>
                    <div class="discount-card-amount" id="summary-discount-val">- LKR 0.00</div>
                </div>

                <!-- 3. Breakdown Card (Dark Luxury Midnight Card) -->
                <div class="pos-breakdown-card" id="card-order-breakdown">
                    <div class="breakdown-card-header">
                        <span class="breakdown-title"><i class="fa-solid fa-list-check"></i> Order Breakdown</span>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="summary-subtotal" style="font-weight: 800; color: #ffffff;">LKR 0.00</span>
                    </div>

                    <div class="summary-row" style="align-items: flex-start;">
                        <span style="margin-top: 6px;">Invoice Discount <span style="font-size: 0.72rem; color: #64748b; font-weight: 700; font-family: monospace;">(Ctrl+D)</span></span>
                        <div style="display: flex; flex-direction: column; align-items: flex-end;">
                            <input type="text" id="summary-discount-input" class="item-discount-input" placeholder="0 or 10%" style="width: 110px; text-align: right;" autocomplete="off" title="Invoice Discount e.g. 10%, 10%-50, 500 (Ctrl+D)">
                            <div id="summary-discount-calc-preview" onclick="convertInvoiceDiscountToValue(true)" style="display: none; font-size: 11px; font-weight: 800; color: #38bdf8; margin-top: 4px; cursor: pointer; text-align: right; background: rgba(56, 189, 248, 0.12); padding: 2px 7px; border-radius: 4px; border: 1px solid rgba(56, 189, 248, 0.3); white-space: nowrap;" title="Click to convert into exact numeric value"></div>
                        </div>
                    </div>

                    <!-- Applied Customer Return Credit Notes -->
                    <div id="cart-applied-credits-wrap" style="display: none; border-top: 1px dashed rgba(255,255,255,0.15); padding-top: 6px; margin-top: 4px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.74rem; color: #a5b4fc; font-weight: 800; text-transform: uppercase;">
                            <span><i class="fa-solid fa-receipt me-1"></i> Return Credit</span>
                            <span id="cart-applied-credits-total" style="color: #818cf8; font-family: monospace;">- LKR 0.00</span>
                        </div>
                        <div id="cart-applied-credits-list" style="margin-top: 5px; display: flex; flex-direction: column; gap: 4px;"></div>
                    </div>
                </div>

                <!-- 3. Customer Selection Card (Dark Blue Luxury) -->
                <div class="customer-card-blue" id="card-customer-selection" onclick="openCustomerModal()" title="Click or press F4 to select customer">
                    <div class="card-header-clean">
                        <span class="card-tag" style="color: #7dd3fc;"><i class="fa-solid fa-user-check"></i> Customer Selection</span>
                        <button type="button" class="btn-clean-action btn-clean-blue" id="btn-change-customer" onclick="event.stopPropagation(); openCustomerModal();" title="Change Customer (F4)">
                            <i class="fa-solid fa-user-pen"></i> Change (F4)
                        </button>
                    </div>
                    <div class="card-body-clean">
                        <div class="card-avatar-box avatar-blue">
                            <i class="fa-solid fa-circle-user"></i>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div id="cust-disp-name" style="font-weight: 800; font-size: 1.05rem; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Walk-in Customer</div>
                            <div id="cust-disp-code" style="font-size: 0.78rem; color: #94a3b8; font-family: monospace;">Default POS Customer</div>
                        </div>
                        <i class="fa-solid fa-chevron-right card-chevron-clean"></i>
                    </div>
                </div>

                <!-- 4. Sales Rep Selection Card (Cherry Red Luxury) -->
                <div class="salesrep-card-cherry" id="card-sales-rep-selection" onclick="openSalesRepModal()" title="Click or press F3 to select Sales Rep">
                    <div class="card-header-clean">
                        <span class="card-tag" style="color: #fca5a5;"><i class="fa-solid fa-id-badge"></i> Sales Rep / Sold By</span>
                        <button type="button" class="btn-clean-action btn-clean-cherry" id="btn-change-sales-rep" onclick="event.stopPropagation(); openSalesRepModal();" title="Change Sales Rep (F3)">
                            <i class="fa-solid fa-user-tag"></i> Select (F3)
                        </button>
                    </div>
                    <div class="card-body-clean">
                        <div class="card-avatar-box avatar-cherry">
                            <i class="fa-solid fa-id-badge"></i>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div id="rep-disp-name" style="font-weight: 800; font-size: 1.02rem; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Direct Cashier / None</div>
                            <div id="rep-disp-code" style="font-size: 0.78rem; color: #fda4af; font-family: monospace;">No Sales Rep Attributed</div>
                        </div>
                        <button type="button" id="btn-clear-sales-rep" onclick="event.stopPropagation(); clearSalesRep();" style="display:none; background:none; border:none; color:#f87171; font-size:1.1rem; cursor:pointer;" title="Clear Sales Rep"><i class="fa-solid fa-xmark"></i></button>
                        <i class="fa-solid fa-chevron-right card-chevron-clean"></i>
                    </div>
                </div>

                <!-- 5. POS Action Button Area -->
                <div class="checkout-action-area">
                    <button type="button" class="btn-pos-pay-hero" id="btn-proceed-pay" title="Proceed to payment view (Enter / F10)">
                        <div class="pay-hero-left">
                            <div class="pay-hero-icon">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>
                            <div class="pay-hero-text">
                                <span class="pay-hero-title">COMPLETE SALE</span>
                                <span class="pay-hero-sub">Enter / F10</span>
                            </div>
                        </div>
                        <i class="fa-solid fa-arrow-right pay-hero-arrow"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Keyboard Shortcut Footer -->
        <footer class="shortcut-bar">
            <span><span class="sc-tag" style="background: #fee2e2; color: #b91c1c; border-color: #fca5a5;">F1</span> Returns</span>
            <span><span class="sc-tag" style="background: #e0e7ff; color: #3730a3; border-color: #c7d2fe;">F2</span> Redeem Credit</span>
            <span><span class="sc-tag">Ctrl+S</span> Search</span>
            <span><span class="sc-tag">Ctrl+D</span> Bill Discount</span>
            <span><span class="sc-tag">Tab / +/-</span> Qty Adjust</span>
            <span><span class="sc-tag">F3</span> Sales Rep</span>
            <span><span class="sc-tag">F4</span> Customer</span>
            <span><span class="sc-tag">F6</span> Hold</span>
            <span><span class="sc-tag">F7</span> Held List</span>
            <span><span class="sc-tag">F8</span> Clear</span>
            <span><span class="sc-tag">F9</span> Cancel</span>
            <span><span class="sc-tag">F10 / Enter</span> Pay</span>
        </footer>
    </div>

    <!-- Full-Screen Sales Returns & Exchanges Modal -->
    <div class="pos-modal" id="modal-pos-returns" style="z-index: 100080; padding: 0;">
        <div style="width: 100vw; height: 100vh; max-width: 100vw; max-height: 100vh; background: #ffffff; display: flex; flex-direction: column; overflow: hidden; border-radius: 0;">
            <!-- Modal Header Bar -->
            <div style="background: #0f172a; color: #ffffff; height: 48px; min-height: 48px; padding: 0 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; box-shadow: 0 2px 10px rgba(0,0,0,0.15);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(239, 68, 68, 0.2); color: #f87171; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">
                        <i class="fa-solid fa-arrow-rotate-left"></i>
                    </div>
                    <span style="font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 1rem; color: #ffffff;">Sales Returns & Exchanges</span>
                    <span style="font-size: 0.72rem; background: rgba(255, 255, 255, 0.12); color: #cbd5e1; padding: 2px 8px; border-radius: 999px; font-weight: 700;">POS Integration</span>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 0.75rem; color: #94a3b8;"><kbd style="background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.2); border-radius: 4px; padding: 1px 6px;">Esc</kbd> Close</span>
                    <button type="button" onclick="closeReturnsModal()" style="background: rgba(255, 255, 255, 0.15); border: none; color: #ffffff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: background 0.15s;" title="Close Returns Modal (Esc)">&times;</button>
                </div>
            </div>
            <!-- Iframe loading the exact existing returns page -->
            <div style="flex: 1; min-height: 0; position: relative; background: #f8fafc;">
                <iframe id="pos-returns-iframe" src="" style="width: 100%; height: 100%; border: none;" allow="clipboard-read; clipboard-write"></iframe>
            </div>
        </div>
    </div>

    <!-- Redeem Return Note / Credit Note Modal -->
    <div class="pos-modal" id="modal-redeem-credit" style="z-index: 100085;">
        <div class="pos-modal-dialog" style="max-width: 580px; width: 95vw; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35); margin: auto;">
            <!-- Modal Header -->
            <div style="background: #0f172a; color: #ffffff; padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 34px; height: 34px; border-radius: 10px; background: rgba(99, 102, 241, 0.25); display: flex; align-items: center; justify-content: center; color: #a5b4fc; font-size: 1.1rem;">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <div>
                        <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; font-family: 'Outfit', sans-serif;">Redeem Return Note / Credit Note</h3>
                        <div style="font-size: 0.72rem; color: #94a3b8;">Scan voucher barcode or enter Note # to deduct from invoice</div>
                    </div>
                </div>
                <button type="button" onclick="closeRedeemCreditModal()" style="background: rgba(255, 255, 255, 0.1); border: none; color: #ffffff; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">&times;</button>
            </div>

            <!-- Modal Body -->
            <div style="padding: 1.25rem; background: #ffffff;">
                <!-- Scan Input Group -->
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; margin-bottom: 5px;">
                        Return Note # / Barcode:
                    </label>
                    <div style="display: flex; gap: 8px;">
                        <div style="position: relative; flex: 1;">
                            <i class="fa-solid fa-barcode" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1.1rem;"></i>
                            <input type="text" id="redeem-credit-input-code" placeholder="Scan barcode or type RET-0001..." 
                                style="width: 100%; height: 42px; border: 2px solid #cbd5e1; border-radius: 10px; padding: 0 12px 0 38px; font-size: 0.95rem; font-weight: 700; font-family: monospace; outline: none; box-sizing: border-box;"
                                onkeydown="if(event.key === 'Enter'){ event.preventDefault(); lookupCreditNote(); }">
                        </div>
                        <button type="button" onclick="lookupCreditNote()" id="btn-lookup-credit-note"
                            style="background: #0f172a; color: #ffffff; border: none; border-radius: 10px; padding: 0 18px; font-weight: 800; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                            <i class="fa-solid fa-magnifying-glass"></i> Find
                        </button>
                    </div>
                    <div id="redeem-credit-error" style="display: none; color: #dc2626; font-size: 0.8rem; font-weight: 700; margin-top: 6px;"></div>
                </div>

                <!-- Note Details Card (Visible when note found) -->
                <div id="redeem-credit-details-card" style="display: none; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 1rem; margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px dashed #cbd5e1;">
                        <div>
                            <div style="font-size: 0.72rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Credit Note Number</div>
                            <div id="rc-card-note-no" style="font-size: 1.15rem; font-weight: 900; color: #0f172a; font-family: monospace;">RET-0001</div>
                        </div>
                        <span id="rc-card-status-badge" style="background: #dcfce7; color: #15803d; font-size: 0.72rem; padding: 3px 10px; border-radius: 999px; font-weight: 800;">Available</span>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; font-size: 0.82rem; margin-bottom: 10px;">
                        <div>
                            <span style="color: #64748b;">Customer:</span>
                            <strong id="rc-card-customer" style="color: #0f172a; display: block;">Walk-in Customer</strong>
                        </div>
                        <div>
                            <span style="color: #64748b;">Original Invoice:</span>
                            <strong id="rc-card-orig-inv" style="color: #0f172a; display: block;">—</strong>
                        </div>
                        <div>
                            <span style="color: #64748b;">Issued Date:</span>
                            <span id="rc-card-date" style="color: #334155; display: block;">—</span>
                        </div>
                        <div>
                            <span style="color: #64748b;">Original Credit:</span>
                            <span id="rc-card-orig-amt" style="color: #334155; display: block; font-weight: 700;">LKR 0.00</span>
                        </div>
                    </div>

                    <!-- Prominent Available Balance Box -->
                    <div style="background: #ffffff; border: 2px solid #6366f1; border-radius: 10px; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <div>
                            <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; color: #4338ca;">Available Credit Balance</div>
                            <div id="rc-card-remaining" style="font-size: 1.4rem; font-weight: 900; color: #4338ca; font-family: 'Outfit', sans-serif;">LKR 0.00</div>
                        </div>
                        <button type="button" id="btn-reprint-credit-note" onclick="reprintCreditNoteFromModal()"
                            style="background: #eef2ff; color: #4f46e5; border: 1.5px solid #c7d2fe; border-radius: 8px; padding: 6px 12px; font-size: 0.76rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 5px;"
                            title="Reprint receipt showing current remaining balance (e.g. if original receipt faded)">
                            <i class="fa-solid fa-print"></i> Reprint Receipt
                        </button>
                    </div>

                    <!-- Redemption Amount Setting -->
                    <div style="background: #f1f5f9; border-radius: 10px; padding: 10px 12px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                            <label style="font-size: 0.78rem; font-weight: 800; color: #0f172a; margin: 0;">
                                Amount to Apply to Current Invoice (LKR):
                            </label>
                            <span id="rc-card-invoice-due" style="font-size: 0.74rem; color: #64748b; font-weight: 700;">Cart Due: LKR 0.00</span>
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <input type="number" id="rc-apply-amount-input" step="0.01" min="0.01" placeholder="0.00"
                                style="flex: 1; height: 40px; border: 2px solid #cbd5e1; border-radius: 8px; padding: 0 12px; font-size: 1.1rem; font-weight: 900; text-align: right; font-family: monospace; outline: none; box-sizing: border-box;">
                            <button type="button" onclick="setRcAmountMax()" style="background: #e2e8f0; color: #334155; border: none; border-radius: 8px; padding: 0 12px; font-weight: 800; font-size: 0.78rem; cursor: pointer;">
                                Max Applicable
                            </button>
                        </div>
                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                            Unused balance will remain safely on the credit note for future purchases.
                        </div>
                    </div>
                </div>

                <!-- Already Applied Credit Notes List (if any) -->
                <div id="rc-applied-list-wrap" style="display: none; margin-bottom: 1rem;">
                    <div style="font-size: 0.74rem; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">
                        Already Applied to this Invoice:
                    </div>
                    <div id="rc-applied-items-list" style="display: flex; flex-direction: column; gap: 6px;"></div>
                </div>

                <!-- Modal Actions -->
                <div style="background: #f8fafc; border-top: 1.5px solid #e2e8f0; padding: 1rem 1.25rem; display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin: 1.25rem -1.25rem -1.25rem -1.25rem; border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                    <button type="button" onclick="closeRedeemCreditModal()" 
                        style="height: 42px; min-height: 42px; padding: 0 20px; border-radius: 10px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; font-weight: 700; font-size: 0.88rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s ease;">
                        <i class="fa-solid fa-xmark"></i> Close (Esc)
                    </button>
                    <button type="button" id="btn-apply-credit-note" onclick="applyCreditNoteToCart()" disabled
                        style="height: 42px; min-height: 42px; padding: 0 24px; border-radius: 10px; border: none; background: #16a34a; color: #ffffff; font-weight: 800; font-size: 0.92rem; cursor: not-allowed; opacity: 0.5; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 14px rgba(22, 163, 74, 0.25); transition: all 0.15s ease;">
                        <i class="fa-solid fa-check"></i> Apply to Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Full-Screen Customer Credit Outstanding & Collections Modal -->
    <div class="pos-modal" id="modal-pos-credit-collect" style="z-index: 100080; padding: 0;">
        <div style="width: 100vw; height: 100vh; max-width: 100vw; max-height: 100vh; background: #ffffff; display: flex; flex-direction: column; overflow: hidden; border-radius: 0;">
            <!-- Modal Header Bar -->
            <div style="background: #0f172a; color: #ffffff; height: 48px; min-height: 48px; padding: 0 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; box-shadow: 0 2px 10px rgba(0,0,0,0.15);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 28px; height: 28px; border-radius: 6px; background: rgba(13, 148, 136, 0.2); color: #2dd4bf; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                    <span style="font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 1rem; color: #ffffff;">Customer Credit Outstanding & Collections</span>
                    <span style="font-size: 0.72rem; background: rgba(255, 255, 255, 0.12); color: #cbd5e1; padding: 2px 8px; border-radius: 999px; font-weight: 700;">POS Integration</span>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 0.75rem; color: #94a3b8;"><kbd style="background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.2); border-radius: 4px; padding: 1px 6px;">Esc</kbd> Close</span>
                    <button type="button" onclick="closeCreditCollectModal()" style="background: rgba(255, 255, 255, 0.15); border: none; color: #ffffff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: background 0.15s;" title="Close Credit Collection Modal (Esc)">&times;</button>
                </div>
            </div>
            <!-- Iframe loading the customer credit outstanding management page in embedded mode -->
            <div style="flex: 1; min-height: 0; position: relative; background: #f8fafc;">
                <iframe id="pos-credit-collect-iframe" src="" style="width: 100%; height: 100%; border: none;" allow="clipboard-read; clipboard-write"></iframe>
            </div>
        </div>
    </div>

    <!-- Lot Selector Modal -->
    <div class="pos-modal" id="modal-lot-selector">
        <div class="pos-modal-content">
            <div class="pos-modal-header">
                <span id="lot-modal-title"><i class="fa-solid fa-boxes-stacked me-2"></i> Select Stock Lot</span>
                <button type="button" style="background: none; border: none; color: var(--pos-text); cursor: pointer; font-size: 1.2rem;" onclick="closeModal('modal-lot-selector')">&times;</button>
            </div>
            <div class="pos-modal-body" id="lot-modal-body">
                <!-- JS Populated -->
            </div>
        </div>
    </div>

    <!-- Held Invoices Modal -->
    <div class="pos-modal" id="modal-held-invoices">
        <div class="pos-modal-content" style="max-width: 700px;">
            <div class="pos-modal-header">
                <span><i class="fa-solid fa-pause-circle me-2"></i> Parked / Held Invoices</span>
                <button type="button" style="background: none; border: none; color: var(--pos-text); cursor: pointer; font-size: 1.2rem;" onclick="closeModal('modal-held-invoices')">&times;</button>
            </div>
            <div class="pos-modal-body" id="held-modal-body">
                <!-- JS Populated -->
            </div>
        </div>
    </div>

    <!-- Sales History Modal -->
    <div class="pos-modal" id="modal-sales-history" style="z-index: 100060;">
        <div class="pos-modal-content" style="max-width: 1040px; width: 95vw; height: 86vh; max-height: 86vh; padding: 0; border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25); border: 1px solid rgba(226, 232, 240, 0.95);">
            <!-- Modal Header -->
            <div style="background: #0f172a; padding: 1.1rem 1.4rem; color: #ffffff; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(56, 189, 248, 0.2); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; color: #38bdf8;">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8;">POS Operations</div>
                        <div style="font-family: 'Outfit', sans-serif; font-size: 1.15rem; font-weight: 800; color: #ffffff;">Sales History & Receipts</div>
                    </div>
                </div>
                <button type="button" onclick="closeSalesHistoryModal()" style="background: rgba(255, 255, 255, 0.12); border: none; color: #fff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: background 0.15s;">&times;</button>
            </div>

            <!-- Toolbar: Date Presets & Real-time Search -->
            <div style="padding: 0.8rem 1.4rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; flex-shrink: 0;">
                <!-- Date Presets -->
                <div style="display: flex; align-items: center; gap: 6px;">
                    <button type="button" class="hist-preset-btn active" id="btn-hist-preset-today" onclick="setSalesHistoryPreset('today')">Today</button>
                    <button type="button" class="hist-preset-btn" id="btn-hist-preset-yesterday" onclick="setSalesHistoryPreset('yesterday')">Yesterday</button>
                    <button type="button" class="hist-preset-btn" id="btn-hist-preset-all" onclick="setSalesHistoryPreset('all')">All Sales</button>
                </div>

                <!-- Search Input & Refresh -->
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="position: relative;">
                        <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 0.75rem; color: #94a3b8; pointer-events: none;"></i>
                        <input type="text" id="hist-search-input" placeholder="Search invoice, customer, phone, cashier, payment..." oninput="debounceHistorySearch()" style="height: 34px; border-radius: 999px; border: 1.5px solid #cbd5e1; padding: 0 14px 0 32px; font-size: 0.82rem; font-weight: 600; width: 310px; outline: none; background: #ffffff;">
                    </div>
                    <button type="button" onclick="loadSalesHistory(1)" title="Refresh History" style="height: 34px; width: 34px; border-radius: 50%; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.15s ease;">
                        <i class="fa-solid fa-rotate"></i>
                    </button>
                </div>
            </div>

            <!-- Table Container with Internal Scroll & Sticky Header -->
            <div style="flex: 1; min-height: 0; overflow-y: auto; background: #ffffff;">
                <table class="sales-hist-table" style="width: 100%; border-collapse: separate; border-spacing: 0;">
                    <thead>
                        <tr>
                            <th style="padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; text-align: left;">Invoice #</th>
                            <th style="padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; text-align: left;">Date & Time</th>
                            <th style="padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; text-align: left;">Customer</th>
                            <th style="padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; text-align: center;">Items</th>
                            <th style="padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; text-align: right;">Total (LKR)</th>
                            <th style="padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; text-align: center;">Payment</th>
                            <th style="padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; text-align: center;">Status</th>
                            <th style="padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 10; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="sales-history-tbody">
                        <!-- Populated by JS -->
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination -->
            <div style="padding: 0.75rem 1.4rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                <div id="hist-page-info" style="font-size: 0.82rem; font-weight: 600; color: #64748b;">
                    Showing 0 to 0 of 0 sales
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" id="btn-hist-prev" onclick="prevSalesHistoryPage()" style="height: 32px; padding: 0 14px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; font-size: 0.78rem; font-weight: 700; cursor: pointer;">
                        <i class="fa-solid fa-chevron-left me-1"></i> Prev
                    </button>
                    <span id="hist-page-num" style="font-size: 0.82rem; font-weight: 800; color: #0f172a; padding: 0 6px;">1</span>
                    <button type="button" id="btn-hist-next" onclick="nextSalesHistoryPage()" style="height: 32px; padding: 0 14px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; font-size: 0.78rem; font-weight: 700; cursor: pointer;">
                        Next <i class="fa-solid fa-chevron-right ms-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Sale Details Modal / Drawer -->
    <div class="pos-modal" id="modal-sale-details" style="z-index: 100070;">
        <div class="pos-modal-content" style="max-width: 720px; width: 92vw; max-height: 86vh; padding: 0; border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25); border: 1px solid rgba(226, 232, 240, 0.95);">
            <div style="background: #0f172a; padding: 1.1rem 1.4rem; color: #ffffff; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(56, 189, 248, 0.2); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; color: #38bdf8;">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8;">Sale Overview</div>
                        <div style="font-family: 'Outfit', sans-serif; font-size: 1.15rem; font-weight: 800; color: #ffffff;" id="detail-invoice-title">Invoice #</div>
                    </div>
                </div>
                <button type="button" onclick="closeSaleDetailsModal()" style="background: rgba(255, 255, 255, 0.12); border: none; color: #fff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: background 0.15s;">&times;</button>
            </div>

            <div style="flex: 1; min-height: 0; overflow-y: auto; padding: 1.25rem 1.4rem; background: #ffffff;" id="sale-details-content">
                <!-- JS populated -->
            </div>

            <div style="padding: 0.85rem 1.4rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                <button type="button" onclick="closeSaleDetailsModal()" style="height: 38px; padding: 0 16px; border-radius: 10px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; font-weight: 700; cursor: pointer;">
                    Close
                </button>
                <button type="button" id="btn-detail-print" onclick="" class="btn-hist-print" style="height: 38px; padding: 0 18px; font-size: 0.88rem;">
                    <i class="fa-solid fa-print me-1"></i> Print Receipt
                </button>
            </div>
        </div>
    </div>
    </div>

    <!-- Enhanced Customer Selector Modal -->
    <div class="pos-modal" id="modal-customer-selector" style="z-index: 100050;">
        <div class="pos-modal-content modal-shell-clean">
            <div class="modal-header-dark">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="modal-header-icon-box icon-customer">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="modal-header-title-wrap">
                        <span class="modal-header-sub">Customer Selection & Attribution</span>
                        <div class="modal-header-title">
                            Select Customer <kbd class="modal-sc-pill">F4</kbd>
                        </div>
                    </div>
                </div>
                <button type="button" class="modal-close-btn-round" onclick="closeModal('modal-customer-selector')">&times;</button>
            </div>
            <div class="modal-body-clean">
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="modal-search-wrapper">
                        <i class="fa-solid fa-magnifying-glass modal-search-icon"></i>
                        <input type="text" id="cust-search-input" class="modal-search-input" placeholder="Type Name, Phone, Code or Barcode..." autocomplete="off">
                    </div>
                    <button type="button" class="btn-modal-action-pill btn-modal-walkin" onclick="selectWalkinCustomer()" title="Reset to default Walk-in Customer">
                        <i class="fa-solid fa-user-clock"></i> Walk-in
                    </button>
                </div>
                <div id="cust-search-results" class="modal-results-scroll">
                    <!-- JS Populated -->
                </div>
            </div>
            <div class="modal-helper-bar">
                <span><kbd>↑</kbd> <kbd>↓</kbd> Navigate</span>
                <span><kbd>Enter</kbd> Select / Create</span>
                <span><kbd>Esc</kbd> Close</span>
            </div>
        </div>
    </div>

    <!-- Quick Create Customer Popup Modal -->
    <div class="pos-modal" id="modal-quick-customer" style="z-index: 100060;">
        <div class="pos-modal-content" style="max-width: 480px; padding: 0; border-radius: 20px; overflow: hidden; box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25); border: 1px solid rgba(226, 232, 240, 0.95);">
            <div style="background: #0f172a; padding: 1.15rem 1.4rem; color: #ffffff; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(255, 255, 255, 0.12); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; color: #38bdf8;">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8;">Quick Customer Setup</div>
                        <div style="font-family: 'Outfit', sans-serif; font-size: 1.15rem; font-weight: 800; color: #ffffff;">Create New Customer</div>
                    </div>
                </div>
                <button type="button" onclick="closeQuickCustomerModal()" style="background: rgba(255, 255, 255, 0.12); border: none; color: #fff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: background 0.15s;">&times;</button>
            </div>

            <form id="form-quick-customer" onsubmit="event.preventDefault(); submitQuickCustomer();" style="padding: 1.35rem 1.4rem; background: #ffffff;">
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; margin-bottom: 0.35rem;">
                            Customer Name <span style="color: #dc2626;">*</span>
                        </label>
                        <input type="text" id="quick-cust-name" class="search-input" placeholder="Full Name / Customer Name" required autocomplete="off" style="width: 100%; height: 44px; border-radius: 12px; font-size: 0.95rem; font-weight: 600; padding: 0 14px; border: 1.5px solid #cbd5e1;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; margin-bottom: 0.35rem;">
                            Phone Number (10 Digits)
                        </label>
                        <input type="tel" id="quick-cust-phone" class="search-input" placeholder="07XXXXXXXX (10 digits)" maxlength="10" autocomplete="off" style="width: 100%; height: 44px; border-radius: 12px; font-size: 0.95rem; font-weight: 600; padding: 0 14px; border: 1.5px solid #cbd5e1;">
                    </div>

                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                            <label style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                                WhatsApp Number (10 Digits)
                            </label>
                            <label style="font-size: 0.75rem; color: #0284c7; cursor: pointer; display: flex; align-items: center; gap: 4px; user-select: none;">
                                <input type="checkbox" id="quick-cust-same-wa" style="cursor: pointer;"> Same as Phone
                            </label>
                        </div>
                        <input type="tel" id="quick-cust-whatsapp" class="search-input" placeholder="07XXXXXXXX (10 digits)" maxlength="10" autocomplete="off" style="width: 100%; height: 44px; border-radius: 12px; font-size: 0.95rem; font-weight: 600; padding: 0 14px; border: 1.5px solid #cbd5e1;">
                    </div>

                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                            <label style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                                Credit Limit
                            </label>
                            <label style="font-size: 0.75rem; color: #0284c7; cursor: pointer; display: flex; align-items: center; gap: 5px; user-select: none;">
                                <input type="checkbox" id="quick-cust-has-limit" onchange="toggleQuickCustCreditLimit(this)" style="cursor: pointer; width: 14px; height: 14px; accent-color: #0284c7;">
                                <span id="quick-cust-limit-status" style="font-weight: 700;">Off (No Limit)</span>
                            </label>
                        </div>
                        <div id="quick-cust-limit-wrap" style="display: none;">
                            <input type="number" step="0.01" min="0" id="quick-cust-limit-val" class="search-input" placeholder="Enter Credit Limit (LKR)..." disabled autocomplete="off" style="width: 100%; height: 44px; border-radius: 12px; font-size: 0.95rem; font-weight: 600; padding: 0 14px; border: 1.5px solid #cbd5e1;">
                        </div>
                        <div id="quick-cust-no-limit-badge" style="display: flex; align-items: center; height: 44px; padding: 0 14px; background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 12px; font-size: 0.88rem; font-weight: 700; color: #64748b;">
                            <i class="fa-solid fa-infinity" style="margin-right: 8px; color: #0284c7; font-size: 1rem;"></i> No Credit Limit (Unlimited)
                        </div>
                    </div>
                </div>

                <div id="quick-cust-error" style="display: none; margin-top: 0.85rem; padding: 0.65rem 0.85rem; background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 10px; font-size: 0.82rem; font-weight: 600;"></div>

                <div style="display: grid; grid-template-columns: 1fr 1.4fr; gap: 0.75rem; margin-top: 1.25rem;">
                    <button type="button" onclick="closeQuickCustomerModal()" class="btn-loyalty-choice btn-loyalty-cancel" style="height: 44px; border-radius: 12px; font-weight: 700; border: 1.5px solid #cbd5e1; background: #f8fafc; color: #475569;">
                        <i class="fa-solid fa-xmark"></i> Cancel (Esc)
                    </button>
                    <button type="submit" id="btn-save-quick-cust" class="btn-loyalty-choice btn-loyalty-apply" style="height: 44px; border-radius: 12px; font-weight: 800; background: #0f172a; color: #fff; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fa-solid fa-check"></i> Save & Select (Enter)
                    </button>
                </div>

                <div style="display: flex; justify-content: center; gap: 12px; margin-top: 0.85rem; font-size: 0.72rem; color: #94a3b8; font-weight: 600;">
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">Enter</kbd> Next Field / Save</span>
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">Esc</kbd> Cancel</span>
                </div>
            </form>
        </div>
    </div>

    <!-- Issue Gift Card Popup Modal -->
    <div class="pos-modal" id="modal-pos-giftcard" style="z-index: 100060;">
        <div class="pos-modal-content" style="max-width: 500px; padding: 0; border-radius: 20px; overflow: hidden; box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25); border: 1px solid rgba(226, 232, 240, 0.95);">
            <div style="background: #0f172a; padding: 1.15rem 1.4rem; color: #ffffff; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(147, 51, 234, 0.25); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; color: #c084fc;">
                        <i class="fa-solid fa-gift"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8;">POS Quick Issue</div>
                        <div style="font-family: 'Outfit', sans-serif; font-size: 1.15rem; font-weight: 800; color: #ffffff;">Issue Gift Card</div>
                    </div>
                </div>
                <button type="button" onclick="closePosGiftCardModal()" style="background: rgba(255, 255, 255, 0.12); border: none; color: #fff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: background 0.15s;">&times;</button>
            </div>

            <form id="form-pos-giftcard" onsubmit="event.preventDefault(); handleAddGiftCardToCart();" style="padding: 1.35rem 1.4rem; background: #ffffff;">
                <div style="display: flex; flex-direction: column; gap: 1.1rem;">
                    <!-- Gift Card Code Field with Live Duplicate Check and Generate Button -->
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                            <label style="font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569;">
                                Gift Card Code <span style="color: #dc2626;">*</span>
                            </label>
                            <span id="pos-gc-code-status" style="font-size: 0.72rem; font-weight: 700;"></span>
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <input type="text" id="pos_gc_code" class="search-input" placeholder="Scan or enter gift card barcode" required autocomplete="off" oninput="validateGiftCardCodeLive(this.value)" onkeydown="if(event.key==='Enter'){event.preventDefault();document.getElementById('pos_gc_amount').focus();document.getElementById('pos_gc_amount').select();}" style="flex: 1; height: 44px; border-radius: 12px; font-size: 0.95rem; font-weight: 700; padding: 0 14px; border: 1.5px solid #cbd5e1; font-family: monospace; letter-spacing: 0.5px;">
                            <button type="button" onclick="generateRandomGiftCardCode()" class="btn-quick-cash" style="background: #f1f5f9; border: 1.5px solid #cbd5e1; color: #0f172a; height: 44px; padding: 0 14px; border-radius: 12px; font-weight: 800; font-size: 0.78rem; display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-arrows-rotate"></i> Generate
                            </button>
                        </div>
                    </div>

                    <!-- Voucher Value / Amount -->
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; margin-bottom: 0.35rem;">
                            Card Value / Amount (LKR) <span style="color: #dc2626;">*</span>
                        </label>
                        <input type="number" id="pos_gc_amount" class="search-input" placeholder="Enter amount (e.g. 1000)" required min="50" step="50" onkeydown="if(event.key==='Enter'){event.preventDefault();handleAddGiftCardToCart();}" style="width: 100%; height: 44px; border-radius: 12px; font-size: 1.1rem; font-weight: 800; padding: 0 14px; border: 1.5px solid #cbd5e1; font-family: 'Outfit', sans-serif;">
                        <!-- Quick Amount Selectors -->
                        <div style="display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap;">
                            <button type="button" onclick="setPosGcAmount(500)" style="flex: 1; min-width: 60px; height: 30px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 0.75rem; font-weight: 800; color: #334155; cursor: pointer;">500</button>
                            <button type="button" onclick="setPosGcAmount(1000)" style="flex: 1; min-width: 60px; height: 30px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 0.75rem; font-weight: 800; color: #334155; cursor: pointer;">1,000</button>
                            <button type="button" onclick="setPosGcAmount(2000)" style="flex: 1; min-width: 60px; height: 30px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 0.75rem; font-weight: 800; color: #334155; cursor: pointer;">2,000</button>
                            <button type="button" onclick="setPosGcAmount(5000)" style="flex: 1; min-width: 60px; height: 30px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 0.75rem; font-weight: 800; color: #334155; cursor: pointer;">5,000</button>
                            <button type="button" onclick="setPosGcAmount(10000)" style="flex: 1; min-width: 60px; height: 30px; border-radius: 8px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 0.75rem; font-weight: 800; color: #334155; cursor: pointer;">10,000</button>
                        </div>
                    </div>

                    <!-- Read-Only Expiry Date (1 Year From Today) -->
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; margin-bottom: 0.35rem;">
                            Expiry Date (1 Year Validity - Read-Only)
                        </label>
                        <input type="text" id="pos_gc_expiry" readonly value="<?= date('Y-m-d', strtotime('+1 year')) ?>" class="search-input" style="width: 100%; height: 44px; border-radius: 12px; font-size: 0.92rem; font-weight: 700; padding: 0 14px; border: 1.5px solid #e2e8f0; background: #f8fafc; color: #64748b; cursor: not-allowed;">
                    </div>
                </div>

                <div id="pos-gc-error" style="display: none; margin-top: 0.85rem; padding: 0.65rem 0.85rem; background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 10px; font-size: 0.82rem; font-weight: 600;"></div>

                <div style="display: grid; grid-template-columns: 1fr 1.6fr; gap: 0.75rem; margin-top: 1.35rem;">
                    <button type="button" onclick="closePosGiftCardModal()" class="btn-loyalty-choice btn-loyalty-cancel" style="height: 46px; border-radius: 12px; font-weight: 700; border: 1.5px solid #cbd5e1; background: #f8fafc; color: #475569; cursor: pointer;">
                        <i class="fa-solid fa-xmark"></i> Cancel (Esc)
                    </button>
                    <button type="submit" id="btn-add-gc-to-invoice" class="btn-loyalty-choice btn-loyalty-apply" style="height: 46px; border-radius: 12px; font-weight: 800; background: #7c3aed; color: #fff; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; border: none; box-shadow: 0 4px 14px rgba(124, 58, 237, 0.3);">
                        <i class="fa-solid fa-cart-plus"></i> Add to Invoice (Enter)
                    </button>
                </div>

                <div style="display: flex; justify-content: center; gap: 12px; margin-top: 0.85rem; font-size: 0.72rem; color: #94a3b8; font-weight: 600;">
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">Enter</kbd> Next Field / Add</span>
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">Esc</kbd> Cancel</span>
                </div>
            </form>
        </div>
    </div>

    <!-- Loyalty Customer Detected Prompt Modal -->
    <div class="pos-modal" id="modal-loyalty-prompt" style="z-index: 100050;">
        <div class="pos-modal-content" style="max-width: 480px; padding: 0; border-radius: 20px; overflow: hidden; box-shadow: 0 25px 60px rgba(15, 23, 42, 0.22); border: 1px solid rgba(226, 232, 240, 0.95);">
            <div style="background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%); padding: 1.25rem 1.5rem; color: #ffffff; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(255, 255, 255, 0.2); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; color: #fde047;">
                        <i class="fa-solid fa-crown"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.9;">Membership Loyalty Detected</div>
                        <div style="font-family: 'Outfit', sans-serif; font-size: 1.15rem; font-weight: 800;">Loyalty Discount Offer</div>
                    </div>
                </div>
                <button type="button" onclick="cancelLoyaltyPrompt()" style="background: rgba(255, 255, 255, 0.15); border: none; color: #fff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: background 0.15s;">&times;</button>
            </div>

            <div style="padding: 1.5rem 1.5rem 1.25rem 1.5rem; background: #ffffff;">
                <div style="background: #f5f3ff; border: 1.5px solid #ddd6fe; border-radius: 14px; padding: 1rem 1.15rem; margin-bottom: 1.15rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.4rem;">
                        <span style="font-weight: 800; color: #4c1d95; font-size: 1.05rem;" id="loyalty-modal-cust-name">-</span>
                        <span id="loyalty-modal-pct-badge" style="background: #7c3aed; color: #ffffff; font-weight: 900; font-size: 0.8rem; padding: 3px 10px; border-radius: 999px;">10% OFF</span>
                    </div>
                    <div style="font-size: 0.82rem; color: #6d28d9; line-height: 1.45;" id="loyalty-modal-desc">
                        Customer is an active Loyalty Member eligible for a discount.
                    </div>
                </div>

                <div style="font-size: 0.92rem; color: #334155; font-weight: 600; text-align: center; margin-bottom: 1.25rem;">
                    Would you like to apply this <strong id="loyalty-modal-pct-text" style="color: #7c3aed;">10%</strong> Loyalty Discount to the bill?
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1.3fr; gap: 0.75rem;">
                    <button type="button" id="btn-loyalty-cancel" onclick="cancelLoyaltyPrompt()" class="btn-loyalty-choice btn-loyalty-cancel">
                        <i class="fa-solid fa-xmark"></i> Skip (Cancel)
                    </button>
                    <button type="button" id="btn-loyalty-apply" onclick="confirmApplyLoyaltyDiscount()" class="btn-loyalty-choice btn-loyalty-apply focused">
                        <i class="fa-solid fa-check"></i> Apply Discount (Enter)
                    </button>
                </div>

                <div style="display: flex; justify-content: center; gap: 12px; margin-top: 0.85rem; font-size: 0.72rem; color: #94a3b8; font-weight: 600;">
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">←</kbd> <kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">→</kbd> Navigate</span>
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">Enter</kbd> Select</span>
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">Esc</kbd> Skip</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Promotion Available Confirmation Popup Modal -->
    <div class="pos-modal" id="modal-promotion-confirm" style="z-index: 100060;">
        <div class="pos-modal-content" style="max-width: 480px; padding: 0; border-radius: 20px; overflow: hidden; box-shadow: 0 25px 60px rgba(15, 23, 42, 0.22); border: 1px solid rgba(226, 232, 240, 0.95);">
            <div style="background: #0f172a; padding: 1.25rem 1.5rem; color: #ffffff; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(255, 255, 255, 0.12); display: flex; align-items: center; justify-content: center; font-size: 1.15rem; color: #38bdf8;">
                        <i class="fa-solid fa-tags"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8;">Promotion Available</div>
                        <div style="font-family: 'Outfit', sans-serif; font-size: 1.15rem; font-weight: 800; color: #ffffff;">Eligible Discount Offer</div>
                    </div>
                </div>
                <button type="button" onclick="dismissPromotionPrompt()" style="background: rgba(255, 255, 255, 0.15); border: none; color: #fff; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: background 0.15s;">&times;</button>
            </div>

            <div style="padding: 1.5rem 1.5rem 1.25rem 1.5rem; background: #ffffff;">
                <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 14px; padding: 1.15rem; margin-bottom: 1.15rem;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; margin-bottom: 0.5rem;">
                        <div>
                            <div style="font-weight: 800; color: #0f172a; font-size: 1.05rem;" id="promo-modal-title">Special Promotion</div>
                            <div style="font-size: 0.8rem; color: #64748b; margin-top: 2px;" id="promo-modal-scope">Eligible items in cart</div>
                        </div>
                        <span id="promo-modal-savings-badge" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; font-weight: 900; font-size: 0.82rem; padding: 3px 10px; border-radius: 999px; white-space: nowrap;">Save LKR 0.00</span>
                    </div>
                    <div style="font-size: 0.82rem; color: #475569; line-height: 1.45;" id="promo-modal-desc">
                        A qualifying promotional discount was detected for this bill.
                    </div>
                </div>

                <!-- PAYMENT METHOD SPECIFIC OFFERS SELECTION -->
                <div id="promo-payment-offers-section" style="display: none; margin-bottom: 1.15rem;">
                    <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                        <span>Select Payment Method Offer to Apply:</span>
                        <span style="font-size: 0.72rem; color: #0284c7; text-transform: none; font-weight: 700;">Choose offer below</span>
                    </div>
                    <div id="promo-payment-offers-list" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 8px;"></div>
                </div>

                <div style="font-size: 0.92rem; color: #334155; font-weight: 600; text-align: center; margin-bottom: 1.25rem;">
                    Would you like to apply this promotional discount to this bill?
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1.3fr; gap: 0.75rem;">
                    <button type="button" id="btn-promo-cancel" onclick="dismissPromotionPrompt()" onkeydown="handlePromoButtonKey(event)" style="height: 44px; border-radius: 12px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; font-weight: 800; font-size: 0.88rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: all 0.15s;">
                        <i class="fa-solid fa-xmark"></i> Cancel (Don't Apply)
                    </button>
                    <button type="button" id="btn-promo-apply" onclick="confirmApplyPromotion()" onkeydown="handlePromoButtonKey(event)" style="height: 44px; border-radius: 12px; border: none; background: #0f172a; color: #ffffff; font-weight: 800; font-size: 0.88rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2); transition: all 0.15s;">
                        <i class="fa-solid fa-check"></i> Apply Discount (Enter)
                    </button>
                </div>

                <div style="display: flex; justify-content: center; gap: 12px; margin-top: 0.85rem; font-size: 0.72rem; color: #94a3b8; font-weight: 600;">
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">Enter</kbd> Apply</span>
                    <span><kbd style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 1px 5px; color: #475569;">Esc</kbd> Cancel</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Sales Rep Selector Modal -->
    <div class="pos-modal" id="modal-sales-rep-selector">
        <div class="pos-modal-content modal-shell-clean">
            <div class="modal-header-dark">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div class="modal-header-icon-box icon-salesrep">
                        <i class="fa-solid fa-user-tag"></i>
                    </div>
                    <div class="modal-header-title-wrap">
                        <span class="modal-header-sub">Staff Attribution & Commission</span>
                        <div class="modal-header-title">
                            Select Sales Representative <kbd class="modal-sc-pill">F3</kbd>
                        </div>
                    </div>
                </div>
                <button type="button" class="modal-close-btn-round" onclick="closeModal('modal-sales-rep-selector')">&times;</button>
            </div>
            <div class="modal-body-clean">
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="modal-search-wrapper">
                        <i class="fa-solid fa-magnifying-glass modal-search-icon"></i>
                        <input type="text" id="rep-search-input" class="modal-search-input" placeholder="Type Sales Rep Name, Code, Role or Phone..." autocomplete="off">
                    </div>
                    <button type="button" class="btn-modal-action-pill btn-modal-direct-rep" onclick="clearSalesRep(); closeModal('modal-sales-rep-selector');" title="No Sales Rep Attributed (Direct Sale)">
                        <i class="fa-solid fa-user-xmark"></i> Direct
                    </button>
                </div>
                <div id="rep-search-results" class="modal-results-scroll">
                    <!-- JS Populated -->
                </div>
            </div>
            <div class="modal-helper-bar">
                <span><kbd>↑</kbd> <kbd>↓</kbd> Navigate</span>
                <span><kbd>Enter</kbd> Select</span>
                <span><kbd>Esc</kbd> Close</span>
            </div>
        </div>
    </div>

    <!-- Enhanced Dedicated Payment Settlement View / Popup Modal Dialog -->
    <div class="pos-modal" id="modal-payment">
        <div class="pos-modal-content">
            <!-- Luxury Header -->
            <div class="pay-popup-header">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span class="pay-header-icon">
                        <i class="fa-solid fa-cash-register"></i>
                    </span>
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <h2 style="font-family: 'Outfit', sans-serif; font-weight: 900; font-size: 1.35rem; color: #ffffff; margin: 0; line-height: 1.1;">Payment Settlement</h2>
                            <span id="pay-header-customer" class="pay-badge-pill">Walk-in Customer</span>
                            <span id="pay-header-salesrep" class="pay-badge-pill" style="display: none; background: rgba(244, 63, 94, 0.25); color: #fecdd3; border-color: rgba(244, 63, 94, 0.4);">Rep: -</span>
                        </div>
                        <div style="font-size: 0.74rem; color: #94a3b8; margin-top: 2px;">
                            Select payment method &bull; Enter amount to finalize sale
                        </div>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 14px;">
                    <div class="pay-header-balance-wrap">
                        <div style="font-size: 0.65rem; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.06em;">Remaining Due</div>
                        <div id="pay-modal-remaining" class="pay-header-balance-val">LKR 0.00</div>
                    </div>
                    <button type="button" class="btn-payment-close" onclick="closeModal('modal-payment')" title="Return to cart (Esc)">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <!-- Legacy Hidden Elements for Seamless JS Compatibility (User: No need to show total) -->
            <div style="display: none;">
                <div id="pay-modal-total">LKR 0.00</div>
                <div id="pay-modal-discount">- LKR 0.00</div>
                <div id="lbl-total-allocated">LKR 0.00</div>
                <div id="metric-card-remaining"></div>
                <div id="lbl-remaining-title"></div>
                <input type="hidden" id="split-cash-tendered">
                <span id="split-cash-change-badge"></span>
            </div>

            <!-- Popup Scrollable Body -->
            <div class="pay-popup-body">
                <!-- Payment Method Cards (7 Methods in 1 Row - Dark Luxury Styling) -->
                <div>
                    <div style="margin-bottom: 0.45rem;">
                        <span style="font-size: 0.74rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.07em;">
                            Select Payment Method
                        </span>
                    </div>
                    <div class="pm-grid">
                        <button type="button" class="payment-method-btn active" data-method="Cash" onclick="switchPaymentMethod('Cash')">
                            <i class="fa-solid fa-money-bill-wave"></i>
                            <span>Cash</span>
                        </button>
                        <button type="button" class="payment-method-btn" data-method="Card" onclick="switchPaymentMethod('Card')">
                            <i class="fa-solid fa-credit-card"></i>
                            <span>Card</span>
                        </button>
                        <button type="button" class="payment-method-btn" data-method="Bank" onclick="switchPaymentMethod('Bank')">
                            <i class="fa-solid fa-building-columns"></i>
                            <span>Bank</span>
                        </button>
                        <button type="button" class="payment-method-btn" data-method="Credit" onclick="switchPaymentMethod('Credit')">
                            <i class="fa-solid fa-handshake-angle"></i>
                            <span>Credit</span>
                        </button>
                        <button type="button" class="payment-method-btn" data-method="Koko" onclick="switchPaymentMethod('Koko')">
                            <i class="fa-solid fa-qrcode"></i>
                            <span>Koko</span>
                            <span class="pm-badge-pill">BNPL</span>
                        </button>
                        <button type="button" class="payment-method-btn" data-method="Split" onclick="switchPaymentMethod('Split')">
                            <i class="fa-solid fa-layer-group"></i>
                            <span>Split</span>
                            <span class="pm-badge-pill">MULTI</span>
                        </button>
                    </div>
                </div>

                <!-- Single Payment Method Container (Cash / Card / Bank / Credit / Koko) -->
                <div id="single-payment-method-container">
                    <div class="single-method-content-wrap">
                        <!-- Centered Amount Input Box -->
                        <div class="pay-amount-box">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                <label id="lbl-split-amount" for="pay-split-amount-input" style="font-weight: 800; font-size: 0.88rem; color: #0f172a; margin: 0;">
                                    Amount to Pay with <span id="active-method-label" style="color: #0284c7;">Cash</span> (LKR)
                                </label>
                                <button type="button" class="btn-fill-exact" onclick="setSplitExactRemaining()">
                                    <i class="fa-solid fa-bolt me-1"></i> Exact Due (<span id="lbl-btn-exact-due">LKR 0.00</span>)
                                </button>
                            </div>
                            <div class="split-input-wrapper">
                                <span class="currency-prefix">LKR</span>
                                <input type="number" id="pay-split-amount-input" class="split-amount-input" placeholder="0.00" step="0.01">
                            </div>
                        </div>

                        <!-- Cash Specific Method Details -->
                        <div id="cash-payment-section">
                            <div class="pay-amount-box" style="margin-bottom: 0.5rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                    <label for="pay-cash-given-input" style="font-weight: 800; font-size: 0.82rem; color: #475569; margin: 0;">
                                        Cash Tendered by Customer (LKR)
                                    </label>
                                    <span style="font-size: 0.72rem; color: #64748b;">(For calculating balance return)</span>
                                </div>
                                <div class="split-input-wrapper">
                                    <span class="currency-prefix">LKR</span>
                                    <input type="number" id="pay-cash-given-input" class="split-amount-input" placeholder="Enter Tendered Cash..." step="0.01" style="height: 40px; font-size: 1.3rem;">
                                </div>
                                
                                <div class="quick-cash-btns" style="margin-top: 0.45rem;">
                                    <button type="button" class="btn-quick-cash" onclick="setCashTendered('exact')">Exact Amount</button>
                                    <button type="button" class="btn-quick-cash" onclick="setCashTendered(500)">LKR 500</button>
                                    <button type="button" class="btn-quick-cash" onclick="setCashTendered(1000)">LKR 1,000</button>
                                    <button type="button" class="btn-quick-cash" onclick="setCashTendered(2000)">LKR 2,000</button>
                                    <button type="button" class="btn-quick-cash" onclick="setCashTendered(5000)">LKR 5,000</button>
                                </div>
                            </div>

                            <!-- Balance Return Banner -->
                            <div class="balance-banner" style="margin-top: 0; padding: 0.65rem 1rem;">
                                <div class="balance-banner-label" style="font-size: 0.74rem;">Cash Balance to Return</div>
                                <div class="balance-banner-amount" id="pay-change-amount" style="font-size: 1.6rem; color: #15803d;">LKR 0.00</div>
                            </div>
                        </div>

                        <!-- Card Specific Method Details with Card Machine Management -->
                        <div id="card-payment-section" style="display: none;">
                            <div class="pay-amount-box" style="margin-bottom: 0.5rem;">
                                <!-- Top Header Bar with Mode Toggle -->
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem;">
                                    <label style="font-weight: 800; font-size: 0.82rem; color: #475569; margin: 0;">
                                        <i class="fa-solid fa-credit-card me-1" style="color: #0284c7;"></i>
                                        <span id="card-mode-header-label">Select Card Payment Terminal / Machine</span> <span style="color: #dc2626;">*</span>
                                    </label>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span id="badge-card-fee-rate" style="font-size: 0.72rem; color: #0284c7; font-weight: 800; background: #e0f2fe; padding: 2px 8px; border-radius: 999px;">Rate: 0.00%</span>
                                        <button type="button" id="btn-toggle-multi-card-tab" onclick="toggleCardTabMultiMode()" style="background: #eff6ff; color: #1d4ed8; border: 1.5px solid #bfdbfe; border-radius: 999px; padding: 2px 10px; font-size: 0.73rem; font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 4px; transition: all 0.15s;">
                                            <i class="fa-solid fa-layer-group"></i> <span id="btn-toggle-multi-card-tab-lbl">Split Across Multiple Machines</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- SINGLE CARD MACHINE VIEW (Default Fast-Path) -->
                                <div id="card-single-machine-view">
                                    <select id="pay-card-machine-select" class="split-select-input" onchange="onCardMachineSelected()" style="width: 100%; height: 38px; font-weight: 700; cursor: pointer; font-size: 0.84rem; margin-bottom: 0.45rem;">
                                        <option value="">-- Choose Active Card Terminal --</option>
                                    </select>

                                    <!-- Real-Time Bank Fee Breakdown Box -->
                                    <div id="card-fee-breakdown-box" style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 0.75rem 0.95rem; margin-top: 0.35rem;">
                                        <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px; display: flex; justify-content: space-between;">
                                            <span>Terminal Settlement Breakdown</span>
                                            <span id="lbl-card-machine-bank" style="color: #0f172a; font-weight: 800;">-</span>
                                        </div>
                                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; text-align: center; border-top: 1px dashed #cbd5e1; padding-top: 6px;">
                                            <div>
                                                <div style="font-size: 0.68rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Gross Amount</div>
                                                <div id="card-breakdown-gross" style="font-size: 0.95rem; font-weight: 900; color: #0f172a; font-family: 'Outfit', sans-serif;">LKR 0.00</div>
                                            </div>
                                            <div>
                                                <div style="font-size: 0.68rem; color: #dc2626; font-weight: 700; text-transform: uppercase;">Bank Fee (<span id="card-breakdown-rate">0%</span>)</div>
                                                <div id="card-breakdown-fee" style="font-size: 0.95rem; font-weight: 900; color: #dc2626; font-family: 'Outfit', sans-serif;">- LKR 0.00</div>
                                            </div>
                                            <div>
                                                <div style="font-size: 0.68rem; color: #16a34a; font-weight: 700; text-transform: uppercase;">Net Bank Deposit</div>
                                                <div id="card-breakdown-net" style="font-size: 0.95rem; font-weight: 900; color: #16a34a; font-family: 'Outfit', sans-serif;">LKR 0.00</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- MULTI CARD MACHINE VIEW (When Cashier Splits Payment across Machines) -->
                                <div id="card-multi-machines-view" style="display: none;">
                                    <div id="card-tab-multi-rows-container">
                                        <!-- Dynamic Card Machine Rows inserted here -->
                                    </div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.4rem; margin-bottom: 0.45rem;">
                                        <button type="button" id="btn-add-card-tab-multi-row" class="btn-fill-exact" onclick="addCardTabMultiRow()" style="background: #eff6ff; color: #1d4ed8; border: 1.5px solid #bfdbfe; border-radius: 999px; padding: 3px 12px; font-size: 0.75rem; font-weight: 800; cursor: pointer;">
                                            <i class="fa-solid fa-plus me-1"></i> Add Another Card Machine
                                        </button>
                                        <span id="card-tab-multi-alloc-status" style="font-size: 0.75rem; font-weight: 800; color: #15803d;">
                                            Remaining: LKR 0.00
                                        </span>
                                    </div>

                                    <!-- Real-Time Aggregate Multi-Card Breakdown Box -->
                                    <div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 0.65rem 0.95rem;">
                                        <div style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px; display: flex; justify-content: space-between;">
                                            <span>Multi-Terminal Total Settlement</span>
                                            <span id="card-tab-multi-count-lbl" style="color: #0f172a; font-weight: 800;">2 Machines</span>
                                        </div>
                                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; text-align: center; border-top: 1px dashed #cbd5e1; padding-top: 6px;">
                                            <div>
                                                <div style="font-size: 0.68rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Gross</div>
                                                <div id="card-tab-multi-gross" style="font-size: 0.95rem; font-weight: 900; color: #0f172a; font-family: 'Outfit', sans-serif;">LKR 0.00</div>
                                            </div>
                                            <div>
                                                <div style="font-size: 0.68rem; color: #dc2626; font-weight: 700; text-transform: uppercase;">Total Bank Fees</div>
                                                <div id="card-tab-multi-fee" style="font-size: 0.95rem; font-weight: 900; color: #dc2626; font-family: 'Outfit', sans-serif;">- LKR 0.00</div>
                                            </div>
                                            <div>
                                                <div style="font-size: 0.68rem; color: #16a34a; font-weight: 700; text-transform: uppercase;">Net Bank Deposit</div>
                                                <div id="card-tab-multi-net" style="font-size: 0.95rem; font-weight: 900; color: #16a34a; font-family: 'Outfit', sans-serif;">LKR 0.00</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bank Specific Method Details -->
                        <div id="bank-payment-section" style="display: none;">
                            <div class="pay-amount-box">
                                <div style="margin-bottom: 0.55rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                        <label for="pay-bank-account-select" style="font-weight: 800; font-size: 0.82rem; color: #475569; margin: 0;">
                                            Destination Bank Account <span style="color: #dc2626;">*</span>
                                        </label>
                                        <span style="font-size: 0.72rem; color: #dc2626; font-weight: 700;">Required</span>
                                    </div>
                                    <select id="pay-bank-account-select" class="split-select-input" style="width: 100%; height: 38px; font-weight: 700; cursor: pointer; font-size: 0.84rem;">
                                        <option value="">-- Choose Active Bank Account --</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="pay-bank-ref-input" style="font-weight: 800; font-size: 0.82rem; color: #475569; display: block; margin-bottom: 0.25rem;">
                                        Transfer Reference / Slip No <span style="font-weight: normal; font-size: 0.72rem; color: #64748b;">(Optional)</span>
                                    </label>
                                    <input type="text" id="pay-bank-ref-input" class="split-select-input" placeholder="e.g. Slip #49120 or Tx Ref" style="width: 100%; height: 38px; font-size: 0.84rem;">
                                </div>
                            </div>
                        </div>

                        <!-- Credit Specific Method Details (With Customer Change / Select Option) -->
                        <div id="credit-payment-section" style="display: none;">
                            <div id="credit-customer-info" style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 14px; padding: 0.85rem 1rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span style="font-size: 0.88rem; font-weight: 800; color: #78350f;" id="credit-cust-name">Walk-in Customer</span>
                                        <span style="font-size: 0.76rem; font-weight: 700; color: #92400e;" id="credit-cust-phone">-</span>
                                    </div>
                                    <button type="button" id="btn-credit-change-cust" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #ffffff; border: 1.5px solid #d97706; color: #b45309; padding: 4px 10px; border-radius: 8px; font-size: 0.76rem; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; transition: all 0.15s;">
                                        <i class="fa-solid fa-user-pen"></i> Change Customer
                                    </button>
                                </div>
                                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem; text-align: center; border-top: 1px dashed #fcd34d; padding-top: 0.45rem;">
                                    <div>
                                        <div style="font-size: 0.68rem; color: #92400e; font-weight: 700; text-transform: uppercase;">Credit Limit</div>
                                        <div id="credit-cust-limit" style="font-size: 0.95rem; font-weight: 800; color: #78350f;">LKR 0.00</div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.68rem; color: #92400e; font-weight: 700; text-transform: uppercase;">Current Balance</div>
                                        <div id="credit-cust-balance" style="font-size: 0.95rem; font-weight: 800; color: #dc2626;">LKR 0.00</div>
                                    </div>
                                    <div>
                                        <div style="font-size: 0.68rem; color: #92400e; font-weight: 700; text-transform: uppercase;">Available Credit</div>
                                        <div id="credit-cust-available" style="font-size: 0.95rem; font-weight: 800; color: #16a34a;">LKR 0.00</div>
                                    </div>
                                </div>
                            </div>
                            <div id="credit-walkin-warning" style="display: none; margin-top: 0.5rem; background: #fee2e2; border: 1px solid #fca5a5; border-radius: 10px; padding: 0.65rem 0.85rem; color: #991b1b; font-size: 0.78rem; font-weight: 700;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                                    <span><i class="fa-solid fa-triangle-exclamation me-1"></i> Credit payment is strictly prohibited for Walk-in Customers. Please assign a registered customer first.</span>
                                    <button type="button" id="btn-credit-select-cust" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #dc2626; color: #ffffff; border: none; padding: 5px 12px; border-radius: 7px; font-size: 0.76rem; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                                        <i class="fa-solid fa-user-plus"></i> Select Customer
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- KOKO BNPL Payment Section (Full Width inside Modal Body) -->
                    <div id="koko-payment-section" style="border: 1.5px solid #bae6fd; border-radius: 16px; padding: 0.95rem 1.2rem; margin-top: 0.5rem; background: #f0f9ff; display: none;">
                        <div style="display: grid; grid-template-columns: 1fr 240px; gap: 1.25rem; align-items: start;">
                            <!-- Left: Channel Controls & Status -->
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.55rem; padding-bottom: 0.45rem; border-bottom: 1.5px solid #bae6fd;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span style="background: #0284c7; color: #ffffff; font-size: 0.74rem; font-weight: 900; padding: 3px 8px; border-radius: 6px;">KOKO BNPL</span>
                                        <span style="font-size: 0.92rem; font-weight: 800; color: #0c4a6e;">Buy Now Pay in 3</span>
                                    </div>
                                    <div style="text-align: right;">
                                        <span style="font-size: 0.7rem; font-weight: 700; color: #0369a1; text-transform: uppercase; margin-right: 4px;">Installments:</span>
                                        <span id="koko-installment-amount" style="font-size: 1.05rem; font-weight: 900; color: #0284c7; font-family: 'Outfit', sans-serif;">3 x LKR 0.00</span>
                                        <div id="koko-fee-calc-note" style="font-size: 0.72rem; font-weight: 700; color: #64748b; margin-top: 2px;"></div>
                                    </div>
                                </div>

                                <!-- Channel Tabs -->
                                <div style="display: flex; gap: 8px; margin-bottom: 0.65rem; background: #e0f2fe; padding: 3px; border-radius: 9px;">
                                    <button type="button" class="koko-tab-btn active" id="tab-koko-qr" onclick="switchKokoTab('qr')" style="flex: 1; padding: 6px 10px; border-radius: 7px; border: none; font-size: 0.78rem; font-weight: 800; cursor: pointer; background: #0284c7; color: #ffffff; transition: all .15s;">
                                        <i class="fa-solid fa-qrcode me-1"></i> Scan QR
                                    </button>
                                    <button type="button" class="koko-tab-btn" id="tab-koko-link" onclick="switchKokoTab('link')" style="flex: 1; padding: 6px 10px; border-radius: 7px; border: none; font-size: 0.78rem; font-weight: 800; cursor: pointer; background: transparent; color: #0369a1; transition: all .15s;">
                                        <i class="fa-solid fa-link me-1"></i> Link
                                    </button>
                                    <button type="button" class="koko-tab-btn" id="tab-koko-sms" onclick="switchKokoTab('sms')" style="flex: 1; padding: 6px 10px; border-radius: 7px; border: none; font-size: 0.78rem; font-weight: 800; cursor: pointer; background: transparent; color: #0369a1; transition: all .15s;">
                                        <i class="fa-solid fa-mobile-screen-button me-1"></i> SMS
                                    </button>
                                </div>

                                <div id="koko-view-qr" style="padding: 0.25rem 0;">
                                    <div style="background: #ffffff; border: 1.5px solid #bae6fd; border-radius: 12px; padding: 0.75rem 0.95rem;">
                                        <div style="font-size: 0.88rem; font-weight: 800; color: #0c4a6e; margin-bottom: 3px;">
                                            <i class="fa-solid fa-mobile-screen-button me-1" style="color: #0284c7;"></i> Scan Dynamic QR with Koko App
                                        </div>
                                        <div style="font-size: 0.78rem; color: #475569; line-height: 1.4;">
                                            Customer opens their <strong>Koko App</strong>, taps the QR Scanner, and scans the QR code shown on the right.
                                        </div>
                                    </div>
                                </div>

                                <div id="koko-view-link" style="display: none; padding: 0.25rem 0;">
                                    <div style="display: flex; gap: 6px; margin-bottom: 0.4rem;">
                                        <input type="text" id="koko-link-input" readonly class="split-select-input" style="font-size: 0.8rem; padding: 0.4rem 0.65rem; background: #ffffff; font-family: monospace; flex: 1; height: 38px;" value="Generating...">
                                        <button type="button" class="btn-quick-cash" onclick="copyKokoLink()" style="height: 38px; padding: 0 1rem; background: #0f172a; color: #fff; font-size: 0.78rem;">
                                            <i class="fa-solid fa-copy me-1"></i> Copy
                                        </button>
                                    </div>
                                    <div style="text-align: right;">
                                        <a id="koko-link-open" href="#" target="_blank" style="font-size: 0.78rem; font-weight: 800; color: #0284c7; text-decoration: none;">
                                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Checkout in New Tab
                                        </a>
                                    </div>
                                </div>

                                <div id="koko-view-sms" style="display: none; padding: 0.25rem 0;">
                                    <div style="display: flex; gap: 6px; margin-bottom: 0.4rem;">
                                        <input type="tel" id="koko-phone-input" class="split-select-input" placeholder="07XXXXXXXX or +947XXXXXXXX" style="font-size: 0.88rem; font-weight: 700; padding: 0.4rem 0.65rem; flex: 1; height: 38px; background: #ffffff;">
                                        <button type="button" id="btn-koko-send-sms" class="btn-quick-cash" onclick="sendKokoSms()" style="height: 38px; padding: 0 1rem; background: #0284c7; color: #fff; font-size: 0.78rem;">
                                            <i class="fa-solid fa-paper-plane me-1"></i> Send SMS
                                        </button>
                                    </div>
                                    <div style="display: flex; gap: 6px; margin-bottom: 0.4rem;">
                                        <a id="btn-koko-open-wa" href="#" target="_blank" class="btn-quick-cash" onclick="openKokoWhatsApp(event)" style="flex: 1; height: 34px; line-height: 34px; text-align: center; background: #16a34a; color: #fff; text-decoration: none; font-size: 0.76rem; font-weight: 800; border-radius: 8px;">
                                            <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
                                        </a>
                                        <a id="btn-koko-open-device-sms" href="#" class="btn-quick-cash" onclick="openKokoDeviceSms(event)" style="flex: 1; height: 34px; line-height: 34px; text-align: center; background: #0f172a; color: #fff; text-decoration: none; font-size: 0.76rem; font-weight: 800; border-radius: 8px;">
                                            <i class="fa-solid fa-comment-sms me-1"></i> Device SMS
                                        </a>
                                    </div>
                                    <div id="koko-sms-status" style="font-size: 0.76rem; font-weight: 700; color: #0369a1;"></div>
                                </div>

                                <!-- Status & Instant Verification Bar -->
                                <div style="margin-top: 0.65rem; padding: 0.55rem 0.75rem; background: #ffffff; border: 1.5px solid #bae6fd; border-radius: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span id="koko-status-indicator" style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #eab308; box-shadow: 0 0 8px #eab308;"></span>
                                        <div>
                                            <div id="koko-status-label" style="font-size: 0.82rem; font-weight: 800; color: #0f172a;">Awaiting Customer Payment...</div>
                                            <div id="koko-order-ref-lbl" style="font-size: 0.7rem; color: #64748b; font-family: monospace;">Order: -</div>
                                        </div>
                                    </div>
                                    <div style="display: flex; gap: 5px;">
                                        <button type="button" class="btn-quick-cash" onclick="checkKokoStatusManual()" style="height: 30px; padding: 0 9px; font-size: 0.74rem;">
                                            <i class="fa-solid fa-rotate me-1"></i> Check
                                        </button>
                                        <button type="button" id="btn-koko-verify-instant" class="btn-quick-cash" onclick="verifyKokoInstant()" style="height: 30px; padding: 0 11px; font-size: 0.74rem; background: #16a34a; color: #fff;">
                                            <i class="fa-solid fa-check-circle me-1"></i> Verify Paid
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Large, High-Res QR Showcase -->
                            <div style="text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                <div id="koko-qr-box" style="display: flex; align-items: center; justify-content: center; width: 220px; height: 220px; min-width: 220px; min-height: 220px; padding: 8px; background: #ffffff; border: 2px solid #0284c7; border-radius: 14px; box-shadow: 0 8px 22px rgba(2, 132, 199, 0.18);">
                                    <div id="koko-qr-spinner" style="color: #64748b; font-size: 0.82rem; text-align: center;"><i class="fa-solid fa-spinner fa-spin me-1"></i> Generating QR...</div>
                                </div>
                                <div style="margin-top: 6px; font-size: 0.8rem; font-weight: 800; color: #0284c7; display: flex; align-items: center; gap: 5px;">
                                    <i class="fa-solid fa-qrcode" style="font-size: 0.95rem;"></i> Scan with Koko App
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dedicated Multi-Method Split Payment Section -->
                <div id="split-multi-payment-section" style="display: none;">
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.65rem;">
                        <!-- Card 1: Cash (Ultra-Clean - Text & Buttons Removed on Split) -->
                        <div class="split-card" style="border-top: 4px solid #10b981;">
                            <div class="split-card-header">
                                <span class="split-card-title"><i class="fa-solid fa-money-bill-wave" style="color: #10b981;"></i> Cash Amount</span>
                                <button type="button" class="btn-fill-exact" onclick="fillSplitField('split-cash-amount')">Fill Remaining</button>
                            </div>
                            <div class="split-input-wrapper">
                                <span class="currency-prefix">LKR</span>
                                <input type="number" id="split-cash-amount" class="split-amount-input" placeholder="0.00" step="0.01" style="height: 38px; font-size: 1.25rem;">
                            </div>
                        </div>

                        <!-- Card 2: Card with Multi-Machine Split Support and Real-Time Fee Breakdown -->
                        <div class="split-card" style="border-top: 4px solid #3b82f6;">
                            <div class="split-card-header">
                                <span class="split-card-title"><i class="fa-solid fa-credit-card" style="color: #3b82f6;"></i> Card Payment</span>
                                <div style="display: flex; align-items: center; gap: 4px;">
                                    <button type="button" class="btn-fill-exact" onclick="fillSplitField('split-card-amount')" title="Fill remaining payable into card">Fill Rem.</button>
                                    <button type="button" class="btn-fill-exact" onclick="addSplitCardMachineRow()" style="background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe;" title="Add another card machine payment">
                                        <i class="fa-solid fa-plus me-1"></i> Add Machine
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Dynamic Multi-Card Entries Container -->
                            <div id="split-cards-container">
                                <!-- Card Row 1 (Default) -->
                                <div class="split-card-entry" data-card-idx="1" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.45rem 0.55rem; margin-bottom: 0.45rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                        <span style="font-size: 0.72rem; font-weight: 800; color: #1e40af;"><i class="fa-solid fa-calculator me-1"></i> Card 1</span>
                                        <span class="split-card-row-summary" id="split-card-row-summary-1" style="font-size: 0.68rem; font-weight: 700; color: #64748b;">Fee: LKR 0.00</span>
                                    </div>
                                    <div class="split-input-wrapper" style="margin-bottom: 0.3rem;">
                                        <span class="currency-prefix">LKR</span>
                                        <input type="number" id="split-card-amount" class="split-amount-input split-card-row-amount" data-idx="1" placeholder="0.00" step="0.01" style="height: 34px; font-size: 1.15rem;" oninput="onSplitCardRowChanged(1)">
                                    </div>
                                    <div class="split-card-row-details" id="split-card-details-1" style="display: none;">
                                        <select id="split-card-machine-select" class="split-select-input split-card-row-select" data-idx="1" onchange="onSplitCardRowChanged(1)" style="width: 100%; height: 30px; margin-bottom: 0.25rem; font-weight: 700; font-size: 0.76rem;">
                                            <option value="">-- Choose Card Terminal --</option>
                                        </select>
                                        <div class="split-card-row-banner" id="split-card-fee-banner-1" style="font-size: 0.7rem; color: #1e3a8a; font-weight: 700; background: #dbeafe; padding: 3px 6px; border-radius: 5px; display: flex; justify-content: space-between;">
                                            <span>Fee (<span id="split-card-rate-lbl-1">0%</span>): <strong id="split-card-fee-lbl-1" style="color: #dc2626;">LKR 0.00</strong></span>
                                            <span>Net: <strong id="split-card-net-lbl-1" style="color: #16a34a;">LKR 0.00</strong></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Total Card Allocation Summary when multiple cards used -->
                            <div id="split-card-multi-summary" style="display: none; font-size: 0.72rem; font-weight: 800; color: #1d4ed8; background: #dbeafe; padding: 4px 8px; border-radius: 6px; justify-content: space-between; align-items: center; margin-top: 0.25rem;">
                                <span>Total Card: <strong id="split-card-multi-gross">LKR 0.00</strong></span>
                                <span>Total Fee: <strong id="split-card-multi-fee" style="color: #dc2626;">LKR 0.00</strong></span>
                            </div>
                        </div>

                        <!-- Card 3: Bank Transfer -->
                        <div class="split-card" style="border-top: 4px solid #6366f1;">
                            <div class="split-card-header">
                                <span class="split-card-title"><i class="fa-solid fa-building-columns" style="color: #6366f1;"></i> Bank Transfer</span>
                                <button type="button" class="btn-fill-exact" onclick="fillSplitField('split-bank-amount')">Fill Remaining</button>
                            </div>
                            <div class="split-input-wrapper">
                                <span class="currency-prefix">LKR</span>
                                <input type="number" id="split-bank-amount" class="split-amount-input" placeholder="0.00" step="0.01" style="height: 38px; font-size: 1.25rem;">
                            </div>
                            <!-- Dynamic bank details: Shown ONLY when split-bank-amount > 0 -->
                            <div id="split-bank-details" style="display: none; margin-top: 0.35rem; padding: 0.45rem 0.65rem; background: #eef2ff; border: 1.5px solid #c7d2fe; border-radius: 10px;">
                                <label for="split-bank-account-select" style="font-size: 0.72rem; font-weight: 800; color: #3730a3; display: block; margin-bottom: 0.2rem;">
                                    Destination Bank Account <span style="color: #dc2626;">*</span>
                                </label>
                                <select id="split-bank-account-select" class="split-select-input" style="width: 100%; height: 32px; margin-bottom: 0.35rem; font-weight: 700; font-size: 0.78rem;">
                                    <option value="">-- Choose Active Bank Account --</option>
                                </select>
                                <input type="text" id="split-bank-ref-input" class="split-select-input" placeholder="Transfer Ref / Slip No (Optional)" style="width: 100%; height: 30px; font-size: 0.78rem;">
                            </div>
                        </div>

                        <!-- Card 4: Customer Credit (With Select/Change Customer Option) -->
                        <div class="split-card" style="border-top: 4px solid #f59e0b;">
                            <div class="split-card-header">
                                <span class="split-card-title"><i class="fa-solid fa-handshake-angle" style="color: #f59e0b;"></i> Customer Credit</span>
                                <div style="display: flex; align-items: center; gap: 5px;">
                                    <button type="button" onclick="openCustomerModalFromCredit()" style="background: #fffbeb; border: 1px solid #fcd34d; color: #b45309; font-size: 0.7rem; font-weight: 800; padding: 2px 7px; border-radius: 5px; cursor: pointer;" title="Select or change customer for credit">
                                        <i class="fa-solid fa-user-pen me-1"></i> Change
                                    </button>
                                    <button type="button" class="btn-fill-exact" onclick="fillSplitField('split-credit-amount')">Fill Remaining</button>
                                </div>
                            </div>
                            <div class="split-input-wrapper">
                                <span class="currency-prefix">LKR</span>
                                <input type="number" id="split-credit-amount" class="split-amount-input" placeholder="0.00" step="0.01" style="height: 38px; font-size: 1.25rem;">
                            </div>
                            <div id="split-credit-info" style="margin-top: 0.35rem; font-size: 0.74rem; color: #64748b; background: #fffbeb; padding: 0.45rem 0.65rem; border-radius: 8px;">
                                <!-- JS populated credit info -->
                            </div>
                        </div>

                        <!-- Card 5: Gift Voucher / Multi-Card Redemption -->
                        <div class="split-card" style="border-top: 4px solid #14b8a6;">
                            <div class="split-card-header">
                                <span class="split-card-title"><i class="fa-solid fa-ticket" style="color: #14b8a6;"></i> Gift Voucher</span>
                                <span id="split-voucher-total-badge" style="font-size: 0.72rem; font-weight: 800; color: #0f766e; background: #ccfbf1; padding: 2px 8px; border-radius: 999px;">0 Applied (LKR 0.00)</span>
                            </div>
                            <!-- Barcode scan input + verify & add button -->
                            <div style="margin-top: 0.35rem;">
                                <div style="display: flex; gap: 5px;">
                                    <input type="text" id="split-voucher-code-input" class="split-select-input" placeholder="Scan or enter voucher barcode..." autocomplete="off" style="flex: 1; height: 36px; font-weight: 700; font-size: 0.82rem; border-color: #99f6e4;">
                                    <button type="button" id="split-btn-verify-voucher" onclick="addSplitVoucher()" class="btn-quick-cash" style="background: #0f766e; color: #fff; height: 36px; padding: 0 12px; font-weight: 800; font-size: 0.76rem; border-radius: 8px; white-space: nowrap;">
                                        <i class="fa-solid fa-plus me-1"></i> Add
                                    </button>
                                </div>
                                <div id="split-voucher-res" style="display: none; margin-top: 0.25rem; font-size: 0.72rem; font-weight: 700; padding: 3px 6px; border-radius: 6px;"></div>
                            </div>
                            <!-- Applied Vouchers List -->
                            <div id="split-vouchers-list" style="margin-top: 0.35rem; display: flex; flex-direction: column; gap: 4px; max-height: 120px; overflow-y: auto;">
                                <div style="font-size: 0.72rem; color: #94a3b8; font-style: italic; padding: 4px 2px;">No vouchers applied yet. Scan or enter barcode above.</div>
                            </div>
                            <input type="hidden" id="split-voucher-amount" value="0.00">
                        </div>

                        <!-- Card 6: Koko BNPL -->
                        <div class="split-card" style="border-top: 4px solid #0284c7;">
                            <div class="split-card-header">
                                <span class="split-card-title"><i class="fa-solid fa-qrcode" style="color: #0284c7;"></i> Koko BNPL</span>
                                <button type="button" class="btn-fill-exact" onclick="fillSplitField('split-koko-amount')">Fill Remaining</button>
                            </div>
                            <div class="split-input-wrapper">
                                <span class="currency-prefix">LKR</span>
                                <input type="number" id="split-koko-amount" class="split-amount-input" placeholder="0.00" step="0.01" style="height: 38px; font-size: 1.25rem;" oninput="onSplitKokoAmountChanged()">
                            </div>
                            <!-- Dynamic Split Koko Details: Shown ONLY when split-koko-amount > 0 -->
                            <div id="split-koko-details" style="display: none; margin-top: 0.35rem; padding: 0.5rem 0.65rem; background: #f0f9ff; border: 1.5px solid #bae6fd; border-radius: 10px; text-align: center;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                    <div style="text-align: left;">
                                        <span style="font-size: 0.72rem; font-weight: 800; color: #0369a1;">3x Installments: <strong id="split-koko-installment">3 x LKR 0.00</strong></span>
                                        <div id="split-koko-fee-calc-note" style="font-size: 0.68rem; font-weight: 700; color: #64748b; margin-top: 1px;"></div>
                                    </div>
                                    <button type="button" class="btn-quick-cash" onclick="initiateSplitKokoPayment(true)" style="background: #0284c7; color: #fff; height: 22px; padding: 0 6px; font-size: 0.68rem;">
                                        <i class="fa-solid fa-arrows-rotate me-1"></i> Refresh QR
                                    </button>
                                </div>
                                <div id="split-koko-qr-box" style="display: flex; align-items: center; justify-content: center; width: 170px; height: 170px; min-width: 170px; min-height: 170px; margin: 0 auto 0.35rem auto; background: #ffffff; border: 2px solid #0284c7; border-radius: 12px; padding: 6px; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.15);">
                                    <div style="color: #64748b; font-size: 0.74rem;"><i class="fa-solid fa-spinner fa-spin me-1"></i> Generating QR...</div>
                                </div>
                                <div style="font-size: 0.72rem; font-weight: 700; color: #0284c7; margin-bottom: 0.35rem;">
                                    <i class="fa-solid fa-qrcode me-1"></i> Scan with Koko App to Pay
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; background: #ffffff; padding: 4px 6px; border-radius: 8px; border: 1px solid #cbd5e1; gap: 4px;">
                                    <div style="text-align: left; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1;">
                                        <span id="split-koko-status-indicator" style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #eab308; margin-right: 4px;"></span>
                                        <span id="split-koko-status-lbl" style="font-size: 0.72rem; font-weight: 800; color: #0f172a;">Awaiting Payment...</span>
                                    </div>
                                    <div style="display: flex; gap: 3px;">
                                        <button type="button" class="btn-quick-cash" onclick="checkSplitKokoStatusManual()" style="height: 24px; padding: 0 5px; font-size: 0.68rem;">Check</button>
                                        <button type="button" class="btn-quick-cash" onclick="verifySplitKokoInstant()" style="height: 24px; padding: 0 7px; font-size: 0.68rem; background: #16a34a; color: #fff;">Verify</button>
                                    </div>
                                </div>
                                <div id="split-koko-order-ref" style="font-size: 0.68rem; color: #64748b; font-family: monospace; margin-top: 3px; text-align: left;">Order: -</div>
                            </div>
                            <div id="split-koko-help-note" style="font-size: 0.74rem; color: #64748b; margin-top: 0.35rem; background: #f0f9ff; padding: 0.45rem 0.65rem; border-radius: 8px;">
                                <i class="fa-solid fa-circle-info me-1" style="color: #0284c7;"></i> Enter amount to generate Koko BNPL QR Code.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fixed Bottom Control Bar (Ultra-Clean Layout) -->
            <div class="pay-popup-footer">
                <button type="button" class="btn-payment-cancel" onclick="closeModal('modal-payment')">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Cart
                </button>

                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" class="btn-pay-action btn-pay-whatsapp" id="btn-save-whatsapp-sale" onclick="finalizeSale('whatsapp')" title="Save Bill and send via WhatsApp (Alt + Enter)">
                        <i class="fa-brands fa-whatsapp" style="font-size: 1.2rem;"></i>
                        <span>Save & WhatsApp</span>
                    </button>

                    <button type="button" class="btn-pay-action btn-pay-print" id="btn-save-print-sale" onclick="finalizeSale('print')" title="Save Bill and print receipt (Ctrl + Enter)">
                        <i class="fa-solid fa-print" style="font-size: 1.15rem;"></i>
                        <span>Save & Print Bill</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice Complete Success Modal -->
    <div class="pos-modal" id="modal-invoice-complete">
        <div class="pos-modal-content" style="max-width: 520px;">
            <div class="pos-modal-header" style="background: #ecfdf5; border-bottom-color: #a7f3d0; color: #047857;">
                <span><i class="fa-solid fa-circle-check me-2" style="font-size: 1.4rem;"></i> Sale Finalized Successfully!</span>
            </div>
            <div class="pos-modal-body" style="padding: 1.6rem; text-align: center;">
                <div style="font-size: 0.85rem; color: var(--pos-text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Invoice Number</div>
                <div id="complete-inv-no" style="font-family: 'Outfit', sans-serif; font-size: 2rem; font-weight: 900; color: var(--pos-primary); margin-bottom: 1rem;">INV-000000</div>

                <div style="background: #f8fafc; border: 1px solid var(--pos-border); border-radius: 12px; padding: 1.1rem; margin-bottom: 1.25rem; display: flex; justify-content: space-around;">
                    <div>
                        <div style="font-size: 0.8rem; color: var(--pos-text-muted); font-weight: 700;">Total Paid</div>
                        <div id="complete-total" style="font-family: 'Outfit', sans-serif; font-size: 1.3rem; font-weight: 900; color: var(--pos-text);">LKR 0.00</div>
                    </div>
                    <div style="border-left: 1px solid var(--pos-border);"></div>
                    <div>
                        <div style="font-size: 0.8rem; color: var(--pos-text-muted); font-weight: 700;">Payment Method</div>
                        <div id="complete-payment" style="font-size: 1.2rem; font-weight: 800; color: var(--pos-text);">Cash</div>
                    </div>
                </div>

                <div style="background: #dcfce7; border: 2px solid #86efac; border-radius: 12px; padding: 1rem; margin-bottom: 1.5rem;">
                    <div style="font-size: 0.85rem; font-weight: 800; color: #15803d; text-transform: uppercase;">Balance Given</div>
                    <div id="complete-balance" style="font-family: 'Outfit', sans-serif; font-size: 2.5rem; font-weight: 900; color: #166534;">LKR 0.00</div>
                </div>

                <!-- Actions -->
                <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                    <button type="button" id="btn-complete-newsale" class="btn-pos-action" style="background: #000000; color: #fff; padding: 0.95rem; font-size: 1.15rem; flex-direction: row; border-radius: 10px;">
                        <i class="fa-solid fa-plus-circle me-2"></i> NEW INVOICE (Enter)
                    </button>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem;">
                        <button type="button" id="btn-complete-print" class="btn-pos-action" style="background: #10b981; color: #fff; padding: 0.8rem; flex-direction: row; border-radius: 10px;">
                            <i class="fa-solid fa-print me-2"></i> Print Invoice (P)
                        </button>
                        <button type="button" id="btn-complete-whatsapp" class="btn-pos-action" style="background: #25d366; color: #fff; padding: 0.8rem; flex-direction: row; border-radius: 10px;">
                            <i class="fa-brands fa-whatsapp me-2"></i> Send via WhatsApp (W)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JS POS Billing Engine -->
    <script src="assets/js/qrcode.min.js"></script>
    <script>
        const DEFAULT_LOYALTY_DISCOUNT_PERCENTAGE = <?= json_encode((float)Settings::get('loyalty_discount_percentage', '5.00')) ?>;

        // State variables
        let cart = [];
        let defaultWalkinCustomer = { id: 1, name: 'Walk-in Customer', customer_code: 'CUST-WALKIN', is_walkin: 1 };
        let currentCustomer = Object.assign({}, defaultWalkinCustomer);
        let activeSaleId = null;
        let invoiceStartTime = new Date().toISOString().slice(0, 19).replace('T', ' ');
        let pendingLotItemIndex = null;
        let paymentAllocations = [];
        let activePaymentMethod = 'Cash';
        let lastCompletedSaleData = null;
        let shouldPromptNewCustomerAfterSale = false;
        
        let currentSearchProducts = [];
        let selectedSearchIndex = -1;

        let currentSearchCustomers = [];
        let selectedCustIndex = 0;
        let selectedLotIndex = 0;
        let lastLotModalOpenTime = 0;
        let activeBankAccounts = [];
        let activeCardMachines = [];

        let currentSalesRep = null;
        let currentSearchReps = [];
        let selectedRepIndex = 0;
        let repSearchTimer = null;

        // Permissions flags passed from PHP session
        const CAN_OVERRIDE_PRICE = <?= Auth::hasPermission('sales.override_price') ? 'true' : 'false' ?>;
        const CAN_DISCOUNT = <?= Auth::hasPermission('sales.discount') ? 'true' : 'false' ?>;
        const CURRENT_USER_ID = <?= (int)$currentUser['id'] ?>;
        const CURRENT_BRANCH_ID = <?= (int)$currentBranch['id'] ?>;
        const IS_SPECIAL_USER = <?= Auth::isSpecialUser() ? 'true' : 'false' ?>;
        const KOKO_FEE_PCT = <?= (float)Settings::get('koko_fee_percentage', 9.00) ?>;
        <?php
        $kokoBankAccId = (int)Settings::get('koko_bank_account_id', '0');
        $kokoLinkedBankName = '';
        if ($kokoBankAccId > 0) {
            $kb = Database::fetchOne("SELECT bank_name, account_number FROM bank_accounts WHERE id = :id AND deleted_at IS NULL", [':id' => $kokoBankAccId]);
            if ($kb) {
                $kokoLinkedBankName = $kb['bank_name'] . ' (' . $kb['account_number'] . ')';
            }
        }
        ?>
        const KOKO_LINKED_BANK = <?= json_encode($kokoLinkedBankName) ?>;
        // DOM Elements
        let lastModalClosedTime = 0;
        const searchInput = document.getElementById('pos-search-input');
        const searchDropdown = document.getElementById('pos-search-dropdown');
        const cartTableBody = document.getElementById('cart-table-body');
        const summarySubtotal = document.getElementById('summary-subtotal');
        const summaryDiscountInput = document.getElementById('summary-discount-input');
        const summaryDiscountVal = document.getElementById('summary-discount-val');
        const summaryPayable = document.getElementById('summary-payable');
        const custSearchInput = document.getElementById('cust-search-input');

        
        // Clear any deprecated offline IndexedDB storage
        if (window.indexedDB && window.indexedDB.deleteDatabase) {
            try { window.indexedDB.deleteDatabase('CurtissPOSDB'); } catch (e) {}
        }
        // Clock initialization
        setInterval(() => {
            const now = new Date();
            const clockEl = document.getElementById('pos-clock');
            if (clockEl) clockEl.innerText = now.toLocaleDateString() + ' ' + now.toLocaleTimeString();
        }, 1000);

        // Fetch Walk-in Default Customer on load
        fetch('pos_api.php?action=get_walkin_customer')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data) {
                    defaultWalkinCustomer = data.data;
                    if (currentCustomer.is_walkin) {
                        currentCustomer = Object.assign({}, defaultWalkinCustomer);
                        updateCustomerDisplay();
                    }
                }
            })
            .catch(err => console.error("Error fetching walk-in customer", err));

        function resetCustomer() {
            currentCustomer = Object.assign({}, defaultWalkinCustomer);
            updateCustomerDisplay();
        }

        function updateCustomerDisplay() {
            const nameEl = document.getElementById('cust-disp-name');
            const codeEl = document.getElementById('cust-disp-code');
            const isLoyalty = (currentCustomer.is_loyalty == 1 || currentCustomer.is_loyalty === '1');
            const loyaltyBadge = isLoyalty ? '<span style="background: #7c3aed; color: #ffffff; font-size: 0.65rem; padding: 2px 7px; border-radius: 999px; font-weight: 800; margin-left: 6px; letter-spacing: 0.5px;">★ LOYALTY</span>' : '';
            if (nameEl) nameEl.innerHTML = escapeHtml(currentCustomer.name) + loyaltyBadge;
            if (codeEl) codeEl.innerText = currentCustomer.card_barcode ? `Card: ${currentCustomer.card_barcode}` : (currentCustomer.phone ? `Phone: ${currentCustomer.phone}` : currentCustomer.customer_code);
        }

        function updateSalesRepDisplay() {
            const nameEl = document.getElementById('rep-disp-name');
            const codeEl = document.getElementById('rep-disp-code');
            const clearBtn = document.getElementById('btn-clear-sales-rep');
            if (currentSalesRep) {
                if (nameEl) nameEl.innerText = currentSalesRep.full_name;
                if (codeEl) codeEl.innerText = `${currentSalesRep.employee_code} (${currentSalesRep.job_role || 'Sales Rep'})`;
                if (clearBtn) clearBtn.style.display = 'inline-block';
            } else {
                if (nameEl) nameEl.innerText = 'Direct Cashier / None';
                if (codeEl) codeEl.innerText = 'No Sales Rep Attributed';
                if (clearBtn) clearBtn.style.display = 'none';
            }
        }

        function clearSalesRep() {
            currentSalesRep = null;
            updateSalesRepDisplay();
            closeModal('modal-sales-rep-selector');
            setTimeout(() => {
                searchInput.focus();
                searchInput.select();
            }, 60);
        }

        function selectSalesRep(rep) {
            currentSalesRep = rep;
            updateSalesRepDisplay();
            closeModal('modal-sales-rep-selector');
            setTimeout(() => {
                searchInput.focus();
                searchInput.select();
            }, 60);
        }

        function selectSalesRepByIndex(idx) {
            if (currentSearchReps && currentSearchReps[idx]) {
                selectSalesRep(currentSearchReps[idx]);
            }
        }

        function openSalesRepModal() {
            openModal('modal-sales-rep-selector');
            const repInput = document.getElementById('rep-search-input');
            if (repInput) {
                repInput.value = '';
                performSalesRepSearch('');
                setTimeout(() => {
                    repInput.focus();
                    repInput.select();
                }, 100);
            }
        }

        async function performSalesRepSearch(q) {
            q = (q || '').trim();
            try {
                let reps = [];
                try {
                    const res = await fetch(`pos_api.php?action=search_sales_reps&q=${encodeURIComponent(q)}`);
                    const data = await res.json();
                    if (data.success && Array.isArray(data.data)) {
                        reps = data.data;
                    }
                } catch (e) {
                    console.error("Sales rep search network error:", e);
                }
                currentSearchReps = reps;
                selectedRepIndex = reps.length > 0 ? 0 : -1;
                renderSalesRepSearchResults(currentSearchReps);
            } catch (err) {
                console.error("Sales rep search error:", err);
            }
        }

        function updateSalesRepHighlight() {
            const cards = document.querySelectorAll('#rep-search-results .cust-item-card');
            cards.forEach((card, idx) => {
                if (idx === selectedRepIndex) {
                    card.classList.add('selected');
                    card.scrollIntoView({ block: 'nearest' });
                } else {
                    card.classList.remove('selected');
                }
            });
        }

        function renderSalesRepSearchResults(reps) {
            const container = document.getElementById('rep-search-results');
            if (!container) return;
            if (!reps || reps.length === 0) {
                container.innerHTML = '<div style="text-align:center; padding:2.5rem 1rem; color: #94a3b8; font-weight: 600;"><i class="fa-solid fa-user-slash" style="font-size: 2rem; margin-bottom: 8px; opacity: 0.5; display: block;"></i>No active branch sales representatives found.</div>';
                return;
            }

            let html = '';
            reps.forEach((r, idx) => {
                const isSelected = idx === selectedRepIndex ? 'selected' : '';
                const isCurrent = currentSalesRep && currentSalesRep.id == r.id;
                const currentBadge = isCurrent ? '<span class="cust-current-badge"><i class="fa-solid fa-check"></i> SELECTED</span>' : '';
                const selectBtn = isCurrent
                    ? '<button class="btn-customer-select btn-customer-current" type="button"><i class="fa-solid fa-check"></i> Selected</button>'
                    : '<button class="btn-customer-select" type="button"><i class="fa-solid fa-arrow-right"></i> Select</button>';

                html += `
                    <div class="cust-item-card rep-card ${isSelected}" data-index="${idx}" onclick="selectSalesRepByIndex(${idx})">
                        <div class="cust-card-left">
                            <div class="cust-avatar-box avatar-rep">
                                <i class="fa-solid fa-user-tie"></i>
                            </div>
                            <div class="cust-info-main">
                                <div class="cust-primary-line">
                                    <span class="cust-name">${escapeHtml(r.full_name)}</span>
                                    <span class="cust-code-badge">${escapeHtml(r.employee_code || '')}</span>
                                    ${currentBadge}
                                </div>
                                <div class="cust-meta-line">
                                    <span class="cust-meta-item"><i class="fa-solid fa-briefcase"></i> <strong>${escapeHtml(r.job_role || 'Sales Rep')}</strong></span>
                                    <span class="cust-meta-item"><i class="fa-solid fa-phone"></i> <strong>${escapeHtml(r.phone || 'N/A')}</strong></span>
                                </div>
                            </div>
                        </div>
                        ${selectBtn}
                    </div>
                `;
            });
            container.innerHTML = html;
        }

        const repInputElem = document.getElementById('rep-search-input');
        if (repInputElem) {
            repInputElem.addEventListener('input', (e) => {
                clearTimeout(repSearchTimer);
                const q = e.target.value;
                repSearchTimer = setTimeout(() => {
                    performSalesRepSearch(q);
                }, 60);
            });

            repInputElem.addEventListener('keydown', (e) => {
                if (currentSearchReps.length > 0) {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        selectedRepIndex = (selectedRepIndex + 1) % currentSearchReps.length;
                        updateSalesRepHighlight();
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        selectedRepIndex = (selectedRepIndex - 1 + currentSearchReps.length) % currentSearchReps.length;
                        updateSalesRepHighlight();
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        if (selectedRepIndex >= 0 && currentSearchReps[selectedRepIndex]) {
                            selectSalesRepByIndex(selectedRepIndex);
                        } else {
                            closeModal('modal-sales-rep-selector');
                            setTimeout(() => {
                                searchInput.focus();
                                searchInput.select();
                            }, 60);
                        }
                    }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    closeModal('modal-sales-rep-selector');
                    setTimeout(() => {
                        searchInput.focus();
                        searchInput.select();
                    }, 60);
                }
            });
        }

        // --- HIGH-SPEED REAL-TIME PRODUCT SEARCH ENGINE ---
        let productSearchTimer = null;
        let activeProductSearchId = 0;
        const productSearchCache = new Map();

        function getCachedProductSearch(q) {
            const key = String(q || '').trim().toLowerCase();
            return productSearchCache.has(key) ? productSearchCache.get(key) : null;
        }

        function setCachedProductSearch(q, products) {
            const key = String(q || '').trim().toLowerCase();
            if (!key) return;
            if (productSearchCache.size > 250) {
                const first = productSearchCache.keys().next().value;
                productSearchCache.delete(first);
            }
            productSearchCache.set(key, products);
        }

        async function performProductSearch(val) {
            val = val.trim();
            if (!val) {
                searchDropdown.style.display = 'none';
                currentSearchProducts = [];
                selectedSearchIndex = -1;
                return;
            }

            const searchId = ++activeProductSearchId;

            // Instant in-memory cache hit (0ms round-trip)
            const cachedMatch = getCachedProductSearch(val);
            if (cachedMatch) {
                currentSearchProducts = cachedMatch;
                selectedSearchIndex = cachedMatch.length > 0 ? 0 : -1;
                renderSearchResults(currentSearchProducts);
                return;
            }

            try {
                let products = [];
                try {
                    const res = await fetch(`pos_api.php?action=search_products&q=${encodeURIComponent(val)}`);
                    const data = await res.json();
                    if (searchId !== activeProductSearchId) return;
                    if (data.success && Array.isArray(data.data)) {
                        products = data.data;
                        setCachedProductSearch(val, products);
                    }
                } catch (e) {
                    console.error("Product search network error:", e);
                }
                currentSearchProducts = products;
                selectedSearchIndex = products.length > 0 ? 0 : -1;
                renderSearchResults(currentSearchProducts);
            } catch (err) {
                console.error("Product search execution error:", err);
            }
        }
        let hasNavigatedSearchDropdown = false;

        function findExactBarcodeProduct(products, query) {
            if (!products || !Array.isArray(products) || !query) return null;
            const q = String(query).trim().toLowerCase();
            if (!q) return null;

            return products.find(p => {
                const bc = String(p.barcode || '').trim().toLowerCase();
                const sku = String(p.sku || '').trim().toLowerCase();
                return (bc && bc === q) || (sku && sku === q);
            });
        }

        // Paste event listener for direct instant barcode pasting
        searchInput.addEventListener('paste', (e) => {
            const pastedText = (e.clipboardData || window.clipboardData).getData('text');
            if (pastedText && pastedText.trim().length > 0) {
                e.preventDefault();
                searchInput.value = pastedText.trim();
                handleBarcodeOrSearchSubmit(pastedText.trim());
            }
        });

        searchInput.addEventListener('input', (e) => {
            clearTimeout(productSearchTimer);
            hasNavigatedSearchDropdown = false;
            const val = e.target.value;
            const trimmed = val.trim();
            if (!trimmed) {
                searchDropdown.style.display = 'none';
                currentSearchProducts = [];
                selectedSearchIndex = -1;
                return;
            }

            // Solution 1: Debounce search suggestions without mid-typing auto-add
            productSearchTimer = setTimeout(async () => {
                await performProductSearch(trimmed);
            }, 150);
        });

        searchInput.addEventListener('focus', () => {
            if (searchInput.value.trim().length > 0) {
                performProductSearch(searchInput.value);
            }
        });

        searchInput.addEventListener('keydown', async (e) => {
            // Guard: If any overlay modal is open, delegate or ignore searchInput key navigation
            const anyActiveModal = document.querySelector('.pos-modal.active');
            if (anyActiveModal) {
                const promoModal = document.getElementById('modal-promotion-confirm');
                if (promoModal && promoModal.classList.contains('active')) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        e.stopPropagation();
                        if (promoChoiceIndex === 1) confirmApplyPromotion();
                        else dismissPromotionPrompt();
                        return;
                    } else if (e.key === 'Escape') {
                        e.preventDefault();
                        e.stopPropagation();
                        dismissPromotionPrompt();
                        return;
                    } else if (e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Tab') {
                        e.preventDefault();
                        e.stopPropagation();
                        promoChoiceIndex = (promoChoiceIndex === 1) ? 0 : 1;
                        updatePromoChoiceHighlight();
                        return;
                    }
                }
                return;
            }

            // Tab key navigation from Search Bar to latest item's QTY field (row 0)
            if (e.key === 'Tab' && !e.shiftKey) {
                if (cart.length > 0) {
                    e.preventDefault();
                    const topQty = document.getElementById('cart-item-qty-0');
                    if (topQty) {
                        topQty.focus();
                        topQty.select();
                        return;
                    }
                }
            }

            // + / - shortcuts to adjust latest item's quantity (top item in cart) when search input is empty
            if (cart.length > 0 && searchInput.value.trim() === '') {
                if (e.key === '+' || e.code === 'NumpadAdd' || (e.key === '=' && !e.ctrlKey && !e.altKey)) {
                    e.preventDefault();
                    updateItemQty(0, 1);
                    if (searchInput) searchInput.focus();
                    return;
                }
                if (e.key === '-' || e.code === 'NumpadSubtract') {
                    e.preventDefault();
                    updateItemQty(0, -1);
                    if (searchInput) searchInput.focus();
                    return;
                }
            }

            if (searchDropdown.style.display === 'block' && currentSearchProducts.length > 0) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    searchDropdown.style.display = 'none';
                    selectedSearchIndex = -1;
                    hasNavigatedSearchDropdown = false;
                    return;
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    e.stopPropagation();
                    hasNavigatedSearchDropdown = true;
                    selectedSearchIndex = (selectedSearchIndex + 1) % currentSearchProducts.length;
                    updateProductSearchHighlight();
                    return;
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    e.stopPropagation();
                    hasNavigatedSearchDropdown = true;
                    selectedSearchIndex = (selectedSearchIndex - 1 + currentSearchProducts.length) % currentSearchProducts.length;
                    updateProductSearchHighlight();
                    return;
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    e.stopPropagation();
                    clearTimeout(productSearchTimer);

                    // Pick highlighted item if user navigated, or exact match, or first item (index 0)
                    let idxToSelect = 0;
                    if (hasNavigatedSearchDropdown && selectedSearchIndex >= 0 && selectedSearchIndex < currentSearchProducts.length) {
                        idxToSelect = selectedSearchIndex;
                    } else {
                        const exactMatch = findExactBarcodeProduct(currentSearchProducts, searchInput.value.trim());
                        if (exactMatch) {
                            const exactIdx = currentSearchProducts.indexOf(exactMatch);
                            idxToSelect = exactIdx >= 0 ? exactIdx : 0;
                        } else {
                            idxToSelect = (selectedSearchIndex >= 0 && selectedSearchIndex < currentSearchProducts.length) ? selectedSearchIndex : 0;
                        }
                    }

                    if (currentSearchProducts[idxToSelect]) {
                        hasNavigatedSearchDropdown = false;
                        selectProductFromSearchByIndex(idxToSelect);
                        return;
                    }
                }
            }

            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                if (Date.now() - lastModalClosedTime < 450) {
                    return;
                }
                clearTimeout(productSearchTimer);
                const val = searchInput.value.trim();
                if (!val) {
                    // Tap Enter on POS screen with empty search input triggers Complete Sale!
                    document.getElementById('btn-proceed-pay').click();
                    return;
                }
                hasNavigatedSearchDropdown = false;
                await handleBarcodeOrSearchSubmit(val);
            }
        });

        async function handleBarcodeOrSearchSubmit(val) {
            val = String(val || '').trim();
            if (!val) return;

            try {
                let products = [];
                const res = await fetch(`pos_api.php?action=search_products&q=${encodeURIComponent(val)}`);
                const data = await res.json();
                if (data.success && Array.isArray(data.data)) {
                    products = data.data;
                }

                if (!products || products.length === 0) {
                    alert(`No product found matching barcode or search term: "${val}"`);
                    searchInput.value = '';
                    searchDropdown.style.display = 'none';
                    currentSearchProducts = [];
                    selectedSearchIndex = -1;
                    searchInput.focus();
                    return;
                }

                // Check for exact barcode or SKU match first
                const exactMatch = findExactBarcodeProduct(products, val);

                if (exactMatch) {
                    addToCart(exactMatch);
                    searchInput.value = '';
                    searchDropdown.style.display = 'none';
                    currentSearchProducts = [];
                    selectedSearchIndex = -1;
                    hasNavigatedSearchDropdown = false;
                    searchInput.focus();
                } else if (products.length > 0) {
                    // Directly add the top matching product to cart on Enter
                    addToCart(products[0]);
                    searchInput.value = '';
                    searchDropdown.style.display = 'none';
                    currentSearchProducts = [];
                    selectedSearchIndex = -1;
                    hasNavigatedSearchDropdown = false;
                    searchInput.focus();
                }
            } catch (err) {
                console.error("Barcode submit error:", err);
            }
        }

        function updateProductSearchHighlight() {
            const items = searchDropdown.querySelectorAll('.search-item');
            items.forEach((item, idx) => {
                if (idx === selectedSearchIndex) {
                    item.classList.add('selected');
                    item.scrollIntoView({ block: 'nearest' });
                } else {
                    item.classList.remove('selected');
                }
            });
        }

        function renderSearchResults(products) {
            if (!products || products.length === 0) {
                searchDropdown.innerHTML = '<div class="search-item" style="color: var(--pos-text-muted); cursor: default;">No active products found matching search.</div>';
                searchDropdown.style.display = 'block';
                return;
            }

            let html = '';
            products.forEach((p, idx) => {
                const totalStock = (p.lots && p.lots.length > 0)
                    ? p.lots.reduce((sum, l) => sum + parseFloat(l.remaining_quantity || 0), 0)
                    : parseFloat(p.total_branch_stock || 0);

                const stockText = totalStock > 0 ? `<span style="color: #047857; font-weight:800;">Stock: ${totalStock}</span>` : `<span style="color: #dc2626; font-weight:800;">Out of Stock</span>`;
                const isSelected = idx === selectedSearchIndex ? 'selected' : '';
                html += `
                    <div class="search-item ${isSelected}" data-index="${idx}" onclick="selectProductFromSearchByIndex(${idx})">
                        <div>
                            <div style="font-weight: 800; color: var(--pos-text); font-size: 1.05rem;">${escapeHtml(p.product_name)}</div>
                            <div style="font-size: 0.8rem; color: var(--pos-text-muted);">BC: ${escapeHtml(p.barcode)} | SKU: ${escapeHtml(p.sku)} | Brand: ${escapeHtml(p.brand_name || 'N/A')}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-family: 'Outfit', sans-serif; font-weight: 900; color: var(--pos-primary); font-size: 1.15rem;">LKR ${parseFloat(p.default_price).toFixed(2)}</div>
                            <div style="font-size: 0.8rem;">${stockText}</div>
                        </div>
                    </div>
                `;
            });

            searchDropdown.innerHTML = html;
            searchDropdown.style.display = 'block';
        }

        function selectProductFromSearchByIndex(index) {
            const product = currentSearchProducts[index];
            if (!product) return;

            searchInput.value = '';
            searchDropdown.style.display = 'none';
            currentSearchProducts = [];
            selectedSearchIndex = -1;
            hasNavigatedSearchDropdown = false;

            addToCart(product);

            // Only refocus searchInput if lot selection modal did not open
            const isLotModalOpen = document.getElementById('modal-lot-selector').classList.contains('active');
            if (!isLotModalOpen) {
                searchInput.focus();
            } else {
                searchInput.blur();
            }
        }

        // Hide search dropdown on click outside
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !searchDropdown.contains(e.target)) {
                searchDropdown.style.display = 'none';
            }
        });

        // Cart Engine
        function addToCart(product) {
            if (!product) return;

            // Filter available lots on branch with positive remaining stock
            const availableLots = (product.lots || []).filter(l => parseFloat(l.remaining_quantity) > 0);

            if (availableLots.length > 1) {
                showAutomaticLotModal(product, availableLots);
                return;
            } else if (availableLots.length === 1) {
                addItemToCartWithLot(product, availableLots[0]);
                return;
            }

            // Fallback for zero-stock product: use attached fallback lot or auto-selected lot
            if (product.lots && product.lots.length > 0) {
                addItemToCartWithLot(product, product.lots[0]);
                return;
            }

            if (product.auto_selected_lot) {
                addItemToCartWithLot(product, product.auto_selected_lot);
                return;
            }

            // Fetch lots from server (backend returns fallback lot for 0-stock products)
            fetch(`pos_api.php?action=get_product_lots&product_id=${product.product_id}`)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data && res.data.length > 0) {
                        product.lots = res.data;
                        const posLots = res.data.filter(l => parseFloat(l.remaining_quantity) > 0);
                        if (posLots.length > 1) {
                            showAutomaticLotModal(product, posLots);
                        } else {
                            addItemToCartWithLot(product, res.data[0]);
                        }
                    } else {
                        const fallbackLot = {
                            lot_id: 0,
                            lot_number: 'LOT-AUTO',
                            remaining_quantity: 0,
                            selling_price: parseFloat(product.default_price || 0)
                        };
                        addItemToCartWithLot(product, fallbackLot);
                    }
                })
                .catch(err => {
                    console.error("Error fetching product lots:", err);
                    const fallbackLot = {
                        lot_id: 0,
                        lot_number: 'LOT-AUTO',
                        remaining_quantity: 0,
                        selling_price: parseFloat(product.default_price || 0)
                    };
                    addItemToCartWithLot(product, fallbackLot);
                });
        }

        function showAutomaticLotModal(product, lots) {
            lots = lots || [];
            if (lots.length === 0) {
                if (product.lots && product.lots.length > 0) {
                    addItemToCartWithLot(product, product.lots[0]);
                } else if (product.auto_selected_lot) {
                    addItemToCartWithLot(product, product.auto_selected_lot);
                }
                return;
            }
            if (lots.length === 1) {
                addItemToCartWithLot(product, lots[0]);
                return;
            }

            selectedLotIndex = 0;
            document.getElementById('lot-modal-title').innerText = `Select Available Lot for "${product.product_name}"`;
            const container = document.getElementById('lot-modal-body');
            
            let html = `
                <div style="font-size:0.85rem; color:var(--pos-text-muted); margin-bottom:1rem; font-weight:600;">
                    Product <strong>${escapeHtml(product.product_name)}</strong> has <strong>${lots.length} available stock lots</strong> in this branch. Please select a lot to add to cart:
                </div>
            `;

            lots.forEach((lot, idx) => {
                const remaining = parseFloat(lot.remaining_quantity);
                const price = parseFloat(lot.selling_price).toFixed(2);
                const lotNum = escapeHtml(lot.lot_number);
                const isSelected = idx === 0 ? 'selected' : '';

                let expBadge = '';
                if (lot.expiry_date) {
                    expBadge = `<div style="margin-top: 4px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                        <span style="display:inline-flex; align-items:center; gap:4px; font-size:0.75rem; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:2px 8px; border-radius:6px; font-weight:700;"><i class="fa-regular fa-clock"></i> Exp: ${lot.expiry_date}</span>
                        ${lot.batch_number ? `<span style="font-size:0.75rem; background:#f8fafc; color:#475569; border:1px solid #cbd5e1; padding:2px 8px; border-radius:6px; font-weight:700;">Batch: ${escapeHtml(lot.batch_number)}</span>` : ''}
                    </div>`;
                } else if (lot.batch_number) {
                    expBadge = `<div style="margin-top: 4px;"><span style="font-size:0.75rem; background:#f8fafc; color:#475569; border:1px solid #cbd5e1; padding:2px 8px; border-radius:6px; font-weight:700;">Batch: ${escapeHtml(lot.batch_number)}</span></div>`;
                }

                html += `
                    <div class="lot-card ${isSelected}" data-index="${idx}" onclick="confirmLotSelection(${product.product_id}, ${lot.lot_id})" style="border-radius:14px; padding:1.1rem; margin-bottom:0.75rem; border:1px solid #e4e4e7; transition:all 0.2s ease;">
                        <div style="display:flex; align-items:center; gap:0.9rem;">
                            <div style="width:42px; height:42px; border-radius:12px; background:#000000; color:#ffffff; display:flex; align-items:center; justify-content:center; font-size:1.15rem; font-weight:800;">
                                <i class="fa-solid fa-layer-group"></i>
                            </div>
                            <div>
                                <div style="font-weight: 800; font-size: 1.05rem; color: var(--pos-text);">${lotNum}</div>
                                <div style="font-size: 0.8rem; color: var(--pos-text-muted); font-weight:600;">
                                    Available Stock: <strong style="color:#047857;">${remaining} units</strong>
                                </div>
                                ${expBadge}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-family: 'Outfit', sans-serif; font-size: 1.35rem; font-weight: 900; color: #000000;">
                                LKR ${price}
                            </div>
                            <span style="display:inline-block; font-size:0.75rem; background:#000000; color:#ffffff; padding:3px 12px; border-radius:9999px; font-weight:800; margin-top:2px;">Select Lot →</span>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
            container.currentProduct = product;
            container.currentLots = lots;

            lastLotModalOpenTime = Date.now();
            openModal('modal-lot-selector');
            if (searchInput) searchInput.blur();
            updateLotCardHighlight();
        }

        function confirmLotSelection(productId, lotId) {
            lastModalClosedTime = Date.now();
            const container = document.getElementById('lot-modal-body');
            const product = container.currentProduct;
            const lots = container.currentLots;

            if (product && lots) {
                const chosenLot = lots.find(l => l.lot_id == lotId);
                if (chosenLot) {
                    addItemToCartWithLot(product, chosenLot);
                }
            }
            closeModal('modal-lot-selector');
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
        }

        function addItemToCartWithLot(product, selectedLot) {
            const maxStock = parseFloat(selectedLot.remaining_quantity) || 0;
            const isZeroStock = (maxStock <= 0);

            const existingIndex = cart.findIndex(i => i.product_id === product.product_id && i.lot_id === selectedLot.lot_id);
            if (existingIndex > -1) {
                const newQty = cart[existingIndex].quantity + 1;
                const existingItem = cart.splice(existingIndex, 1)[0];
                existingItem.quantity = newQty;
                cart.unshift(existingItem);
            } else {
                const itemPrice = (product.lots && product.lots.length > 1 && parseFloat(selectedLot.selling_price) > 0)
                    ? parseFloat(selectedLot.selling_price)
                    : parseFloat(product.default_price || selectedLot.selling_price || 0);

                cart.unshift({
                    product_id: product.product_id,
                    product_name: product.product_name,
                    sku: product.sku || product.barcode,
                    barcode: product.barcode,
                    lot_id: selectedLot.lot_id,
                    lot_number: selectedLot.lot_number,
                    lot_remaining_stock: maxStock,
                    is_zero_stock: isZeroStock,
                    all_lots: product.lots || [selectedLot],
                    quantity: 1.00,
                    original_price: itemPrice,
                    unit_price: itemPrice,
                    discount_value: ''
                });
            }

            renderCart();
            if (searchInput) searchInput.focus();
        }

        function parseDiscountJS(discountStr, baseAmount) {
            discountStr = String(discountStr || '').trim();
            baseAmount = parseFloat(baseAmount) || 0;
            if (!discountStr || baseAmount <= 0) {
                return {
                    type: 'none',
                    raw_value: '',
                    discount_amount: 0.00,
                    roundup_amount: 0.00,
                    total_discount: 0.00,
                    customer_facing_text: ''
                };
            }

            // Check round-up / added or deducted amount format e.g. "10%+25", "11%-12", "10+25", "10-25"
            const matchOffset = discountStr.match(/^(.+?)\s*([+-])\s*([0-9]+(?:\.[0-9]+)?)$/);
            if (matchOffset) {
                const basePart = matchOffset[1].trim();
                const operator = matchOffset[2];
                const offsetVal = parseFloat(matchOffset[3].trim()) || 0;

                const baseParsed = parseDiscountJS(basePart, baseAmount);

                let netDiscount = 0.00;
                let roundupAmount = 0.00;

                if (operator === '+') {
                    // + adds to discount amount (e.g. 10%+25 or 100+25)
                    netDiscount = Math.round((baseParsed.discount_amount + offsetVal) * 100) / 100;
                    roundupAmount = offsetVal;
                } else {
                    // - deducts from discount amount (e.g. 10%-25 or 100-25)
                    netDiscount = Math.round((baseParsed.discount_amount - offsetVal) * 100) / 100;
                    roundupAmount = -offsetVal;
                }

                netDiscount = Math.max(0, Math.min(netDiscount, baseAmount));

                return {
                    type: 'roundup',
                    raw_value: discountStr,
                    discount_amount: netDiscount,
                    roundup_amount: roundupAmount,
                    total_discount: netDiscount,
                    customer_facing_text: netDiscount.toFixed(2)
                };
            }

            // Percentage discount e.g. "10%"
            if (discountStr.endsWith('%')) {
                const pct = parseFloat(discountStr) || 0;
                const discAmount = Math.round((baseAmount * (pct / 100)) * 100) / 100;
                const pctFormatted = (Math.floor(pct) === pct) ? String(pct) : String(pct);
                return {
                    type: 'percentage',
                    raw_value: discountStr,
                    discount_amount: discAmount,
                    roundup_amount: 0.00,
                    total_discount: discAmount,
                    customer_facing_text: `${pctFormatted}%`
                };
            }

            // Fixed numeric discount e.g. "10"
            const fixedVal = parseFloat(discountStr) || 0;
            const discAmount = Math.round(Math.min(fixedVal, baseAmount) * 100) / 100;
            return {
                type: 'fixed',
                raw_value: discountStr,
                discount_amount: discAmount,
                roundup_amount: 0.00,
                total_discount: discAmount,
                customer_facing_text: fixedVal.toFixed(2)
            };
        }

        function buildCartRowHtml(item, index) {

            const itemSubtotal = item.unit_price * item.quantity;
            const parsedItemDisc = parseDiscountJS(item.discount_value, itemSubtotal);
            const itemPromo = parseFloat(item.promo_discount_amount) || 0.00;
            const totalLineDisc = (item.applied_rule_id && itemPromo > 0 && Math.abs(parsedItemDisc.total_discount - itemPromo) < 0.01)
                ? itemPromo
                : (parsedItemDisc.total_discount > 0 ? parsedItemDisc.total_discount : itemPromo);
            const lineTotalNum = Math.max(0, itemSubtotal - totalLineDisc);
            const lineTotal = lineTotalNum.toFixed(2);
            item.discount_amount = totalLineDisc;
            const isMultiLot = item.all_lots && item.all_lots.length > 1;

            const isLowStock = parseFloat(item.lot_remaining_stock) <= 5;
            const displayDiscValue = (item.discount_value !== undefined && item.discount_value !== null && String(item.discount_value).trim() !== '')
                ? item.discount_value
                : (totalLineDisc > 0 ? ((Math.floor(totalLineDisc) === totalLineDisc) ? String(totalLineDisc) : totalLineDisc.toFixed(2)) : '');

            return `
                <tr>
                    <td style="text-align: center; vertical-align: middle;">
                        <span class="cart-row-idx">${index + 1}</span>
                    </td>
                    <td style="vertical-align: middle;">
                        <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem; line-height: 1.35; letter-spacing: -0.01em;">
                            ${escapeHtml(item.product_name)}
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px; margin-top: 4px; flex-wrap: wrap;">
                            ${item.sku && item.sku !== item.barcode ? `
                                <span class="cart-barcode-pill" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-family: monospace; font-weight: 700;" title="SKU">
                                    <i class="fa-solid fa-tag" style="font-size: 0.68rem; opacity: 0.7;"></i> ${escapeHtml(item.sku)}
                                </span>
                            ` : ''}
                            <span class="cart-barcode-pill" title="Barcode">
                                <i class="fa-solid fa-barcode" style="font-size: 0.68rem; opacity: 0.7;"></i> ${escapeHtml(item.barcode)}
                            </span>
                            <span class="lot-badge-inline" onclick="openLotSelectorModal(${index})" title="${isMultiLot ? 'Click to change stock lot' : 'Active stock lot'}">
                                <i class="fa-solid fa-layer-group"></i> ${escapeHtml(item.lot_number)}
                                ${isMultiLot ? '<i class="fa-solid fa-chevron-down" style="font-size: 0.58rem; margin-left: 2px;"></i>' : ''}
                            </span>
                            ${(item.is_zero_stock || parseFloat(item.lot_remaining_stock) <= 0) ? `
                                <span style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-size: 10px; font-weight: 800; border-radius: 4px; padding: 1.5px 6px; display: inline-flex; align-items: center; gap: 3px;" title="This item has 0 inventory stock and will be automatically replenished upon sale finalization">
                                    <i class="fa-solid fa-bolt"></i> Auto-Stock
                                </span>
                            ` : ''}
                        </div>
                    </td>
                    <td style="text-align: center; vertical-align: middle;">
                        <div style="display: inline-flex; flex-direction: column; align-items: center; gap: 3px;">
                            ${(item.is_gift_voucher || item.sku === 'SYS-GIFTCARD') ? `
                                <div class="qty-controls">
                                    <input type="number" id="cart-item-qty-${index}" class="qty-input item-qty-input" value="1" disabled style="background: #f8fafc; color: #64748b; cursor: not-allowed;" title="Gift Voucher quantity is fixed to 1 per voucher code">
                                </div>
                                <div class="cart-avail-badge" style="background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe;" title="Gift Voucher Card">
                                    <span class="avail-dot" style="background: #2563eb;"></span>
                                    <span>Voucher</span>
                                </div>
                            ` : `
                                <div class="qty-controls">
                                    <button type="button" class="btn-qty" onclick="updateItemQty(${index}, -1)" title="Decrease Qty">-</button>
                                    <input type="number" id="cart-item-qty-${index}" class="qty-input item-qty-input" value="${item.quantity}" min="1" step="1" oninput="validateQtyRealtime(this, ${index})" onchange="setItemQty(${index}, this.value)">
                                    <button type="button" class="btn-qty" onclick="updateItemQty(${index}, 1)" title="Increase Qty">+</button>
                                </div>
                                ${(item.is_zero_stock || parseFloat(item.lot_remaining_stock) <= 0) ? `
                                    <div class="cart-avail-badge" style="background: #fff1f2; color: #e11d48; border-color: #fecdd3;" title="Stock is currently zero or negative; sale recorded with negative inventory">
                                        <span class="avail-dot" style="background: #e11d48;"></span>
                                        <span>${parseFloat(item.lot_remaining_stock) < 0 ? item.lot_remaining_stock : '0'} avail</span>
                                    </div>
                                ` : `
                                    <div class="cart-avail-badge" title="Available stock in current lot">
                                        <span class="avail-dot" ${isLowStock ? 'style="background: #f59e0b;"' : ''}></span>
                                        <span>${item.lot_remaining_stock} avail</span>
                                    </div>
                                `}
                            `}
                        </div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <div style="display: flex; justify-content: flex-end;">
                            <input type="number" class="price-override-input" value="${item.unit_price.toFixed(2)}" step="0.50" 
                                   ${(!CAN_OVERRIDE_PRICE || item.is_gift_voucher || item.sku === 'SYS-GIFTCARD') ? 'disabled' : ''} onchange="setItemPrice(${index}, this.value)">
                        </div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 2px;">
                            <input type="text" id="cart-item-disc-${index}" class="item-discount-input" value="${escapeHtml(displayDiscValue)}" placeholder="${(item.is_gift_voucher || item.sku === 'SYS-GIFTCARD') ? 'N/A' : '0 / %'}" 
                                   ${(!CAN_DISCOUNT || item.is_gift_voucher || item.sku === 'SYS-GIFTCARD') ? 'disabled' : ''} oninput="validateDiscountRealtime(this, ${index})" onchange="setItemDiscount(${index}, this.value)">
                            <div id="cart-item-disc-amount-${index}" style="font-size: 11px; font-weight: 800; color: #dc2626; margin-top: 2px; white-space: nowrap; ${totalLineDisc > 0 ? '' : 'display: none;'}">- LKR ${totalLineDisc.toFixed(2)}</div>
                            ${(item.promo_name && totalLineDisc > 0 && !item.is_manual_override) ? `
                                <div style="display: flex; align-items: center; gap: 3px; margin-top: 2px;">
                                    <span style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; font-size: 9.5px; font-weight: 800; border-radius: 999px; padding: 1px 7px; display: inline-flex; align-items: center; gap: 3px; white-space: nowrap;" title="${escapeHtml(item.promo_name)}">
                                        <i class="fa-solid fa-tag fa-2xs"></i> ${escapeHtml(item.promo_name)}
                                    </span>
                                </div>
                            ` : ''}
                        </div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <div style="font-family: 'Outfit', sans-serif; font-weight: 900; color: #0f172a; font-size: 1.05rem; white-space: nowrap; letter-spacing: -0.01em;">
                            <span style="font-size: 0.72rem; font-weight: 800; color: #64748b; margin-right: 2px;">LKR</span> <span id="cart-item-linetotal-${index}">${lineTotal}</span>
                        </div>
                    </td>
                    <td style="text-align: center; vertical-align: middle;">
                        <button type="button" class="btn-cart-delete" onclick="removeFromCart(${index})" title="Remove ${escapeHtml(item.product_name)}">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </td>
                </tr>
            `;
        }

        function renderCart() {
            if (cart.length === 0) {
                cartTableBody.innerHTML = `
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 4rem 1rem; color: var(--pos-text-muted);">
                            <i class="fa-solid fa-cart-shopping fa-3x" style="margin-bottom: 1rem; opacity: 0.2;"></i>
                            <p style="font-size: 1.1rem; font-weight: 800; color:#0f172a;">Your Cart is Empty</p>
                            <p style="font-size: 0.85rem; margin-top: 4px;">Scan a barcode or type a product name to begin billing.</p>
                        </td>
                    </tr>
                `;
                calculateTotals();
                return;
            }

            let html = '';
            cart.forEach((item, index) => {
                html += buildCartRowHtml(item, index);
            });

            cartTableBody.innerHTML = html;
            calculateTotals();
        }

        function renderCartRowsOnly() {
            if (!cartTableBody || cart.length === 0) return;
            let html = '';
            cart.forEach((item, index) => {
                html += buildCartRowHtml(item, index);
            });
            cartTableBody.innerHTML = html;
        }

        function validateQtyRealtime(inputEl, index) {
            const item = cart[index];
            if (!item) return;
            const entered = parseFloat(inputEl.value);
            if (!isNaN(entered) && entered > 0) {
                item.quantity = entered;
                calculateTotals();
            }
        }

        function updateItemQty(index, delta) {
            const item = cart[index];
            if (!item) return;
            const newQty = item.quantity + delta;
            if (newQty <= 0) {
                removeFromCart(index);
                return;
            }
            item.quantity = newQty;
            renderCart();
        }

        function setItemQty(index, value) {
            const item = cart[index];
            if (!item) return;
            const qty = parseFloat(value);
            if (isNaN(qty) || qty <= 0) {
                removeFromCart(index);
                return;
            }
            item.quantity = qty;
            renderCart();
        }

        function setItemPrice(index, value) {
            const price = parseFloat(value);
            if (isNaN(price) || price < 0) {
                alert("Invalid unit price.");
                return;
            }
            cart[index].unit_price = price;
            cart[index].original_price = price;
            renderCart();
        }

        function validateDiscountRealtime(inputEl, index) {
            const item = cart[index];
            if (!item) return;
            const val = inputEl.value.trim();
            item.discount_value = val;
            item.is_manual_override = true;
            item.promo_discount_amount = 0;
            item.applied_rule_id = null;
            item.promo_name = null;

            const itemSubtotal = item.unit_price * item.quantity;
            const parsed = parseDiscountJS(val, itemSubtotal);
            item.discount_amount = parsed.total_discount;

            const discAmtEl = document.getElementById(`cart-item-disc-amount-${index}`);
            if (discAmtEl) {
                if (parsed.total_discount > 0) {
                    discAmtEl.innerText = `- LKR ${parsed.total_discount.toFixed(2)}`;
                    discAmtEl.style.display = 'block';
                } else {
                    discAmtEl.style.display = 'none';
                }
            }

            const lineTotalEl = document.getElementById(`cart-item-linetotal-${index}`);
            if (lineTotalEl) {
                const lineTotalNum = Math.max(0, itemSubtotal - parsed.total_discount);
                lineTotalEl.innerText = lineTotalNum.toFixed(2);
            }

            calculateTotalsOnly();
        }

        function setItemDiscount(index, value) {
            const item = cart[index];
            if (!item) return;
            const trimmed = value.trim();
            item.is_manual_override = true;
            item.promo_discount_amount = 0;
            item.applied_rule_id = null;
            item.promo_name = null;
            if (trimmed.includes('%') || trimmed.includes('+') || (trimmed.includes('-') && !trimmed.startsWith('-'))) {
                const itemSubtotal = item.unit_price * item.quantity;
                const parsed = parseDiscountJS(trimmed, itemSubtotal);
                item.discount_value = parsed.total_discount > 0 ? ((Math.floor(parsed.total_discount) === parsed.total_discount) ? String(parsed.total_discount) : parsed.total_discount.toFixed(2)) : '';
                item.discount_amount = parsed.total_discount;
            } else {
                item.discount_value = trimmed;
            }
            renderCart();
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            renderCart();
        }

        let currentPayableTotal = 0.00;
        let currentSubtotal = 0.00;
        let currentTotalDiscount = 0.00;
        let currentPromoDiscount = 0.00;
        let activeCouponCode = '';
        let currentAppliedPromotions = [];
        let promoEvalTimer = null;

        // Promotion Confirmation & Dismissal State
        let confirmedPromoKey = null;
        let declinedPromoKey = null;
        let pendingPromotionData = null;
        let pendingPromoKey = null;
        let promoChoiceIndex = 1; // 0 = Cancel, 1 = Apply
        let lastPromoModalOpenTime = 0;

        function updatePromoChoiceHighlight() {
            const btnApply = document.getElementById('btn-promo-apply');
            const btnCancel = document.getElementById('btn-promo-cancel');
            if (promoChoiceIndex === 1) {
                if (btnApply) {
                    btnApply.style.border = '2px solid #38bdf8';
                    btnApply.style.boxShadow = '0 0 0 3px rgba(56, 189, 248, 0.35)';
                    try { btnApply.focus(); } catch (e) {}
                }
                if (btnCancel) {
                    btnCancel.style.border = '1.5px solid #cbd5e1';
                    btnCancel.style.boxShadow = 'none';
                }
            } else {
                if (btnCancel) {
                    btnCancel.style.border = '2px solid #dc2626';
                    btnCancel.style.boxShadow = '0 0 0 3px rgba(220, 38, 38, 0.2)';
                    try { btnCancel.focus(); } catch (e) {}
                }
                if (btnApply) {
                    btnApply.style.border = 'none';
                    btnApply.style.boxShadow = '0 4px 12px rgba(15, 23, 42, 0.2)';
                }
            }
        }

        function handlePromoButtonKey(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                if (promoChoiceIndex === 1) {
                    confirmApplyPromotion();
                } else {
                    dismissPromotionPrompt();
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                dismissPromotionPrompt();
            } else if (e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Tab') {
                e.preventDefault();
                e.stopPropagation();
                promoChoiceIndex = (promoChoiceIndex === 1) ? 0 : 1;
                updatePromoChoiceHighlight();
            }
        }

        function updatePromoSummaryUI(promoDiscount, totalSavings, promotions, isAvailableNotApplied = false) {
            const promoRow = document.getElementById('summary-promo-row');
            const promoVal = document.getElementById('summary-promo-val');
            const promoAvailableRow = document.getElementById('summary-promo-available-row');
            const promoAvailableText = document.getElementById('summary-promo-available-text');
            const savingsRow = document.getElementById('summary-savings-row');
            const savingsVal = document.getElementById('summary-savings-val');
            const badgeContainer = document.getElementById('applied-promos-container');
            const badgeList = document.getElementById('applied-promos-badges');

            if (promoDiscount > 0) {
                if (promoRow) promoRow.style.display = 'flex';
                if (promoVal) promoVal.innerText = `- LKR ${promoDiscount.toFixed(2)}`;
                if (promoAvailableRow) promoAvailableRow.style.display = 'none';
            } else {
                if (promoRow) promoRow.style.display = 'none';
                if (isAvailableNotApplied && totalSavings > 0) {
                    if (promoAvailableRow) promoAvailableRow.style.display = 'flex';
                    if (promoAvailableText) promoAvailableText.innerHTML = `<i class="fa-solid fa-gift"></i> Promo Available (Save LKR ${totalSavings.toFixed(2)})`;
                } else {
                    if (promoAvailableRow) promoAvailableRow.style.display = 'none';
                }
            }

            if (totalSavings > 0 && promoDiscount > 0) {
                if (savingsRow) savingsRow.style.display = 'flex';
                if (savingsVal) savingsVal.innerText = `LKR ${totalSavings.toFixed(2)}`;
            } else {
                if (savingsRow) savingsRow.style.display = 'none';
            }

            if (badgeContainer && badgeList) {
                if (promoDiscount > 0 && promotions && promotions.length > 0) {
                    badgeContainer.style.display = 'block';
                    badgeList.innerHTML = promotions.map(p => `
                        <span onclick="promptPromotionModal()" style="background: #f1f5f9; border: 1px solid #cbd5e1; color: #0f172a; font-size: 10.5px; font-weight: 700; border-radius: 999px; padding: 2px 9px; display: inline-flex; align-items: center; gap: 4px; cursor: pointer; transition: all 0.15s ease;" title="Click to view or switch payment method offer">
                            <i class="fa-solid fa-sparkles fa-xs" style="color: #0284c7;"></i> ${escapeHtml(p.name)}${p.payment_method ? ` (${escapeHtml(p.payment_method)})` : ''}: -LKR ${parseFloat(p.total_savings).toFixed(2)}
                            <i class="fa-solid fa-pen-to-square ms-1" style="font-size: 9px; color: #64748b;"></i>
                        </span>
                    `).join('');
                } else {
                    badgeContainer.style.display = 'none';
                    badgeList.innerHTML = '';
                }
            }
        }

        function applyCouponCode() {
            const input = document.getElementById('summary-coupon-input');
            const code = input ? input.value.trim().toUpperCase() : '';
            if (!code) {
                activeCouponCode = '';
                calculateTotals();
                return;
            }
            fetch(`pos_api.php?action=validate_coupon&coupon_code=${encodeURIComponent(code)}&customer_id=${currentCustomer ? currentCustomer.id : 1}`)
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data && res.data.valid) {
                        activeCouponCode = code;
                        calculateTotals();
                    } else {
                        alert(res.message || (res.data ? res.data.message : 'Invalid or expired coupon code.'));
                        if (input) input.value = activeCouponCode;
                    }
                })
                .catch(err => {
                    alert("Coupon validation error: " + err.message);
                });
        }

        function evaluatePromotionsRealtime() {
            if (cart.length === 0) {
                currentAppliedPromotions = [];
                currentPromoDiscount = 0;
                pendingPromotionData = null;
                confirmedPromoKey = null;
                declinedPromoKey = null;
                cart.forEach(it => {
                    it.promo_discount_amount = 0;
                    it.applied_rule_id = null;
                    it.promo_name = null;
                });
                closeModal('modal-promotion-confirm');
                updatePromoSummaryUI(0, 0, []);
                calculateTotalsOnly();
                return;
            }

            const payload = {
                action: 'evaluate_discounts',
                items: cart.map(it => ({
                    product_id: it.product_id,
                    lot_id: it.lot_id,
                    quantity: it.quantity,
                    original_price: it.original_price || it.unit_price,
                    unit_price: it.unit_price,
                    discount_value: it.is_manual_override ? it.discount_value : ''
                })),
                customer_id: currentCustomer ? currentCustomer.id : 1,
                coupon_code: typeof activeCouponCode !== 'undefined' ? activeCouponCode : '',
                payment_method: (typeof activePaymentMethod !== 'undefined' && activePaymentMethod) ? activePaymentMethod : 'Cash',
                manual_invoice_discount: summaryDiscountInput ? summaryDiscountInput.value.trim() : ''
            };

            fetch('pos_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success && res.data) {
                    const data = res.data;
                    const promos = data.applied_promotions || [];
                    const promoDiscount = parseFloat(data.total_promo_discount) || 0.00;

                    if (promos.length === 0 || promoDiscount <= 0) {
                        currentAppliedPromotions = [];
                        currentPromoDiscount = 0;
                        pendingPromotionData = null;
                        confirmedPromoKey = null;
                        declinedPromoKey = null;
                        let itemsUpdated = false;
                        cart.forEach(it => {
                            if (it.promo_discount_amount > 0 || it.applied_rule_id) {
                                it.promo_discount_amount = 0;
                                it.applied_rule_id = null;
                                it.promo_name = null;
                                if (!it.is_manual_override) {
                                    it.discount_value = '';
                                    it.discount_amount = 0;
                                }
                                itemsUpdated = true;
                            }
                        });
                        if (itemsUpdated) renderCartRowsOnly();
                        updatePromoSummaryUI(0, 0, []);
                        calculateTotalsOnly();
                        return;
                    }

                    // Key promotions by rule identity AND the set of eligible products/lots
                    const promoItemSignatures = [];
                    let hasInvoicePromo = false;
                    if (data.cart_items && Array.isArray(data.cart_items)) {
                        data.cart_items.forEach(ci => {
                            if ((ci.promo_discount && parseFloat(ci.promo_discount) > 0.001) || ci.applied_rule_id) {
                                promoItemSignatures.push(`${ci.product_id}_${ci.lot_id || 0}`);
                            }
                        });
                    }
                    if (promos.some(p => p.rule_type === 'invoice')) {
                        hasInvoicePromo = true;
                    }
                    promoItemSignatures.sort();
                    const promoRulesKey = promos.map(p => String(p.rule_id || p.rule_code || p.name)).sort().join('|');
                    const promoKey = `${promoRulesKey}::items[${promoItemSignatures.join(',')}]${hasInvoicePromo ? '::inv' : ''}`;

                    const modalConfirm = document.getElementById('modal-promotion-confirm');
                    const isModalConfirmOpen = modalConfirm && modalConfirm.classList.contains('active');

                    if (isModalConfirmOpen) {
                        // Modal is currently visible to cashier: refresh prompt data and offers in real time
                        pendingPromotionData = data;
                        pendingPromoKey = promoKey;
                        showPromotionPromptModal(data);
                    } else if (confirmedPromoKey === promoKey) {
                        // Confirmed by cashier: automatically update and apply to cart for increased/decreased QTY
                        pendingPromotionData = data;
                        pendingPromoKey = promoKey;
                        applyPromotionDataToCart(data);
                    } else if (declinedPromoKey === promoKey) {
                        // Declined by cashier: DO NOT re-prompt, DO NOT overwrite previously confirmed discounts on items
                        pendingPromotionData = data;
                        pendingPromoKey = promoKey;
                        let activePromoTotal = 0.00;
                        cart.forEach(it => {
                            activePromoTotal += (parseFloat(it.promo_discount_amount) || 0.00);
                        });
                        currentPromoDiscount = activePromoTotal;
                        const totalAvailableSavings = parseFloat(data.total_savings) || 0;
                        updatePromoSummaryUI(currentPromoDiscount, totalAvailableSavings, currentAppliedPromotions, currentPromoDiscount < totalAvailableSavings);
                        calculateTotalsOnly();
                    } else {
                        // NEW ELIGIBLE PROMOTION: Prompt cashier once to confirm or cancel
                        pendingPromotionData = data;
                        pendingPromoKey = promoKey;
                        showPromotionPromptModal(data);
                    }
                }
            })
            .catch(err => {
                console.error("Promotion evaluation error:", err);
            });
        }

        function showPromotionPromptModal(data) {
            const promos = data.applied_promotions || [];
            if (promos.length === 0) return;

            const primaryPromo = promos[0];
            const titleEl = document.getElementById('promo-modal-title');
            const savingsEl = document.getElementById('promo-modal-savings-badge');
            const scopeEl = document.getElementById('promo-modal-scope');
            const descEl = document.getElementById('promo-modal-desc');

            const totalSavings = parseFloat(data.total_savings || data.total_promo_discount || 0);

            if (titleEl) {
                if (promos.length === 1) {
                    titleEl.textContent = primaryPromo.name || 'Special Promotion';
                } else {
                    titleEl.textContent = `${promos.length} Promotions Available`;
                }
            }

            if (savingsEl) {
                savingsEl.textContent = `Save LKR ${totalSavings.toFixed(2)}`;
            }

            if (scopeEl) {
                scopeEl.textContent = promos.map(p => p.name).join(' + ');
            }

            if (descEl) {
                const count = promos.reduce((sum, p) => sum + (p.items_count || 1), 0);
                descEl.textContent = `Eligible for ${count} item(s) in cart. Applying will save LKR ${totalSavings.toFixed(2)}.`;
            }

            // Render payment method offers selector if configured on this promotion
            const offersSection = document.getElementById('promo-payment-offers-section');
            const offersList = document.getElementById('promo-payment-offers-list');
            const payOffers = (primaryPromo && Array.isArray(primaryPromo.available_payment_offers) && primaryPromo.available_payment_offers.length > 0)
                ? primaryPromo.available_payment_offers
                : ((primaryPromo && Array.isArray(primaryPromo.payment_discounts)) ? primaryPromo.payment_discounts : []);

            if (offersSection && offersList) {
                if (payOffers.length > 0) {
                    offersSection.style.display = 'block';
                    let offersHtml = '';
                    const curMethod = (activePaymentMethod || 'Cash').toLowerCase();

                    payOffers.forEach(po => {
                        const m = po.payment_method;
                        const isMatch = (m.toLowerCase() === curMethod);
                        let iconHtml = '<i class="fa-solid fa-money-bill-wave"></i>';
                        if (m.toLowerCase() === 'card') iconHtml = '<i class="fa-solid fa-credit-card"></i>';
                        else if (m.toLowerCase() === 'bank') iconHtml = '<i class="fa-solid fa-building-columns"></i>';
                        else if (m.toLowerCase() === 'credit') iconHtml = '<i class="fa-solid fa-user-clock"></i>';
                        else if (m.toLowerCase() === 'koko') iconHtml = '<i class="fa-solid fa-mobile-screen"></i>';
                        else if (m.toLowerCase() === 'cheque') iconHtml = '<i class="fa-solid fa-money-check"></i>';

                        const savingsVal = (typeof po.total_savings !== 'undefined') ? parseFloat(po.total_savings) : parseFloat(po.estimated_savings || 0);
                        const savingsDisplay = savingsVal > 0
                            ? `Save LKR ${savingsVal.toFixed(2)}`
                            : (po.discount_mode === 'percentage' ? `${po.discount_value}% OFF` : `LKR ${parseFloat(po.discount_value).toFixed(2)} OFF`);

                        const activeStyle = isMatch 
                            ? 'background: #0f172a; color: #ffffff; border: 2px solid #0f172a; box-shadow: 0 4px 10px rgba(15, 23, 42, 0.18);' 
                            : 'background: #ffffff; color: #1e293b; border: 1.5px solid #cbd5e1;';
                        const badgeColor = isMatch ? 'color: #38bdf8;' : 'color: #16a34a;';

                        offersHtml += `
                            <button type="button" class="promo-pm-choice-btn" data-method="${escapeHtml(m)}" onclick="selectPromoPaymentOffer('${escapeHtml(m)}')" style="padding: 9px 12px; border-radius: 12px; cursor: pointer; text-align: left; transition: all 0.15s; ${activeStyle}">
                                <div style="display: flex; align-items: center; gap: 6px; font-weight: 800; font-size: 0.85rem;">
                                    ${iconHtml}
                                    <span>${escapeHtml(m)} Offer</span>
                                </div>
                                <div class="promo-pm-savings-text" style="font-size: 0.78rem; font-weight: 800; margin-top: 3px; ${badgeColor}">
                                    ${savingsDisplay}
                                </div>
                            </button>
                        `;
                    });

                    offersList.innerHTML = offersHtml;
                } else {
                    offersSection.style.display = 'none';
                    offersList.innerHTML = '';
                }
            }

            const modalEl = document.getElementById('modal-promotion-confirm');
            const isAlreadyOpen = modalEl && modalEl.classList.contains('active');
            if (!isAlreadyOpen) {
                promoChoiceIndex = 1; // Default to Apply
                lastPromoModalOpenTime = Date.now();
                openModal('modal-promotion-confirm');
                if (searchInput) searchInput.blur();
                setTimeout(() => {
                    updatePromoChoiceHighlight();
                }, 60);
            }
        }

        function selectPromoPaymentOffer(method) {
            activePaymentMethod = method;

            // Update UI buttons styling
            document.querySelectorAll('.promo-pm-choice-btn').forEach(btn => {
                const bMethod = btn.getAttribute('data-method');
                const savingsEl = btn.querySelector('.promo-pm-savings-text');
                if (bMethod && bMethod.toLowerCase() === method.toLowerCase()) {
                    btn.style.background = '#0f172a';
                    btn.style.color = '#ffffff';
                    btn.style.border = '2px solid #0f172a';
                    btn.style.boxShadow = '0 4px 10px rgba(15, 23, 42, 0.18)';
                    if (savingsEl) savingsEl.style.color = '#38bdf8';
                } else {
                    btn.style.background = '#ffffff';
                    btn.style.color = '#1e293b';
                    btn.style.border = '1.5px solid #cbd5e1';
                    btn.style.boxShadow = 'none';
                    if (savingsEl) savingsEl.style.color = '#16a34a';
                }
            });

            // Synchronize active button in payment modal
            document.querySelectorAll('.payment-method-btn').forEach(btn => {
                if (btn.getAttribute('data-method') === method) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });

            // Re-evaluate discount via pos_api.php for this specific payment method
            const payload = {
                action: 'evaluate_discounts',
                items: cart.map(it => ({
                    product_id: it.product_id,
                    lot_id: it.lot_id,
                    quantity: it.quantity,
                    original_price: it.original_price || it.unit_price,
                    unit_price: it.unit_price,
                    discount_value: it.is_manual_override ? it.discount_value : ''
                })),
                customer_id: currentCustomer ? currentCustomer.id : 1,
                coupon_code: typeof activeCouponCode !== 'undefined' ? activeCouponCode : '',
                payment_method: method,
                manual_invoice_discount: summaryDiscountInput ? summaryDiscountInput.value.trim() : ''
            };

            fetch('pos_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(res => {
                if (res.success && res.data) {
                    pendingPromotionData = res.data;
                    const totalSavings = parseFloat(res.data.total_savings || res.data.total_promo_discount || 0);
                    const savingsEl = document.getElementById('promo-modal-savings-badge');
                    const descEl = document.getElementById('promo-modal-desc');
                    if (savingsEl) savingsEl.textContent = `Save LKR ${totalSavings.toFixed(2)}`;
                    if (descEl) descEl.textContent = `Eligible for ${cart.length} item(s) in cart. Applying will save LKR ${totalSavings.toFixed(2)} (${method} Offer).`;
                }
            })
            .catch(err => {
                console.error("Failed to re-evaluate promo offer for " + method, err);
            });
        }

        function confirmApplyPromotion() {
            if (!pendingPromotionData) {
                closeModal('modal-promotion-confirm');
                lastModalClosedTime = Date.now();
                return;
            }
            lastModalClosedTime = Date.now();
            confirmedPromoKey = pendingPromoKey;
            declinedPromoKey = null;
            applyPromotionDataToCart(pendingPromotionData);
            closeModal('modal-promotion-confirm');
            setTimeout(() => {
                if (searchInput && !document.querySelector('.pos-modal.active')) {
                    searchInput.focus();
                }
            }, 200);
        }

        function dismissPromotionPrompt() {
            lastModalClosedTime = Date.now();
            declinedPromoKey = pendingPromoKey;
            closeModal('modal-promotion-confirm');

            // Retain discounts on items that already had confirmed promotional discounts applied
            let activePromoTotal = 0.00;
            cart.forEach(it => {
                activePromoTotal += (parseFloat(it.promo_discount_amount) || 0.00);
            });
            currentPromoDiscount = activePromoTotal;

            if (currentPromoDiscount <= 0.001) {
                confirmedPromoKey = null;
                currentAppliedPromotions = [];
            }

            renderCartRowsOnly();
            const totalAvailableSavings = pendingPromotionData ? (parseFloat(pendingPromotionData.total_savings) || 0) : 0;
            updatePromoSummaryUI(currentPromoDiscount, totalAvailableSavings, currentAppliedPromotions, currentPromoDiscount < totalAvailableSavings);
            calculateTotalsOnly();
            setTimeout(() => {
                if (searchInput && !document.querySelector('.pos-modal.active')) {
                    searchInput.focus();
                }
            }, 200);
        }

        function promptPromotionModal() {
            if (pendingPromotionData) {
                showPromotionPromptModal(pendingPromotionData);
            }
        }

        function cancelAppliedPromotion() {
            if (!confirm("Remove promotional discount from this bill?")) return;
            declinedPromoKey = confirmedPromoKey;
            confirmedPromoKey = null;
            currentAppliedPromotions = [];
            currentPromoDiscount = 0;
            cart.forEach(it => {
                it.promo_discount_amount = 0;
                it.applied_rule_id = null;
                it.promo_name = null;
                if (!it.is_manual_override) {
                    it.discount_value = '';
                    it.discount_amount = 0;
                }
            });
            renderCartRowsOnly();
            updatePromoSummaryUI(0, pendingPromotionData ? (parseFloat(pendingPromotionData.total_savings) || 0) : 0, [], true);
            calculateTotalsOnly();
            searchInput.focus();
        }

        function applyPromotionDataToCart(data) {
            currentAppliedPromotions = data.applied_promotions || [];
            currentPromoDiscount = parseFloat(data.total_promo_discount) || 0.00;

            let itemsUpdated = false;
            if (data.cart_items && Array.isArray(data.cart_items)) {
                data.cart_items.forEach((evItem, idx) => {
                    if (cart[idx]) {
                        const promoAmt = parseFloat(evItem.promo_discount) || 0;
                        const rId = evItem.applied_rule_id || null;
                        const pName = evItem.applied_promo_name || null;
                        if (cart[idx].promo_discount_amount !== promoAmt || cart[idx].applied_rule_id !== rId) {
                            cart[idx].promo_discount_amount = promoAmt;
                            cart[idx].applied_rule_id = rId;
                            cart[idx].promo_name = pName;
                            itemsUpdated = true;
                        }
                        if (promoAmt > 0 && !cart[idx].is_manual_override) {
                            const discStr = (Math.floor(promoAmt) === promoAmt) ? String(promoAmt) : promoAmt.toFixed(2);
                            if (cart[idx].discount_value !== discStr) {
                                cart[idx].discount_value = discStr;
                                cart[idx].discount_amount = promoAmt;
                                itemsUpdated = true;
                            }
                        } else if (promoAmt <= 0 && !cart[idx].is_manual_override && cart[idx].discount_value !== '') {
                            cart[idx].discount_value = '';
                            cart[idx].discount_amount = 0;
                            itemsUpdated = true;
                        }
                    }
                });
            }

            if (itemsUpdated) {
                renderCartRowsOnly();
            }

            updatePromoSummaryUI(currentPromoDiscount, parseFloat(data.total_savings) || 0, currentAppliedPromotions, false);

            if (data.final_payable !== undefined) {
                currentPayableTotal = parseFloat(data.final_payable);
                if (summaryPayable) summaryPayable.innerText = `LKR ${currentPayableTotal.toFixed(2)}`;
            }

            calculateTotalsOnly();

            // Refresh payment modal values if payment modal is open
            const payModal = document.getElementById('modal-payment');
            if (payModal && payModal.classList.contains('active')) {
                const payModalTotal = document.getElementById('pay-modal-total');
                const payModalDiscount = document.getElementById('pay-modal-discount');
                if (payModalTotal) payModalTotal.innerText = `LKR ${currentPayableTotal.toFixed(2)}`;
                if (payModalDiscount && summaryDiscountVal) payModalDiscount.innerText = summaryDiscountVal.innerText;
                const splitInput = document.getElementById('pay-split-amount-input');
                const remDue = typeof getRemainingDue === 'function' ? getRemainingDue() : currentPayableTotal;
                if (splitInput && (!paymentAllocations || paymentAllocations.length === 0)) {
                    splitInput.value = remDue > 0 ? remDue.toFixed(2) : '0.00';
                }
                const cashGiven = document.getElementById('pay-cash-given-input');
                if (cashGiven && activePaymentMethod === 'Cash' && (!paymentAllocations || paymentAllocations.length === 0)) {
                    cashGiven.value = remDue > 0 ? remDue.toFixed(2) : '0.00';
                    if (typeof calculateCashBalance === 'function') calculateCashBalance();
                }
                if (typeof updatePaymentSummary === 'function') updatePaymentSummary();
            }
        }

        function calculateTotalsOnly() {
            let grossSubtotal = 0.00;
            let netSubtotal = 0.00;
            let eligibleSubtotal = 0.00;
            let totalItemDiscounts = 0.00;
            cart.forEach(item => {
                const itemSubtotal = item.unit_price * item.quantity;
                const parsedItemDisc = parseDiscountJS(item.discount_value, itemSubtotal);
                const itemPromo = parseFloat(item.promo_discount_amount) || 0.00;
                const lineDisc = (item.applied_rule_id && itemPromo > 0 && Math.abs(parsedItemDisc.total_discount - itemPromo) < 0.01)
                    ? itemPromo
                    : (parsedItemDisc.total_discount > 0 ? parsedItemDisc.total_discount : itemPromo);

                totalItemDiscounts += lineDisc;
                const lineTotal = Math.max(0, itemSubtotal - lineDisc);
                grossSubtotal += itemSubtotal;
                netSubtotal += lineTotal;

                // Rule: If item wise discount added inline from cart, item has promo discount, or item is a gift voucher, do not include invoice discount for that item!
                const hasItemDisc = (lineDisc > 0 || (String(item.discount_value || '').trim() !== ''));
                const hasPromoDisc = (itemPromo > 0.001 || Boolean(item.applied_rule_id));
                const isGift = Boolean(item.is_gift_voucher || item.is_gift_card || item.sku === 'SYS-GIFTCARD');
                if (!hasItemDisc && !hasPromoDisc && !isGift) {
                    eligibleSubtotal += lineTotal;
                }
            });

            currentSubtotal = grossSubtotal;
            if (summarySubtotal) summarySubtotal.innerText = `LKR ${grossSubtotal.toFixed(2)}`;

            const invDiscountStr = summaryDiscountInput ? summaryDiscountInput.value.trim() : '';
            const parsedInvDisc = parseDiscountJS(invDiscountStr, eligibleSubtotal);
            currentTotalDiscount = parsedInvDisc.total_discount;
            currentPayableTotal = Math.max(0, netSubtotal - currentTotalDiscount);

            const allDiscounts = totalItemDiscounts + currentTotalDiscount;
            if (summaryDiscountVal) {
                summaryDiscountVal.innerText = (allDiscounts >= 0 ? `- LKR ` : `+ LKR `) + Math.abs(allDiscounts).toFixed(2);
            }
            const creditNotesTotalOnly = (typeof appliedCreditNotes !== 'undefined' && appliedCreditNotes.length > 0)
                ? appliedCreditNotes.reduce((s, c) => s + (parseFloat(c.amount) || 0), 0) : 0;
            const netPayableOnly = Math.max(0, currentPayableTotal - creditNotesTotalOnly);
            if (summaryPayable) summaryPayable.innerText = `LKR ${netPayableOnly.toFixed(2)}`;

            updateInvoiceDiscountPreview(parsedInvDisc, invDiscountStr);
        }

        function calculateTotals() {
            let grossSubtotal = 0.00;
            let netSubtotal = 0.00;
            let eligibleSubtotal = 0.00;
            let totalItemDiscounts = 0.00;
            cart.forEach(item => {
                const itemSubtotal = item.unit_price * item.quantity;
                const parsedItemDisc = parseDiscountJS(item.discount_value, itemSubtotal);
                const itemPromo = parseFloat(item.promo_discount_amount) || 0.00;
                const lineDisc = (item.applied_rule_id && itemPromo > 0 && Math.abs(parsedItemDisc.total_discount - itemPromo) < 0.01)
                    ? itemPromo
                    : (parsedItemDisc.total_discount > 0 ? parsedItemDisc.total_discount : itemPromo);

                totalItemDiscounts += lineDisc;
                const lineTotal = Math.max(0, itemSubtotal - lineDisc);
                grossSubtotal += itemSubtotal;
                netSubtotal += lineTotal;

                // Rule: If item wise discount added inline from cart, item has promo discount, or item is a gift voucher, do not include invoice discount for that item!
                const hasItemDisc = (lineDisc > 0 || (String(item.discount_value || '').trim() !== ''));
                const hasPromoDisc = (itemPromo > 0.001 || Boolean(item.applied_rule_id));
                const isGift = Boolean(item.is_gift_voucher || item.is_gift_card || item.sku === 'SYS-GIFTCARD');
                if (!hasItemDisc && !hasPromoDisc && !isGift) {
                    eligibleSubtotal += lineTotal;
                }
            });

            currentSubtotal = grossSubtotal;
            if (summarySubtotal) summarySubtotal.innerText = `LKR ${grossSubtotal.toFixed(2)}`;

            const invDiscountStr = summaryDiscountInput ? summaryDiscountInput.value.trim() : '';
            const parsedInvDisc = parseDiscountJS(invDiscountStr, eligibleSubtotal);
            currentTotalDiscount = parsedInvDisc.total_discount;
            currentPayableTotal = Math.max(0, netSubtotal - currentTotalDiscount);

            const allDiscounts = totalItemDiscounts + currentTotalDiscount;
            if (summaryDiscountVal) {
                summaryDiscountVal.innerText = (allDiscounts >= 0 ? `- LKR ` : `+ LKR `) + Math.abs(allDiscounts).toFixed(2);
            }
            const creditNotesTotalOnly = (typeof appliedCreditNotes !== 'undefined' && appliedCreditNotes.length > 0)
                ? appliedCreditNotes.reduce((s, c) => s + (parseFloat(c.amount) || 0), 0) : 0;
            const netPayableOnly = Math.max(0, currentPayableTotal - creditNotesTotalOnly);
            if (summaryPayable) summaryPayable.innerText = `LKR ${netPayableOnly.toFixed(2)}`;

            updateInvoiceDiscountPreview(parsedInvDisc, invDiscountStr);

            if (promoEvalTimer) clearTimeout(promoEvalTimer);
            promoEvalTimer = setTimeout(evaluatePromotionsRealtime, 200);

            if (typeof discountParseTimer !== 'undefined' && discountParseTimer) clearTimeout(discountParseTimer);
            if (!invDiscountStr) {
                return;
            }
            discountParseTimer = setTimeout(() => {
                fetch(`pos_api.php?action=parse_discount&discount=${encodeURIComponent(invDiscountStr)}&subtotal=${netSubtotal}&eligible_subtotal=${eligibleSubtotal}`)
                    .then(res => res.json())
                    .then(res => {
                        if (res.success) {
                            currentTotalDiscount = res.parsed.total_discount;
                            currentPayableTotal = Math.max(0, netSubtotal - currentTotalDiscount);
                            
                            const allDiscs = totalItemDiscounts + currentTotalDiscount;
                            if (summaryDiscountVal) {
                                summaryDiscountVal.innerText = (allDiscs >= 0 ? `- LKR ` : `+ LKR `) + Math.abs(allDiscs).toFixed(2);
                            }
                            const creditNotesTotalOnly = (typeof appliedCreditNotes !== 'undefined' && appliedCreditNotes.length > 0)
                                ? appliedCreditNotes.reduce((s, c) => s + (parseFloat(c.amount) || 0), 0) : 0;
                            const netPayable = Math.max(0, currentPayableTotal - creditNotesTotalOnly);
                            if (summaryPayable) summaryPayable.innerText = `LKR ${netPayable.toFixed(2)}`;
                        }
                    })
                    .catch(err => console.error("Error calculating discount", err));
            }, 150);
        }

        function updateInvoiceDiscountPreview(parsedInvDisc, invDiscountStr) {
            const previewEl = document.getElementById('summary-discount-calc-preview');
            if (!previewEl) return;
            const str = (invDiscountStr || '').trim();
            if (str && (str.includes('%') || str.includes('+') || (str.includes('-') && !str.startsWith('-')))) {
                previewEl.style.display = 'block';
                previewEl.innerHTML = `<i class="fa-solid fa-calculator" style="margin-right: 3px; opacity: 0.8;"></i> = LKR ${parsedInvDisc.total_discount.toFixed(2)}`;
            } else {
                previewEl.style.display = 'none';
            }
        }

        function convertInvoiceDiscountToValue(keepFocusAtEnd = false) {
            if (!summaryDiscountInput) return;
            const raw = summaryDiscountInput.value.trim();
            if (!raw) return;
            let eligibleSubtotal = 0.00;
            cart.forEach(item => {
                const itemSubtotal = item.unit_price * item.quantity;
                const parsedItemDisc = parseDiscountJS(item.discount_value, itemSubtotal);
                const itemPromo = parseFloat(item.promo_discount_amount) || 0.00;
                const lineTotal = Math.max(0, itemSubtotal - parsedItemDisc.total_discount - itemPromo);
                const hasItemDisc = (parsedItemDisc.total_discount > 0 || (String(item.discount_value || '').trim() !== ''));
                const hasPromoDisc = (itemPromo > 0.001 || Boolean(item.applied_rule_id));
                const isGift = Boolean(item.is_gift_voucher || item.is_gift_card || item.sku === 'SYS-GIFTCARD');
                if (!hasItemDisc && !hasPromoDisc && !isGift) eligibleSubtotal += lineTotal;
            });
            const parsed = parseDiscountJS(raw, eligibleSubtotal);
            if (parsed && parsed.total_discount !== undefined) {
                summaryDiscountInput.value = parsed.total_discount > 0 ? parsed.total_discount.toFixed(2) : '';
                const previewEl = document.getElementById('summary-discount-calc-preview');
                if (previewEl) previewEl.style.display = 'none';
                calculateTotals();
                if (keepFocusAtEnd) {
                    setTimeout(() => {
                        summaryDiscountInput.focus();
                        const len = summaryDiscountInput.value.length;
                        summaryDiscountInput.setSelectionRange(len, len);
                    }, 10);
                }
            }
        }

        function handleInvoiceDiscountEnter(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            if (!summaryDiscountInput) return;
            const raw = summaryDiscountInput.value.trim();

            // If user typed a pure percentage (e.g. "10%"):
            // Convert to rupee value, stay in field with cursor at the end to allow typing + or -
            if (raw.endsWith('%') && !raw.includes('+') && !raw.includes('-')) {
                convertInvoiceDiscountToValue(true);
                return;
            }

            // After + or - (e.g. "608.50-8.50", "10%-8.50") or pressing Enter to confirm:
            // Convert to final evaluated amount and advance focus to product search bar!
            convertInvoiceDiscountToValue(false);
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }

        if (summaryDiscountInput) {
            summaryDiscountInput.addEventListener('input', () => {
                calculateTotals();
            });

            summaryDiscountInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    handleInvoiceDiscountEnter(e);
                }
            });

            summaryDiscountInput.addEventListener('blur', () => {
                const val = summaryDiscountInput.value.trim();
                if (val.includes('%') || val.includes('+') || (val.includes('-') && !val.startsWith('-'))) {
                    convertInvoiceDiscountToValue(false);
                }
            });

            summaryDiscountInput.addEventListener('change', () => {
                const val = summaryDiscountInput.value.trim();
                if (val.includes('%') || val.includes('+') || (val.includes('-') && !val.startsWith('-'))) {
                    convertInvoiceDiscountToValue(false);
                }
            });
        }

        // Lot Selector Modal Logic
        function openLotSelectorModal(index) {
            selectedLotIndex = 0;
            pendingLotItemIndex = index;
            const item = cart[index];
            document.getElementById('lot-modal-title').innerText = `Select Lot for ${item.product_name}`;

            fetch(`pos_api.php?action=get_product_lots&product_id=${item.product_id}`)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const availableLots = res.data.length > 0 ? res.data : [];
                        if (availableLots.length === 0) {
                            alert(`No stock lots found for "${item.product_name}" in this branch.`);
                            return;
                        }
                        let html = '';
                        availableLots.forEach((lot, idx) => {
                            const isSelected = idx === 0 ? 'selected' : '';
                            const lotRem = parseFloat(lot.remaining_quantity || 0);
                            html += `
                                <div class="lot-card ${isSelected}" data-index="${idx}" onclick="selectLotForCartItem(${lot.lot_id}, '${escapeHtml(lot.lot_number)}', ${parseFloat(lot.selling_price)}, ${lotRem})">
                                    <div>
                                        <div style="font-weight: 800; color: var(--pos-text);">${escapeHtml(lot.lot_number)}</div>
                                        <div style="font-size: 0.8rem; color: var(--pos-text-muted);">
                                            ${lotRem > 0 ? `Available Stock: <strong style="color:#047857;">${lotRem} units</strong>` : `<span style="color:#dc2626; font-weight:800;">0 Stock (Auto-Stock)</span>`}
                                        </div>
                                    </div>
                                    <div style="font-family: 'Outfit', sans-serif; font-weight: 900; color: #047857;">
                                        LKR ${parseFloat(lot.selling_price).toFixed(2)}
                                    </div>
                                </div>
                            `;
                        });
                        document.getElementById('lot-modal-body').innerHTML = html;
                        openModal('modal-lot-selector');
                    }
                })
                .catch(err => console.error("Error fetching product lots", err));
        }

        function updateLotCardHighlight() {
            const cards = document.querySelectorAll('#lot-modal-body .lot-card');
            cards.forEach((card, idx) => {
                if (idx === selectedLotIndex) {
                    card.classList.add('selected');
                    card.scrollIntoView({ block: 'nearest' });
                } else {
                    card.classList.remove('selected');
                }
            });
        }

        function selectLotForCartItem(lotId, lotNumber, sellingPrice, remainingStock) {
            if (pendingLotItemIndex !== null && cart[pendingLotItemIndex]) {
                cart[pendingLotItemIndex].lot_id = lotId;
                cart[pendingLotItemIndex].lot_number = lotNumber;
                cart[pendingLotItemIndex].unit_price = sellingPrice;
                cart[pendingLotItemIndex].original_price = sellingPrice;
                cart[pendingLotItemIndex].lot_remaining_stock = remainingStock;
                renderCart();
            }
            closeModal('modal-lot-selector');
        }

        // Hold / Park Invoice
        document.getElementById('btn-hold-sale').addEventListener('click', holdSale);

        function holdSale() {
            if (cart.length === 0) {
                alert("Cannot hold an empty cart.");
                return;
            }

            const payload = {
                action: 'hold_invoice',
                sale_id: activeSaleId,
                customer_id: currentCustomer.id,
                sales_rep_id: currentSalesRep ? currentSalesRep.id : null,
                discount_value: summaryDiscountInput.value.trim(),
                held_notes: 'Parked by cashier',
                items: cart.map(it => ({
                    product_id: it.product_id,
                    lot_id: it.lot_id,
                    quantity: it.quantity,
                    unit_price: it.unit_price,
                    original_price: it.original_price || it.unit_price,
                    discount_value: it.discount_value,
                    promo_discount_amount: parseFloat(it.promo_discount_amount) || 0,
                    applied_rule_id: it.applied_rule_id || null,
                    promo_name: it.promo_name || null
                }))
            };

            fetch('pos_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    alert(res.message);
                    clearCartState();
                } else {
                    alert("Failed to hold invoice: " + res.message);
                }
            })
            .catch(err => console.error("Error holding invoice", err));
        }

        // View Held Invoices
        document.getElementById('btn-view-held').addEventListener('click', openHeldModal);

        function openHeldModal() {
            fetch('pos_api.php?action=get_held_invoices')
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        let html = '';
                        if (res.data.length === 0) {
                            html = '<div style="text-align: center; color: var(--pos-text-muted); padding: 2rem;">No held/parked invoices found for this branch.</div>';
                        } else {
                            res.data.forEach(h => {
                                const repInfo = h.sales_rep_name ? ` | Rep: ${escapeHtml(h.sales_rep_name)}` : '';
                                const statusPill = h.status === 'draft' ? `<span style="background: #fef3c7; color: #92400e; font-size: 10px; font-weight: 800; padding: 1px 6px; border-radius: 4px; margin-left: 6px;">Draft</span>` : '';
                                html += `
                                    <div class="lot-card">
                                        <div>
                                            <div style="font-weight: 800; color: var(--pos-text);">Invoice #${escapeHtml(h.invoice_no)} (${h.customer_name})${statusPill}</div>
                                            <div style="font-size: 0.8rem; color: var(--pos-text-muted);">Saved: ${h.held_at} | Items: ${h.item_count}${repInfo}</div>
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <span style="font-family: 'Outfit', sans-serif; font-weight: 900; color: var(--pos-primary);">LKR ${parseFloat(h.total_amount).toFixed(2)}</span>
                                            <button type="button" class="btn-header-action" onclick="resumeHeldInvoice(${h.sale_id})">
                                                <i class="fa-solid fa-play"></i> ${h.status === 'draft' ? 'Complete' : 'Resume'}
                                            </button>
                                        </div>
                                    </div>
                                `;
                            });
                        }
                        document.getElementById('held-modal-body').innerHTML = html;
                        openModal('modal-held-invoices');
                    }
                })
                .catch(err => console.error("Error loading held invoices", err));
        }

        function resumeHeldInvoice(saleId) {
            fetch(`pos_api.php?action=resume_invoice&sale_id=${saleId}`)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const s = res.data;
                        activeSaleId = s.id;
                        currentCustomer = { id: s.customer_id, name: s.customer_name, card_barcode: s.customer_card_barcode, phone: s.customer_phone, is_walkin: s.customer_id == 1 ? 1 : 0 };
                        updateCustomerDisplay();

                        if (s.sales_rep_id) {
                            currentSalesRep = { id: parseInt(s.sales_rep_id), full_name: s.sales_rep_name, employee_code: s.sales_rep_code };
                        } else {
                            currentSalesRep = null;
                        }
                        updateSalesRepDisplay();

                        summaryDiscountInput.value = s.discount_value || '';

                        cart = s.items.map(item => ({
                            product_id: parseInt(item.product_id),
                            product_name: item.product_name,
                            sku: item.sku || item.barcode,
                            barcode: item.barcode,
                            lot_id: parseInt(item.lot_id),
                            lot_number: item.lot_number,
                            lot_remaining_stock: parseFloat(item.lot_remaining_stock || 999999),
                            quantity: parseFloat(item.quantity),
                            original_price: parseFloat(item.original_price),
                            unit_price: parseFloat(item.unit_price),
                            discount_value: item.discount_value || ''
                        }));

                        renderCart();
                        closeModal('modal-held-invoices');
                    } else {
                        alert(res.message);
                    }
                })
                .catch(err => console.error("Error resuming held invoice", err));
        }

        // ==========================================
        // SALES HISTORY & RECEIPT REPRINT CONTROLLER
        // ==========================================
        let currentHistPage = 1;
        let currentHistPreset = 'today';
        let currentHistSearch = '';
        let currentHistTotalPages = 1;
        let histSearchTimer = null;

        function openSalesHistoryModal() {
            openModal('modal-sales-history');
            const searchInput = document.getElementById('hist-search-input');
            if (searchInput) {
                searchInput.value = '';
                currentHistSearch = '';
            }
            setSalesHistoryPreset('today', false);
            loadSalesHistory(1);
        }

        function closeSalesHistoryModal() {
            closeModal('modal-sales-history');
            lastModalClosedTime = Date.now();
            setTimeout(() => {
                if (searchInput) searchInput.focus();
            }, 100);
        }

        function setSalesHistoryPreset(preset, autoLoad = true) {
            currentHistPreset = preset;
            const presets = ['today', 'yesterday', 'week', 'all'];
            presets.forEach(p => {
                const btn = document.getElementById('btn-hist-preset-' + p);
                if (btn) {
                    if (p === preset) {
                        btn.classList.add('active');
                    } else {
                        btn.classList.remove('active');
                    }
                }
            });
            if (autoLoad) {
                loadSalesHistory(1);
            }
        }

        function debounceHistorySearch() {
            if (histSearchTimer) clearTimeout(histSearchTimer);
            histSearchTimer = setTimeout(() => {
                const input = document.getElementById('hist-search-input');
                currentHistSearch = input ? input.value.trim() : '';
                loadSalesHistory(1);
            }, 300);
        }

        function loadSalesHistory(page = 1) {
            currentHistPage = page;
            const tbody = document.getElementById('sales-history-tbody');
            if (!tbody) return;

            tbody.innerHTML = `
                <tr>
                    <td colspan="8" style="text-align: center; padding: 2.5rem; color: #64748b;">
                        <i class="fa-solid fa-spinner fa-spin me-2" style="font-size: 1.2rem; color: #0284c7;"></i> Loading sales records...
                    </td>
                </tr>
            `;

            const preset = currentHistPreset || 'today';
            const url = `pos_api.php?action=get_sales_history&page=${page}&date_preset=${encodeURIComponent(preset)}&search=${encodeURIComponent(currentHistSearch)}`;
            fetch(url)
                .then(res => res.json())
                .then(res => {
                    if (!res.success || !res.data) {
                        tbody.innerHTML = `
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2.5rem; color: #dc2626;">
                                    <i class="fa-solid fa-circle-exclamation me-1"></i> Failed to retrieve sales history.
                                </td>
                            </tr>
                        `;
                        return;
                    }

                    const items = res.data;
                    const pag = res.pagination || {};
                    currentHistTotalPages = pag.totalPages || 1;

                    // Update pagination UI
                    const pageInfo = document.getElementById('hist-page-info');
                    const pageNum = document.getElementById('hist-page-num');
                    const prevBtn = document.getElementById('btn-hist-prev');
                    const nextBtn = document.getElementById('btn-hist-next');

                    const start = pag.totalItems > 0 ? (pag.page - 1) * pag.limit + 1 : 0;
                    const end = Math.min(pag.page * pag.limit, pag.totalItems);
                    if (pageInfo) pageInfo.innerText = `Showing ${start} to ${end} of ${pag.totalItems} sales`;
                    if (pageNum) pageNum.innerText = `${pag.page} / ${currentHistTotalPages}`;
                    if (prevBtn) prevBtn.disabled = (pag.page <= 1);
                    if (nextBtn) nextBtn.disabled = (pag.page >= currentHistTotalPages);

                    if (items.length === 0) {
                        tbody.innerHTML = `
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #64748b;">
                                    <div style="width: 48px; height: 48px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem auto; color: #94a3b8; font-size: 1.25rem;">
                                        <i class="fa-solid fa-receipt"></i>
                                    </div>
                                    <div style="font-weight: 700; color: #334155; margin-bottom: 2px;">No sales found</div>
                                    <div style="font-size: 0.8rem; color: #94a3b8;">No matching transactions found for today.</div>
                                </td>
                            </tr>
                        `;
                        return;
                    }

                    let html = '';
                    items.forEach(sale => {
                        const totalAmt = parseFloat(sale.total_amount) || 0;
                        const itemsCount = parseFloat(sale.total_items) || 0;
                        const isCompleted = (sale.status === 'completed');
                        const isCancelled = (sale.status === 'cancelled');
                        
                        let statusBadge = '';
                        if (isCompleted) {
                            statusBadge = `<span style="display: inline-flex; align-items: center; gap: 5px; height: 24px; padding: 0 9px; border-radius: 999px; background: #dcfce7; color: #15803d; font-size: 11px; font-weight: 800;"><span style="width: 6px; height: 6px; border-radius: 50%; background: #16a34a;"></span>Completed</span>`;
                        } else if (isCancelled) {
                            statusBadge = `<span style="display: inline-flex; align-items: center; gap: 5px; height: 24px; padding: 0 9px; border-radius: 999px; background: #fee2e2; color: #b91c1c; font-size: 11px; font-weight: 800;"><span style="width: 6px; height: 6px; border-radius: 50%; background: #dc2626;"></span>Cancelled</span>`;
                        } else {
                            statusBadge = `<span style="display: inline-flex; align-items: center; gap: 5px; height: 24px; padding: 0 9px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: 11px; font-weight: 800;"><span style="width: 6px; height: 6px; border-radius: 50%; background: #d97706;"></span>${escapeHtml(sale.status)}</span>`;
                        }

                        const pmtMethod = sale.payment_methods || 'Cash';
                        const custPhone = sale.customer_phone ? `<span style="color: #64748b; font-size: 0.76rem; font-weight: 500;"> (${escapeHtml(sale.customer_phone)})</span>` : '';

                        html += `
                            <tr onclick="viewSaleDetails(${sale.id})">
                                <td style="font-weight: 800; color: #0284c7; white-space: nowrap;">
                                    <i class="fa-solid fa-receipt me-1" style="font-size: 0.8rem; opacity: 0.7;"></i>${escapeHtml(sale.invoice_no)}
                                </td>
                                <td style="white-space: nowrap; color: #475569; font-size: 0.78rem;">
                                    ${escapeHtml(sale.created_at)}
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a; max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        ${escapeHtml(sale.customer_name)}${custPhone}
                                    </div>
                                </td>
                                <td style="text-align: center; font-weight: 700; color: #334155;">
                                    ${itemsCount}
                                </td>
                                <td style="text-align: right; font-weight: 900; font-family: 'Outfit', sans-serif; color: #0f172a; white-space: nowrap;">
                                    ${totalAmt.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                                </td>
                                <td style="text-align: center;">
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 6px; background: #f1f5f9; color: #334155; font-size: 0.74rem; font-weight: 700; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        ${escapeHtml(pmtMethod)}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    ${statusBadge}
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        ${sale.status === 'draft' ? `
                                            <button type="button" class="btn-hist-complete" onclick="event.stopPropagation(); resumeDraftSale(${sale.id});" title="Open in POS Cart & Complete Invoice" style="height: 28px; padding: 0 10px; border-radius: 6px; background: #0284c7; color: #ffffff; border: none; font-size: 0.76rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; box-shadow: 0 1px 3px rgba(2, 132, 199, 0.3);">
                                                <i class="fa-solid fa-play"></i> Complete
                                            </button>
                                        ` : `
                                            <button type="button" class="btn-hist-print" onclick="event.stopPropagation(); printSaleReceipt(${sale.id});" title="Print 80mm Thermal Receipt">
                                                <i class="fa-solid fa-print"></i> Print
                                            </button>
                                        `}
                                        <button type="button" class="btn-hist-view" onclick="event.stopPropagation(); viewSaleDetails(${sale.id});" title="View Sale Items & Payment Breakdown">
                                            <i class="fa-solid fa-eye"></i> View
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    });

                    tbody.innerHTML = html;
                })
                .catch(err => {
                    console.error("Error loading sales history:", err);
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 2rem; color: #dc2626;">
                                Error communicating with POS server.
                            </td>
                        </tr>
                    `;
                });
        }

        function prevSalesHistoryPage() {
            if (currentHistPage > 1) {
                loadSalesHistory(currentHistPage - 1);
            }
        }

        function nextSalesHistoryPage() {
            if (currentHistPage < currentHistTotalPages) {
                loadSalesHistory(currentHistPage + 1);
            }
        }

        function printSaleReceipt(saleId) {
            if (!saleId) return;
            const url = `receipt.php?sale_id=${saleId}&reprint=1`;
            window.open(url, '_blank', 'width=400,height=650');
        }

        function resumeDraftSale(saleId) {
            if (!saleId) return;
            if (cart.length > 0 && activeSaleId !== saleId) {
                if (!confirm("Your current POS cart has items. Resuming this draft invoice will replace your current cart. Do you want to continue?")) {
                    return;
                }
            }
            resumeHeldInvoice(saleId);
            closeSalesHistoryModal();
            closeSaleDetailsModal();
        }

        function viewSaleDetails(saleId) {
            if (!saleId) return;
            const content = document.getElementById('sale-details-content');
            const title = document.getElementById('detail-invoice-title');
            const printBtn = document.getElementById('btn-detail-print');

            if (content) {
                content.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: #64748b;">
                        <i class="fa-solid fa-spinner fa-spin me-2" style="font-size: 1.3rem; color: #0284c7;"></i> Loading sale details...
                    </div>
                `;
            }
            if (title) title.innerText = 'Invoice Details';
            if (printBtn) {
                printBtn.innerHTML = '<i class="fa-solid fa-print me-1"></i> Print Receipt';
                printBtn.style.background = '';
                printBtn.onclick = () => printSaleReceipt(saleId);
            }
            openModal('modal-sale-details');

            fetch(`pos_api.php?action=get_sale_details&sale_id=${saleId}`)
                .then(res => res.json())
                .then(res => {
                    if (!res.success || !res.sale) {
                        if (content) {
                            content.innerHTML = `<div style="text-align: center; padding: 2rem; color: #dc2626;">Sale details not found.</div>`;
                        }
                        return;
                    }

                    const s = res.sale;
                    if (title) title.innerText = `Invoice #${s.invoice_no}`;
                    if (printBtn) {
                        if (s.status === 'draft') {
                            printBtn.innerHTML = '<i class="fa-solid fa-play me-1"></i> Open & Complete Invoice';
                            printBtn.style.background = '#0284c7';
                            printBtn.onclick = () => resumeDraftSale(saleId);
                        } else {
                            printBtn.innerHTML = '<i class="fa-solid fa-print me-1"></i> Print Receipt';
                            printBtn.style.background = '';
                            printBtn.onclick = () => printSaleReceipt(saleId);
                        }
                    }

                    let itemsHtml = '';
                    const lineItems = res.items || s.items || [];
                    lineItems.forEach((it, idx) => {
                        const lineTot = parseFloat(it.line_total) || 0;
                        const uPrice = parseFloat(it.unit_price) || 0;
                        const qty = parseFloat(it.quantity) || 0;
                        const disc = parseFloat(it.discount_amount) || 0;
                        const discText = disc > 0 ? `<span style="color: #dc2626; font-size: 0.72rem;">(-${disc.toFixed(2)})</span>` : '';

                        itemsHtml += `
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 8px 10px; font-size: 0.78rem; text-align: center; color: #94a3b8;">${idx + 1}</td>
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.82rem;">${escapeHtml(it.product_name)}</div>
                                    <div style="font-size: 0.72rem; color: #64748b;">SKU: ${escapeHtml(it.sku || '—')} | Lot: ${escapeHtml(it.lot_number || '—')}</div>
                                </td>
                                <td style="padding: 8px 10px; font-size: 0.82rem; text-align: center; font-weight: 700;">${qty}</td>
                                <td style="padding: 8px 10px; font-size: 0.82rem; text-align: right; color: #475569;">${uPrice.toFixed(2)}</td>
                                <td style="padding: 8px 10px; font-size: 0.82rem; text-align: right; font-weight: 800; color: #0f172a;">${lineTot.toFixed(2)} ${discText}</td>
                            </tr>
                        `;
                    });

                    let paymentsHtml = '';
                    const payRecords = res.payments || s.payments || [];
                    payRecords.forEach(p => {
                        const pAmt = parseFloat(p.amount) || 0;
                        paymentsHtml += `
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 4px 0; font-size: 0.82rem;">
                                <span style="color: #64748b; font-weight: 600;"><i class="fa-solid fa-credit-card me-1" style="font-size: 0.75rem;"></i>${escapeHtml(p.payment_method)} (${escapeHtml(p.reference_no || 'Tendered')})</span>
                                <span style="font-weight: 800; color: #0f172a;">LKR ${pAmt.toFixed(2)}</span>
                            </div>
                        `;
                    });

                    const subtotal = parseFloat(s.subtotal) || 0;
                    const discount = parseFloat(s.discount_amount) || 0;
                    const total = parseFloat(s.total_amount) || 0;

                    if (content) {
                        content.innerHTML = `
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;">
                                <div>
                                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; color: #94a3b8;">Customer Information</div>
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem;">${escapeHtml(s.customer_name)}</div>
                                    <div style="font-size: 0.78rem; color: #64748b;">Phone: ${escapeHtml(s.customer_phone || 'None')}</div>
                                    <div style="font-size: 0.78rem; color: #64748b;">Date: ${escapeHtml(s.created_at)}</div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; color: #94a3b8;">Terminal & Staff</div>
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.85rem;">Branch: ${escapeHtml(s.branch_name || 'Main')}</div>
                                    <div style="font-size: 0.78rem; color: #64748b;">Cashier: ${escapeHtml(s.cashier_name || 'Cashier')}</div>
                                    ${s.sales_rep_name ? `<div style="font-size: 0.78rem; color: #0284c7; font-weight: 700;">Rep: ${escapeHtml(s.sales_rep_name)}</div>` : ''}
                                </div>
                            </div>

                            <!-- Line items table -->
                            <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 1rem;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <thead style="background: #f8fafc;">
                                        <tr>
                                            <th style="padding: 8px 10px; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: center; width: 36px;">#</th>
                                            <th style="padding: 8px 10px; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: left;">Item Description</th>
                                            <th style="padding: 8px 10px; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: center; width: 60px;">Qty</th>
                                            <th style="padding: 8px 10px; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right; width: 90px;">Price</th>
                                            <th style="padding: 8px 10px; font-size: 10px; font-weight: 800; text-transform: uppercase; color: #64748b; text-align: right; width: 100px;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${itemsHtml}
                                    </tbody>
                                </table>
                            </div>

                            <!-- Totals and Payment Summary -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem;">
                                <div>
                                    <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; color: #94a3b8; margin-bottom: 6px;">Payment Breakdown</div>
                                    ${paymentsHtml || '<div style="font-size: 0.78rem; color: #94a3b8;">No payment entries found.</div>'}
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 4px; border-left: 1px solid #e2e8f0; padding-left: 14px;">
                                    <div style="display: flex; justify-content: space-between; font-size: 0.82rem; color: #64748b;">
                                        <span>Subtotal:</span>
                                        <span style="font-weight: 700; color: #0f172a;">LKR ${subtotal.toFixed(2)}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; font-size: 0.82rem; color: #dc2626;">
                                        <span>Total Discount:</span>
                                        <span style="font-weight: 700;">- LKR ${discount.toFixed(2)}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; font-size: 1.05rem; font-weight: 900; color: #0f172a; border-top: 1.5px dashed #cbd5e1; padding-top: 6px; margin-top: 4px; font-family: 'Outfit', sans-serif;">
                                        <span>Total Paid:</span>
                                        <span style="color: #047857;">LKR ${total.toFixed(2)}</span>
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                })
                .catch(err => {
                    console.error("Error fetching sale details", err);
                    if (content) {
                        content.innerHTML = `<div style="text-align: center; padding: 2rem; color: #dc2626;">Error loading sale details.</div>`;
                    }
                });
        }

        function closeSaleDetailsModal() {
            closeModal('modal-sale-details');
        }

        // Clear & Cancel Actions
        document.getElementById('btn-clear-sale').addEventListener('click', clearCartState);

        document.getElementById('btn-cancel-sale').addEventListener('click', () => {
            if (!activeSaleId && cart.length === 0) return;
            if (confirm("Are you sure you want to cancel this sale?")) {
                if (activeSaleId) {
                    fetch(`pos_api.php?action=cancel_invoice&sale_id=${activeSaleId}`)
                        .then(res => res.json())
                        .then(res => {
                            alert(res.message);
                            clearCartState();
                        })
                        .catch(err => console.error("Error cancelling sale", err));
                } else {
                    clearCartState();
                }
            }
        });


        let custSearchTimer = null;
        let isSelectingCustomerForPayment = false;

        function isPaymentModalActive() {
            const el = document.getElementById('modal-payment');
            return el && el.classList.contains('active');
        }

        function focusCurrentPaymentMethodInput() {
            if (activePaymentMethod === 'Split') {
                const cashSplit = document.getElementById('split-cash-amount');
                if (cashSplit) { cashSplit.focus(); cashSplit.select(); }
            } else if (activePaymentMethod === 'Cash') {
                const cashGiven = document.getElementById('pay-cash-given-input');
                if (cashGiven) { cashGiven.focus(); cashGiven.select(); }
            } else {
                const splitInput = document.getElementById('pay-split-amount-input');
                if (splitInput) { splitInput.focus(); splitInput.select(); }
            }
        }

        function openCustomerModal() {
            openModal('modal-customer-selector');
            const custInput = document.getElementById('cust-search-input');
            if (custInput) {
                custInput.value = '';
                performCustomerSearch('');
                setTimeout(() => {
                    custInput.focus();
                    custInput.select();
                }, 100);
            }
        }

        function openCustomerModalFromCredit() {
            isSelectingCustomerForPayment = true;
            openCustomerModal();
        }

        function handleCustomerSelectedInPayment() {
            isSelectingCustomerForPayment = false;
            openModal('modal-payment');
            const payCustEl = document.getElementById('pay-header-customer');
            if (payCustEl && currentCustomer) {
                payCustEl.innerText = currentCustomer.name || 'Walk-in Customer';
            }
            if (activeSaleId && currentCustomer && currentCustomer.id) {
                fetch('pos_api.php?action=update_draft_customer', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ sale_id: activeSaleId, customer_id: currentCustomer.id })
                }).catch(e => console.error("Error updating draft customer:", e));
            }
            populateCreditCustomerInfo();
            if (activePaymentMethod === 'Split') {
                recalculateSplitSummary();
                const splitCredit = document.getElementById('split-credit-amount');
                if (splitCredit) {
                    setTimeout(() => {
                        splitCredit.focus();
                        splitCredit.select();
                    }, 80);
                }
            } else if (activePaymentMethod === 'Credit') {
                const creditInp = document.getElementById('pay-split-amount-input');
                if (creditInp) {
                    setTimeout(() => {
                        creditInp.focus();
                        creditInp.select();
                    }, 80);
                }
            } else {
                focusCurrentPaymentMethodInput();
            }
        }

        function selectWalkinCustomer() {
            currentCustomer = Object.assign({}, defaultWalkinCustomer);
            updateCustomerDisplay();
            closeModal('modal-customer-selector');
            if (isSelectingCustomerForPayment || isPaymentModalActive()) {
                handleCustomerSelectedInPayment();
                return;
            }
            setTimeout(() => {
                openSalesRepModal();
            }, 60);
        }

        const btnChangeCust = document.getElementById('btn-change-customer');
        if (btnChangeCust) {
            btnChangeCust.addEventListener('click', (e) => { e.stopPropagation(); });
        }

        // --- GIFT CARD ISSUE SYSTEM ---
        function openPosGiftCardModal() {
            openModal('modal-pos-giftcard');
            const codeInput = document.getElementById('pos_gc_code');
            const amtInput = document.getElementById('pos_gc_amount');
            const errEl = document.getElementById('pos-gc-error');
            const statusEl = document.getElementById('pos-gc-code-status');
            if (errEl) errEl.style.display = 'none';
            if (statusEl) statusEl.innerHTML = '';
            if (codeInput) {
                codeInput.value = '';
                generateRandomGiftCardCode();
            }
            if (amtInput) amtInput.value = '';
            setTimeout(() => {
                if (amtInput) {
                    amtInput.focus();
                    amtInput.select();
                }
            }, 120);
        }

        function closePosGiftCardModal() {
            closeModal('modal-pos-giftcard');
            lastModalClosedTime = Date.now();
            setTimeout(() => {
                if (searchInput) searchInput.focus();
            }, 100);
        }

        function generateRandomGiftCardCode() {
            const prefix = 'GC-';
            const chars = '0123456789ABCDEFGHJKLMNPQRSTUVWXYZ';
            let code = '';
            for (let i = 0; i < 8; i++) {
                code += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            const fullCode = prefix + code;
            const input = document.getElementById('pos_gc_code');
            if (input) {
                input.value = fullCode;
                validateGiftCardCodeLive(fullCode);
            }
        }

        function setPosGcAmount(amt) {
            const amtInput = document.getElementById('pos_gc_amount');
            if (amtInput) {
                amtInput.value = amt;
                amtInput.focus();
            }
        }

        let gcValidateTimer = null;
        function validateGiftCardCodeLive(code) {
            clearTimeout(gcValidateTimer);
            const statusEl = document.getElementById('pos-gc-code-status');
            if (!statusEl) return;
            const c = (code || '').trim();
            if (!c) {
                statusEl.innerHTML = '';
                return;
            }
            statusEl.innerHTML = '<span style="color: #64748b;"><i class="fa-solid fa-spinner fa-spin"></i> Checking...</span>';
            gcValidateTimer = setTimeout(() => {
                fetch(`pos_api.php?action=check_gift_card_code&code=${encodeURIComponent(c)}`)
                    .then(res => res.json())
                    .then(res => {
                        const isAvailable = (res.available === true) || (res.success && !res.duplicate);
                        if (isAvailable) {
                            statusEl.innerHTML = '<span style="color: #16a34a;"><i class="fa-solid fa-circle-check"></i> Code Available</span>';
                        } else {
                            statusEl.innerHTML = '<span style="color: #dc2626;"><i class="fa-solid fa-circle-xmark"></i> Already Issued</span>';
                        }
                    })
                    .catch(() => {
                        statusEl.innerHTML = '<span style="color: #16a34a;"><i class="fa-solid fa-circle-check"></i> Code Available</span>';
                    });
            }, 200);
        }

        function handleAddGiftCardToCart() {
            const codeInput = document.getElementById('pos_gc_code');
            const amtInput = document.getElementById('pos_gc_amount');
            const expInput = document.getElementById('pos_gc_expiry');
            const errEl = document.getElementById('pos-gc-error');
            const statusEl = document.getElementById('pos-gc-code-status');

            const code = (codeInput ? codeInput.value : '').trim();
            const amount = parseFloat(amtInput ? amtInput.value : 0);
            const expiry = expInput ? expInput.value : '';

            if (!code) {
                if (errEl) { errEl.innerText = 'Please enter or generate a Gift Card code.'; errEl.style.display = 'block'; }
                return;
            }
            if (isNaN(amount) || amount <= 0) {
                if (errEl) { errEl.innerText = 'Please enter a valid gift card amount (min LKR 50).'; errEl.style.display = 'block'; }
                return;
            }

            if (statusEl && statusEl.innerText.toLowerCase().includes('already issued')) {
                if (errEl) { errEl.innerText = `Gift Card code "${code}" has already been issued. Please enter or generate a unique code.`; errEl.style.display = 'block'; }
                return;
            }

            const duplicateInCart = cart.find(it => it.is_gift_voucher && (it.voucher_code || '').toLowerCase() === code.toLowerCase());
            if (duplicateInCart) {
                if (errEl) { errEl.innerText = `Gift Card code "${code}" is already in current cart.`; errEl.style.display = 'block'; }
                return;
            }

            const gcItem = {
                product_id: 0,
                product_name: `Gift Voucher [${code}]`,
                barcode: code,
                sku: 'SYS-GIFTCARD',
                quantity: 1,
                unit_price: amount,
                original_price: amount,
                discount_value: '',
                discount_amount: 0,
                promo_discount_amount: 0,
                lot_id: 0,
                lot_number: 'LOT-SYS-GC',
                is_gift_voucher: true,
                is_gift_card: true,
                voucher_code: code,
                gift_card_expiry: expiry,
                available_stock: 999999,
                lot_remaining_stock: 1
            };

            cart.push(gcItem);
            renderCart();
            calculateTotals();
            closePosGiftCardModal();
        }

        // --- REAL-TIME SERVER CUSTOMER SEARCH ENGINE ---
        async function performCustomerSearch(q) {
            q = (q || '').trim();
            try {
                let customers = [];
                let onlineSuccess = false;

                try {
                    const res = await fetch(`pos_api.php?action=search_customers&q=${encodeURIComponent(q)}`);
                    const data = await res.json();
                    if (data.success && Array.isArray(data.data)) {
                        customers = data.data;
                    }
                } catch (e) {
                    console.error("Customer search network error:", e);
                }

                currentSearchCustomers = customers;
                selectedCustIndex = (customers.length > 0 || q.length > 0) ? 0 : -1;
                renderCustomerSearchResults(currentSearchCustomers);
            } catch (err) {
                console.error("Customer search error:", err);
            }
        }

        custSearchInput.addEventListener('input', (e) => {
            clearTimeout(custSearchTimer);
            const q = e.target.value;
            custSearchTimer = setTimeout(() => {
                performCustomerSearch(q);
            }, 60);
        });

        custSearchInput.addEventListener('keydown', (e) => {
            const q = custSearchInput.value.trim();
            const hasQuery = q.length > 0;
            const totalCount = currentSearchCustomers.length + (hasQuery ? 1 : 0);

            if (totalCount > 0) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedCustIndex = (selectedCustIndex + 1) % totalCount;
                    updateCustomerHighlight();
                    return;
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedCustIndex = (selectedCustIndex - 1 + totalCount) % totalCount;
                    updateCustomerHighlight();
                    return;
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (hasQuery && selectedCustIndex === currentSearchCustomers.length) {
                        openQuickCustomerModal(q);
                    } else if (selectedCustIndex >= 0 && currentSearchCustomers[selectedCustIndex]) {
                        selectCustomerByIndex(selectedCustIndex);
                    } else if (hasQuery) {
                        openQuickCustomerModal(q);
                    }
                    return;
                }
            } else if (hasQuery && e.key === 'Enter') {
                e.preventDefault();
                openQuickCustomerModal(q);
            }
        });

        function updateCustomerHighlight() {
            const cards = document.querySelectorAll('#cust-search-results .cust-item-card');
            cards.forEach((card, idx) => {
                if (idx === selectedCustIndex) {
                    card.classList.add('selected');
                    card.scrollIntoView({ block: 'nearest' });
                } else {
                    card.classList.remove('selected');
                }
            });
        }

        function renderCustomerSearchResults(customers) {
            const container = document.getElementById('cust-search-results');
            const q = custSearchInput.value.trim();
            const hasQuery = q.length > 0;

            if (!customers || customers.length === 0) {
                if (hasQuery) {
                    selectedCustIndex = 0;
                    container.innerHTML = `
                        <div class="cust-item-card quick-create-card selected" data-index="0" onclick="openQuickCustomerModal('${escapeHtml(q)}')" style="border: 1.5px dashed #0284c7; background: #f0f9ff; cursor: pointer; display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-radius: 14px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 42px; height: 42px; border-radius: 12px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                                    <i class="fa-solid fa-user-plus"></i>
                                </div>
                                <div>
                                    <div style="font-weight: 800; color: #0369a1; font-size: 0.98rem;">
                                        + Create New Customer "${escapeHtml(q)}"
                                    </div>
                                    <div style="font-size: 0.78rem; color: #0284c7; margin-top: 2px;">
                                        No customer found. Press <kbd style="background: #fff; border: 1px solid #bae6fd; padding: 1px 6px; border-radius: 4px; font-weight: 700;">Enter</kbd> or click to quickly create.
                                    </div>
                                </div>
                            </div>
                            <button class="btn-customer-select" type="button" style="background: #0284c7; color: #fff; border-color: #0284c7;">+ Create</button>
                        </div>
                    `;
                    return;
                } else {
                    container.innerHTML = '<div style="text-align:center; padding:2.5rem 1rem; color: #94a3b8; font-weight: 600;"><i class="fa-solid fa-users-slash" style="font-size: 2rem; margin-bottom: 8px; opacity: 0.5; display: block;"></i>No active customers found.</div>';
                    return;
                }
            }

            let html = '';
            customers.forEach((c, idx) => {
                const isSelected = idx === selectedCustIndex ? 'selected' : '';
                const isCurrent = currentCustomer && currentCustomer.id == c.id;
                const isLoyalty = (c.is_loyalty == 1 || c.is_loyalty === '1');
                const loyaltyDiscPct = (c.loyalty_discount_override && parseFloat(c.loyalty_discount_override) > 0) ? parseFloat(c.loyalty_discount_override) : DEFAULT_LOYALTY_DISCOUNT_PERCENTAGE;
                const loyaltyBadge = isLoyalty ? `<span class="cust-loyalty-badge">★ LOYALTY (${loyaltyDiscPct}%)</span>` : '';
                const currentBadge = isCurrent ? '<span class="cust-current-badge"><i class="fa-solid fa-check"></i> CURRENT</span>' : '';
                const avatarClass = isCurrent ? 'avatar-current' : (isLoyalty ? 'avatar-loyalty' : '');
                const avatarIcon = isLoyalty ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-solid fa-user"></i>';

                const selectBtn = isCurrent
                    ? '<button class="btn-customer-select btn-customer-current" type="button"><i class="fa-solid fa-check"></i> Selected</button>'
                    : '<button class="btn-customer-select" type="button"><i class="fa-solid fa-arrow-right"></i> Select</button>';

                const outstandingPill = parseFloat(c.credit_balance || 0) > 0
                    ? `<span class="cust-outstanding-pill"><i class="fa-solid fa-triangle-exclamation"></i> Due: <strong>LKR ${parseFloat(c.credit_balance).toFixed(2)}</strong></span>`
                    : '';

                html += `
                    <div class="cust-item-card ${isSelected}" data-index="${idx}" onclick="selectCustomerByIndex(${idx})">
                        <div class="cust-card-left">
                            <div class="cust-avatar-box ${avatarClass}">
                                ${avatarIcon}
                            </div>
                            <div class="cust-info-main">
                                <div class="cust-primary-line">
                                    <span class="cust-name">${escapeHtml(c.name)}</span>
                                    <span class="cust-code-badge">${escapeHtml(c.customer_code || '')}</span>
                                    ${loyaltyBadge}
                                    ${currentBadge}
                                </div>
                                <div class="cust-meta-line">
                                    <span class="cust-meta-item"><i class="fa-solid fa-phone"></i> <strong>${escapeHtml(c.phone || 'N/A')}</strong></span>
                                    <span class="cust-meta-item"><i class="fa-solid fa-barcode"></i> <strong>${escapeHtml(c.card_barcode || 'N/A')}</strong></span>
                                    ${outstandingPill}
                                </div>
                            </div>
                        </div>
                        ${selectBtn}
                    </div>
                `;
            });

            if (hasQuery) {
                const isCreateSelected = selectedCustIndex === customers.length ? 'selected' : '';
                html += `
                    <div class="cust-item-card quick-create-card ${isCreateSelected}" data-index="${customers.length}" onclick="openQuickCustomerModal('${escapeHtml(q)}')" style="border: 1.5px dashed #0284c7; background: #f0f9ff; cursor: pointer; display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-radius: 14px; margin-top: 4px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 42px; height: 42px; border-radius: 12px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                                <i class="fa-solid fa-user-plus"></i>
                            </div>
                            <div>
                                <div style="font-weight: 800; color: #0369a1; font-size: 0.98rem;">
                                    + Create New Customer "${escapeHtml(q)}"
                                </div>
                                <div style="font-size: 0.78rem; color: #0284c7; margin-top: 2px;">
                                    Press <kbd style="background: #fff; border: 1px solid #bae6fd; padding: 1px 6px; border-radius: 4px; font-weight: 700;">Enter</kbd> or click to quickly create
                                </div>
                            </div>
                        </div>
                        <button class="btn-customer-select" type="button" style="background: #0284c7; color: #fff; border-color: #0284c7;">+ Create</button>
                    </div>
                `;
            }

            container.innerHTML = html;
        }

        // --- QUICK CREATE CUSTOMER MODAL LOGIC & KEYBOARD INTERACTION ---
        const quickCustNameInput = document.getElementById('quick-cust-name');
        const quickCustPhoneInput = document.getElementById('quick-cust-phone');
        const quickCustWaInput = document.getElementById('quick-cust-whatsapp');
        const quickCustSameWaCheck = document.getElementById('quick-cust-same-wa');
        const quickCustHasLimitCheck = document.getElementById('quick-cust-has-limit');
        const quickCustLimitValInput = document.getElementById('quick-cust-limit-val');
        const quickCustLimitWrap = document.getElementById('quick-cust-limit-wrap');
        const quickCustNoLimitBadge = document.getElementById('quick-cust-no-limit-badge');
        const quickCustLimitStatus = document.getElementById('quick-cust-limit-status');
        const quickCustErrorEl = document.getElementById('quick-cust-error');
        const btnSaveQuickCust = document.getElementById('btn-save-quick-cust');

        function toggleQuickCustCreditLimit(cb) {
            const isChecked = cb ? cb.checked : (quickCustHasLimitCheck && quickCustHasLimitCheck.checked);
            if (quickCustLimitWrap) quickCustLimitWrap.style.display = isChecked ? 'block' : 'none';
            if (quickCustNoLimitBadge) quickCustNoLimitBadge.style.display = isChecked ? 'none' : 'flex';
            if (quickCustLimitValInput) {
                quickCustLimitValInput.disabled = !isChecked;
                if (isChecked) {
                    quickCustLimitValInput.focus();
                    quickCustLimitValInput.select();
                } else {
                    quickCustLimitValInput.value = '';
                }
            }
            if (quickCustLimitStatus) {
                quickCustLimitStatus.textContent = isChecked ? 'Limit Enabled' : 'Off (No Limit)';
                quickCustLimitStatus.style.color = isChecked ? '#0284c7' : '#64748b';
            }
        }

        function openQuickCustomerModal(query) {
            query = (query || '').trim();
            if (quickCustErrorEl) {
                quickCustErrorEl.style.display = 'none';
                quickCustErrorEl.textContent = '';
            }

            // Always reset credit limit to Off by default (No Limit)
            if (quickCustHasLimitCheck) {
                quickCustHasLimitCheck.checked = false;
                toggleQuickCustCreditLimit(quickCustHasLimitCheck);
            }

            const cleanDigits = query.replace(/[^0-9]/g, '');
            // Check if input looks like a phone number: at least 7 digits, or mostly numeric
            const isPhone = /^[0-9+\s\-()]{7,}$/.test(query) || (cleanDigits.length >= 7 && (cleanDigits.length / Math.max(1, query.length) > 0.7));

            if (isPhone) {
                const phone10 = cleanDigits.slice(0, 10);
                if (quickCustPhoneInput) quickCustPhoneInput.value = phone10;
                if (quickCustWaInput) quickCustWaInput.value = phone10;
                if (quickCustSameWaCheck) quickCustSameWaCheck.checked = true;
                if (quickCustNameInput) quickCustNameInput.value = '';
                openModal('modal-quick-customer');
                setTimeout(() => {
                    if (quickCustNameInput) quickCustNameInput.focus();
                }, 100);
            } else {
                if (quickCustNameInput) quickCustNameInput.value = query;
                if (quickCustPhoneInput) quickCustPhoneInput.value = '';
                if (quickCustWaInput) quickCustWaInput.value = '';
                if (quickCustSameWaCheck) quickCustSameWaCheck.checked = false;
                openModal('modal-quick-customer');
                setTimeout(() => {
                    if (quickCustPhoneInput) quickCustPhoneInput.focus();
                }, 100);
            }
        }

        function closeQuickCustomerModal() {
            closeModal('modal-quick-customer');
            setTimeout(() => {
                custSearchInput.focus();
                custSearchInput.select();
            }, 60);
        }

        if (quickCustPhoneInput) {
            quickCustPhoneInput.addEventListener('input', () => {
                quickCustPhoneInput.value = quickCustPhoneInput.value.replace(/[^0-9]/g, '').slice(0, 10);
                if (quickCustSameWaCheck && quickCustSameWaCheck.checked) {
                    quickCustWaInput.value = quickCustPhoneInput.value;
                }
            });

            quickCustPhoneInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (quickCustSameWaCheck && quickCustSameWaCheck.checked && !quickCustWaInput.value) {
                        quickCustWaInput.value = quickCustPhoneInput.value;
                    }
                    if (quickCustWaInput) {
                        quickCustWaInput.focus();
                        quickCustWaInput.select();
                    }
                }
            });
        }

        if (quickCustWaInput) {
            quickCustWaInput.addEventListener('input', () => {
                quickCustWaInput.value = quickCustWaInput.value.replace(/[^0-9]/g, '').slice(0, 10);
                if (quickCustSameWaCheck && quickCustPhoneInput && quickCustPhoneInput.value !== quickCustWaInput.value) {
                    quickCustSameWaCheck.checked = false;
                }
            });

            quickCustWaInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (quickCustHasLimitCheck && quickCustHasLimitCheck.checked && quickCustLimitValInput) {
                        quickCustLimitValInput.focus();
                        quickCustLimitValInput.select();
                    } else {
                        submitQuickCustomer();
                    }
                }
            });
        }

        if (quickCustLimitValInput) {
            quickCustLimitValInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    submitQuickCustomer();
                }
            });
        }

        if (quickCustSameWaCheck) {
            quickCustSameWaCheck.addEventListener('change', () => {
                if (quickCustSameWaCheck.checked && quickCustPhoneInput && quickCustWaInput) {
                    quickCustWaInput.value = quickCustPhoneInput.value;
                }
            });
        }

        if (quickCustNameInput) {
            quickCustNameInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (!quickCustNameInput.value.trim()) {
                        if (quickCustErrorEl) {
                            quickCustErrorEl.textContent = 'Customer name is required.';
                            quickCustErrorEl.style.display = 'block';
                        }
                        quickCustNameInput.focus();
                        return;
                    }
                    if (quickCustErrorEl) quickCustErrorEl.style.display = 'none';
                    if (quickCustPhoneInput) {
                        quickCustPhoneInput.focus();
                        quickCustPhoneInput.select();
                    }
                }
            });
        }

        async function submitQuickCustomer() {
            const name = quickCustNameInput ? quickCustNameInput.value.trim() : '';
            const phone = quickCustPhoneInput ? quickCustPhoneInput.value.trim() : '';
            const wa = quickCustWaInput ? quickCustWaInput.value.trim() : '';
            const hasLimit = quickCustHasLimitCheck ? quickCustHasLimitCheck.checked : false;
            const limitVal = (hasLimit && quickCustLimitValInput && quickCustLimitValInput.value !== '') ? parseFloat(quickCustLimitValInput.value) : 0.00;

            if (!name) {
                if (quickCustErrorEl) {
                    quickCustErrorEl.textContent = 'Customer name is required.';
                    quickCustErrorEl.style.display = 'block';
                }
                if (quickCustNameInput) quickCustNameInput.focus();
                return;
            }

            if (quickCustErrorEl) quickCustErrorEl.style.display = 'none';
            if (btnSaveQuickCust) {
                btnSaveQuickCust.disabled = true;
                btnSaveQuickCust.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            }

            try {
                const response = await fetch('pos_api.php?action=quick_create_customer', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        name: name,
                        phone: phone,
                        whatsapp: wa,
                        has_credit_limit: hasLimit,
                        credit_limit: hasLimit ? limitVal : null
                    })
                });
                const res = await response.json();

                if (res.success && res.customer) {
                    currentCustomer = res.customer;
                    updateCustomerDisplay();
                    closeModal('modal-quick-customer');
                    closeModal('modal-customer-selector');

                    if (btnSaveQuickCust) {
                        btnSaveQuickCust.disabled = false;
                        btnSaveQuickCust.innerHTML = '<i class="fa-solid fa-check"></i> Save & Select (Enter)';
                    }

                    if (isSelectingCustomerForPayment || isPaymentModalActive()) {
                        handleCustomerSelectedInPayment();
                        return;
                    }

                    // Auto-focus directly on Sales Rep selection popup modal search bar
                    setTimeout(() => {
                        openSalesRepModal();
                    }, 100);
                } else {
                    if (btnSaveQuickCust) {
                        btnSaveQuickCust.disabled = false;
                        btnSaveQuickCust.innerHTML = '<i class="fa-solid fa-check"></i> Save & Select (Enter)';
                    }
                    if (quickCustErrorEl) {
                        quickCustErrorEl.textContent = res.message || 'Failed to create customer.';
                        quickCustErrorEl.style.display = 'block';
                    }
                }
            } catch (err) {
                console.error("Quick customer creation failed", err);
                if (btnSaveQuickCust) {
                    btnSaveQuickCust.disabled = false;
                    btnSaveQuickCust.innerHTML = '<i class="fa-solid fa-check"></i> Save & Select (Enter)';
                }
                if (quickCustErrorEl) {
                    quickCustErrorEl.textContent = 'Network or server error while creating customer.';
                    quickCustErrorEl.style.display = 'block';
                }
            }
        }

        let pendingLoyaltyCustomer = null;
        let pendingLoyaltyDiscountPct = 0;
        let loyaltyChoiceIndex = 1; // 0 = Cancel, 1 = Apply
        let lastLoyaltyModalOpenTime = 0;

        function showLoyaltyPromptModal(cust, discountPct) {
            pendingLoyaltyCustomer = cust;
            pendingLoyaltyDiscountPct = discountPct;
            loyaltyChoiceIndex = 1;
            lastLoyaltyModalOpenTime = Date.now();

            const nameEl = document.getElementById('loyalty-modal-cust-name');
            const badgeEl = document.getElementById('loyalty-modal-pct-badge');
            const descEl = document.getElementById('loyalty-modal-desc');
            const pctTextEl = document.getElementById('loyalty-modal-pct-text');

            if (nameEl) nameEl.innerText = cust.name;
            if (badgeEl) badgeEl.innerText = `${discountPct}% OFF`;
            if (descEl) descEl.innerHTML = `Customer "<strong>${escapeHtml(cust.name)}</strong>" is an active Loyalty Member eligible for a <strong>${discountPct}%</strong> discount.`;
            if (pctTextEl) pctTextEl.innerText = `${discountPct}%`;

            openModal('modal-loyalty-prompt');
            setTimeout(() => {
                updateLoyaltyChoiceHighlight();
            }, 60);
        }

        function updateLoyaltyChoiceHighlight() {
            const btnApply = document.getElementById('btn-loyalty-apply');
            const btnCancel = document.getElementById('btn-loyalty-cancel');
            if (!btnApply || !btnCancel) return;

            if (loyaltyChoiceIndex === 1) {
                btnApply.classList.add('focused');
                btnCancel.classList.remove('focused');
                btnApply.focus();
            } else {
                btnCancel.classList.add('focused');
                btnApply.classList.remove('focused');
                btnCancel.focus();
            }
        }

        function confirmApplyLoyaltyDiscount() {
            if (pendingLoyaltyDiscountPct > 0) {
                summaryDiscountInput.value = `${pendingLoyaltyDiscountPct}%`;
                calculateTotals();
            }
            closeModal('modal-loyalty-prompt');
            pendingLoyaltyCustomer = null;
            pendingLoyaltyDiscountPct = 0;
            setTimeout(() => {
                openSalesRepModal();
            }, 60);
        }

        function cancelLoyaltyPrompt() {
            closeModal('modal-loyalty-prompt');
            pendingLoyaltyCustomer = null;
            pendingLoyaltyDiscountPct = 0;
            setTimeout(() => {
                openSalesRepModal();
            }, 60);
        }

        function selectCustomerByIndex(idx) {
            if (currentSearchCustomers[idx]) {
                const cust = currentSearchCustomers[idx];
                currentCustomer = cust;
                updateCustomerDisplay();
                closeModal('modal-customer-selector');

                if (isSelectingCustomerForPayment || isPaymentModalActive()) {
                    handleCustomerSelectedInPayment();
                    return;
                }

                // Loyalty member discount prompt (Modal Popup)
                if (cust.is_loyalty == 1 || cust.is_loyalty === '1') {
                    const discountPct = (cust.loyalty_discount_override && parseFloat(cust.loyalty_discount_override) > 0) 
                        ? parseFloat(cust.loyalty_discount_override) 
                        : DEFAULT_LOYALTY_DISCOUNT_PERCENTAGE;

                    setTimeout(() => {
                        showLoyaltyPromptModal(cust, discountPct);
                    }, 80);
                } else {
                    setTimeout(() => {
                        openSalesRepModal();
                    }, 60);
                }
            }
        }

        // Dedicated Payment View & Switch Logic
        document.getElementById('btn-proceed-pay').addEventListener('click', proceedToPayment);

        let isPreparingDraft = false;
        function proceedToPayment() {
            if (isPreparingDraft) return;
            if (Date.now() - lastModalClosedTime < 80) {
                return;
            }
            if (document.querySelector('.pos-modal.active')) {
                return;
            }
            if (cart.length === 0) {
                alert("Cart is empty. Please scan or select items before completing the sale.");
                return;
            }

            isPreparingDraft = true;
            const payHeroBtn = document.getElementById('btn-proceed-pay');
            if (payHeroBtn) payHeroBtn.style.opacity = '0.6';

            

            const payload = {
                action: 'prepare_draft',
                sale_id: activeSaleId,
                customer_id: currentCustomer.id,
                sales_rep_id: currentSalesRep ? currentSalesRep.id : null,
                started_at: invoiceStartTime || new Date().toISOString().slice(0, 19).replace('T', ' '),
                discount_value: summaryDiscountInput.value.trim(),
                applied_promotions: currentAppliedPromotions,
                promo_discount_amount: currentPromoDiscount,
                items: cart.map(it => ({
                    product_id: it.product_id,
                    lot_id: it.lot_id,
                    quantity: it.quantity,
                    unit_price: it.unit_price,
                    original_price: it.original_price || it.unit_price,
                    discount_value: it.discount_value,
                    promo_discount_amount: parseFloat(it.promo_discount_amount) || 0,
                    applied_rule_id: it.applied_rule_id || null,
                    promo_name: it.promo_name || null,
                    is_gift_card: it.is_gift_voucher ? 1 : 0,
                    gift_card_code: it.voucher_code || null,
                    gift_card_expiry: it.gift_card_expiry || null
                }))
            };

            fetch('pos_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(res => {
                isPreparingDraft = false;
                if (payHeroBtn) payHeroBtn.style.opacity = '1';
                if (res.success) {
                    activeSaleId = res.sale_id;
                    openPaymentModal(res.total_amount);
                } else {
                    alert("Error preparing payment draft: " + res.message);
                }
            })
            .catch((err) => {
                isPreparingDraft = false;
                if (payHeroBtn) payHeroBtn.style.opacity = '1';
                alert("Network error: Unable to reach server. Please check your internet connection.");
            });
        }

        let currentVerifiedVoucher = null;
        let appliedSplitVouchers = [];

        function openPaymentModal(totalAmount) {
            paymentAllocations = [];
            currentPayableTotal = parseFloat(totalAmount);
            currentVerifiedVoucher = null;
            appliedSplitVouchers = [];
            resetCardTabMode();
            renderSplitVouchersList();

            // Populate applied Return Credit Notes
            if (appliedCreditNotes && appliedCreditNotes.length > 0) {
                appliedCreditNotes.forEach(cn => {
                    paymentAllocations.push({
                        payment_method: 'Credit Note',
                        amount: parseFloat(cn.amount),
                        reference_no: cn.credit_note_no,
                        credit_note_id: cn.note_id,
                        tendered: parseFloat(cn.amount)
                    });
                });
            }
            
            document.getElementById('pay-modal-total').innerText = `LKR ${currentPayableTotal.toFixed(2)}`;
            document.getElementById('pay-modal-discount').innerText = `- LKR ${currentTotalDiscount.toFixed(2)}`;
            
            const addSplitBtn = document.getElementById('btn-add-split-line');
            if (addSplitBtn) addSplitBtn.disabled = false;

            // Reset split fields for fresh payment
            ['split-cash-amount', 'split-card-amount', 'split-bank-amount', 'split-credit-amount', 'split-voucher-amount', 'split-koko-amount', 'split-cash-tendered', 'split-bank-ref-input', 'split-voucher-code-input'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            const vRes = document.getElementById('split-voucher-res');
            if (vRes) { vRes.style.display = 'none'; vRes.innerHTML = ''; }
            const bankDet = document.getElementById('split-bank-details');
            if (bankDet) bankDet.style.display = 'none';

            updatePaymentSummary();
            switchPaymentMethod('Cash');
            openModal('modal-payment');
        }

        const paymentMethodsList = ['Cash', 'Card', 'Bank', 'Credit', 'Koko', 'Split'];
        let activeKokoOrderId = null;
        let activeKokoPaymentUrl = null;
        let activeKokoPollTimer = null;
        let activeKokoStatus = 'pending';
        let currentKokoChannel = 'qr';

        function switchPaymentMethod(method) {
            activePaymentMethod = method;

            // Re-evaluate promotions for the chosen payment method
            if (typeof evaluatePromotionsRealtime === 'function' && typeof cart !== 'undefined' && cart && cart.length > 0) {
                evaluatePromotionsRealtime();
            }

            // Re-enable split button on method change by default
            const addSplitBtn = document.getElementById('btn-add-split-line');
            if (addSplitBtn) addSplitBtn.disabled = false;

            document.querySelectorAll('.payment-method-btn').forEach(btn => {
                if (btn.getAttribute('data-method') === method) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });

            const singleContainer = document.getElementById('single-payment-method-container');
            const splitContainer = document.getElementById('split-multi-payment-section');

            // Clear any active Koko polling when switching away
            if (method !== 'Koko' && activeKokoPollTimer) {
                clearInterval(activeKokoPollTimer);
                activeKokoPollTimer = null;
            }

            if (method === 'Split') {
                if (singleContainer) singleContainer.style.display = 'none';
                if (splitContainer) splitContainer.style.display = 'block';

                loadBankAccounts();
                loadCardMachines();
                populateCreditCustomerInfo();

                const hasAnyVal = ['split-cash-amount', 'split-card-amount', 'split-bank-amount', 'split-credit-amount', 'split-voucher-amount', 'split-koko-amount']
                    .some(id => (parseFloat(document.getElementById(id)?.value) || 0) > 0) || (appliedSplitVouchers && appliedSplitVouchers.length > 0);

                if (!hasAnyVal) {
                    const remDue = getRemainingDue();
                    const cashSplit = document.getElementById('split-cash-amount');
                    if (cashSplit) cashSplit.value = remDue.toFixed(2);
                    const cashTend = document.getElementById('split-cash-tendered');
                    if (cashTend) cashTend.value = remDue.toFixed(2);
                }
                recalculateSplitSummary();

                setTimeout(() => {
                    const cashSplit = document.getElementById('split-cash-amount');
                    if (cashSplit) { cashSplit.focus(); cashSplit.select(); }
                }, 80);
                return;
            }

            if (singleContainer) singleContainer.style.display = 'block';
            if (splitContainer) splitContainer.style.display = 'none';

            // Update active method label in split amount prompt
            const labelEl = document.getElementById('active-method-label');
            if (labelEl) labelEl.innerText = method;

            const cashSection = document.getElementById('cash-payment-section');
            const cardSection = document.getElementById('card-payment-section');
            const bankSection = document.getElementById('bank-payment-section');
            const creditSection = document.getElementById('credit-payment-section');
            const voucherSection = document.getElementById('voucher-payment-section');
            const kokoSection = document.getElementById('koko-payment-section');

            const splitInput = document.getElementById('pay-split-amount-input');
            const remDue = getRemainingDue();
            if (splitInput) {
                if (method === 'Credit' && currentCustomer && currentCustomer.is_walkin != 1 && currentCustomer.id != 1) {
                    const hasLimit = currentCustomer.credit_limit !== null && currentCustomer.credit_limit !== undefined && currentCustomer.credit_limit !== '';
                    if (hasLimit) {
                        const limit = parseFloat(currentCustomer.credit_limit) || 0;
                        const bal = parseFloat(currentCustomer.credit_balance) || 0;
                        const avail = Math.max(0, limit - bal);
                        const existingCreditAlloc = paymentAllocations
                            .filter(p => p.payment_method === 'Credit')
                            .reduce((sum, p) => sum + p.amount, 0);
                        const remainingAvail = Math.max(0, avail - existingCreditAlloc);
                        splitInput.value = (remainingAvail > 0 ? Math.min(remDue, remainingAvail) : 0).toFixed(2);
                    } else {
                        // Unlimited Credit Facility (No Limit)
                        splitInput.value = remDue > 0 ? remDue.toFixed(2) : '0.00';
                    }
                } else {
                    splitInput.value = remDue > 0 ? remDue.toFixed(2) : '0.00';
                }
            }
            updateSplitButtonLabel();

            // Hide all method sections first
            if (cashSection) cashSection.style.display = 'none';
            if (cardSection) cardSection.style.display = 'none';
            if (bankSection) bankSection.style.display = 'none';
            if (creditSection) creditSection.style.display = 'none';
            if (voucherSection) voucherSection.style.display = 'none';
            if (kokoSection) kokoSection.style.display = 'none';

            if (method === 'Cash') {
                if (cashSection) cashSection.style.display = 'block';
                const cashGiven = document.getElementById('pay-cash-given-input');
                if (cashGiven) cashGiven.value = (splitInput ? splitInput.value : remDue.toFixed(2));
                calculateCashBalance();
                setTimeout(() => {
                    if (cashGiven) { cashGiven.focus(); cashGiven.select(); }
                }, 80);
            } else if (method === 'Card') {
                if (cardSection) cardSection.style.display = 'block';
                loadCardMachines();
                if (isCardTabMultiMode) {
                    onCardTabMultiRowChanged();
                } else {
                    onCardMachineSelected();
                }
                setTimeout(() => {
                    const mSelect = document.getElementById('pay-card-machine-select');
                    if (mSelect && !isCardTabMultiMode) mSelect.focus();
                }, 80);
            } else if (method === 'Bank') {
                if (bankSection) bankSection.style.display = 'block';
                loadBankAccounts();
                setTimeout(() => {
                    const bankSelect = document.getElementById('pay-bank-account-select');
                    if (bankSelect) bankSelect.focus();
                }, 80);
            } else if (method === 'Credit') {
                if (creditSection) creditSection.style.display = 'block';
                populateCreditCustomerInfo();
                setTimeout(() => {
                    if (splitInput) { splitInput.focus(); splitInput.select(); }
                }, 80);
            } else if (method === 'Koko') {
                if (kokoSection) kokoSection.style.display = 'block';
                initiateKokoPaymentOrder();
            }
        }

        function populateCreditCustomerInfo() {
            const nameEl = document.getElementById('credit-cust-name');
            const phoneEl = document.getElementById('credit-cust-phone');
            const limitEl = document.getElementById('credit-cust-limit');
            const balEl = document.getElementById('credit-cust-balance');
            const availEl = document.getElementById('credit-cust-available');
            const warningEl = document.getElementById('credit-walkin-warning');
            const addSplitBtn = document.getElementById('btn-add-split-line');
            const splitCreditInfo = document.getElementById('split-credit-info');

            if (!currentCustomer) {
                if (warningEl) {
                    warningEl.innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; width: 100%;">
                            <span><i class="fa-solid fa-triangle-exclamation me-1"></i> No customer selected. Please select a customer for credit sales.</span>
                            <button type="button" id="btn-credit-select-cust" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #dc2626; color: #ffffff; border: none; padding: 4px 10px; border-radius: 7px; font-size: 0.76rem; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="fa-solid fa-user-plus"></i> Select Customer
                            </button>
                        </div>
                    `;
                    warningEl.style.display = 'block';
                }
                if (splitCreditInfo) {
                    splitCreditInfo.innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #dc2626; font-weight: 700;"><i class="fa-solid fa-triangle-exclamation me-1"></i> No customer selected.</span>
                            <button type="button" id="split-change-cust-btn" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #fffbeb; border: 1px solid #fcd34d; color: #b45309; font-size: 0.7rem; font-weight: 800; padding: 2px 7px; border-radius: 5px; cursor: pointer;">
                                <i class="fa-solid fa-user-plus me-1"></i> Select
                            </button>
                        </div>
                    `;
                }
                if (addSplitBtn && activePaymentMethod === 'Credit') addSplitBtn.disabled = true;
                return;
            }

            const isWalkin = currentCustomer.is_walkin == 1 || currentCustomer.id == 1;
            if (isWalkin) {
                if (nameEl) nameEl.innerText = 'Walk-in Customer (General)';
                if (phoneEl) phoneEl.innerText = '-';
                if (limitEl) limitEl.innerText = 'LKR 0.00';
                if (balEl) balEl.innerText = 'LKR 0.00';
                if (availEl) availEl.innerText = 'LKR 0.00';
                if (warningEl) {
                    warningEl.innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; width: 100%;">
                            <span><i class="fa-solid fa-triangle-exclamation me-1"></i> Credit payment is strictly prohibited for Walk-in Customers. Please assign a registered customer first.</span>
                            <button type="button" id="btn-credit-select-cust" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #dc2626; color: #ffffff; border: none; padding: 4px 10px; border-radius: 7px; font-size: 0.76rem; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="fa-solid fa-user-plus"></i> Select Customer
                            </button>
                        </div>
                    `;
                    warningEl.style.display = 'block';
                }
                if (splitCreditInfo) {
                    splitCreditInfo.innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #dc2626; font-weight: 700;"><i class="fa-solid fa-triangle-exclamation me-1"></i> Credit not permitted for Walk-in.</span>
                            <button type="button" id="split-change-cust-btn" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #fffbeb; border: 1px solid #fcd34d; color: #b45309; font-size: 0.7rem; font-weight: 800; padding: 2px 7px; border-radius: 5px; cursor: pointer;">
                                <i class="fa-solid fa-user-pen me-1"></i> Select
                            </button>
                        </div>
                    `;
                }
                if (addSplitBtn && activePaymentMethod === 'Credit') addSplitBtn.disabled = true;
            } else {
                const hasLimit = currentCustomer.credit_limit !== null && currentCustomer.credit_limit !== undefined && currentCustomer.credit_limit !== '';
                const bal = parseFloat(currentCustomer.credit_balance) || 0;

                if (nameEl) nameEl.innerText = currentCustomer.name;
                if (phoneEl) phoneEl.innerText = currentCustomer.phone || '-';
                if (balEl) balEl.innerText = `LKR ${bal.toFixed(2)}`;

                if (!hasLimit) {
                    // Unlimited / No Limit
                    if (limitEl) limitEl.innerText = 'No Limit';
                    if (availEl) availEl.innerText = 'Unlimited';

                    if (splitCreditInfo) {
                        splitCreditInfo.innerHTML = `
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 175px;">
                                    <strong>${escapeHtml(currentCustomer.name)}</strong> (Avail: <strong style="color: #16a34a;">Unlimited</strong>)
                                </span>
                                <button type="button" id="split-change-cust-btn" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #fffbeb; border: 1px solid #fcd34d; color: #b45309; font-size: 0.7rem; font-weight: 800; padding: 2px 7px; border-radius: 5px; cursor: pointer;">
                                    <i class="fa-solid fa-user-pen me-1"></i> Change
                                </button>
                            </div>
                        `;
                    }
                    if (warningEl) warningEl.style.display = 'none';
                    if (addSplitBtn && activePaymentMethod === 'Credit') addSplitBtn.disabled = false;
                } else {
                    const limit = parseFloat(currentCustomer.credit_limit) || 0;
                    const avail = Math.max(0, limit - bal);
                    const existingCreditAlloc = paymentAllocations
                        .filter(p => p.payment_method === 'Credit')
                        .reduce((sum, p) => sum + p.amount, 0);
                    const remainingAvail = Math.max(0, avail - existingCreditAlloc);

                    if (limitEl) limitEl.innerText = `LKR ${limit.toFixed(2)}`;
                    if (availEl) availEl.innerText = `LKR ${avail.toFixed(2)}`;

                    if (splitCreditInfo) {
                        splitCreditInfo.innerHTML = `
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 175px;">
                                    <strong>${escapeHtml(currentCustomer.name)}</strong> (Avail: <strong style="color: #16a34a;">${avail.toFixed(2)}</strong>)
                                </span>
                                <button type="button" id="split-change-cust-btn" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #fffbeb; border: 1px solid #fcd34d; color: #b45309; font-size: 0.7rem; font-weight: 800; padding: 2px 7px; border-radius: 5px; cursor: pointer;">
                                    <i class="fa-solid fa-user-pen me-1"></i> Change
                                </button>
                            </div>
                        `;
                    }

                    if (limit <= 0) {
                        if (warningEl) {
                            warningEl.innerHTML = `
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; width: 100%;">
                                    <span><i class="fa-solid fa-triangle-exclamation me-1"></i> Customer "<strong>${escapeHtml(currentCustomer.name)}</strong>" has no credit facility (Credit Limit: LKR 0.00).</span>
                                    <button type="button" id="btn-credit-change-cust-warn" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #dc2626; color: #ffffff; border: none; padding: 4px 10px; border-radius: 7px; font-size: 0.76rem; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                                        <i class="fa-solid fa-user-pen"></i> Change Customer
                                    </button>
                                </div>
                            `;
                            warningEl.style.display = 'block';
                        }
                        if (addSplitBtn && activePaymentMethod === 'Credit') addSplitBtn.disabled = true;
                    } else if (remainingAvail <= 0) {
                        if (warningEl) {
                            warningEl.innerHTML = `
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; width: 100%;">
                                    <span><i class="fa-solid fa-triangle-exclamation me-1"></i> Credit limit reached for "<strong>${escapeHtml(currentCustomer.name)}</strong>"! Limit: LKR ${limit.toFixed(2)}, Outstanding: LKR ${bal.toFixed(2)}.</span>
                                    <button type="button" id="btn-credit-change-cust-warn" class="btn-credit-cust-action" onclick="openCustomerModalFromCredit()" style="background: #dc2626; color: #ffffff; border: none; padding: 4px 10px; border-radius: 7px; font-size: 0.76rem; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                                        <i class="fa-solid fa-user-pen"></i> Change Customer
                                    </button>
                                </div>
                            `;
                            warningEl.style.display = 'block';
                        }
                        if (addSplitBtn && activePaymentMethod === 'Credit') addSplitBtn.disabled = true;
                    } else {
                        if (warningEl) warningEl.style.display = 'none';
                        if (addSplitBtn && activePaymentMethod === 'Credit') addSplitBtn.disabled = false;
                    }
                }
            }
        }

        function verifyVoucherCode() {
            const vInput = document.getElementById('pay-voucher-code-input');
            const code = vInput ? vInput.value.trim() : '';
            const resEl = document.getElementById('voucher-verification-result');
            const btn = document.getElementById('btn-verify-voucher');

            if (!code) {
                alert("Please enter a gift voucher barcode or code.");
                if (vInput) vInput.focus();
                return;
            }

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>';
            }

            const remDue = getRemainingDue();
            fetch(`pos_api.php?action=validate_voucher&code=${encodeURIComponent(code)}&payable=${encodeURIComponent(remDue)}`)
                .then(r => r.json())
                .then(res => {
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa-solid fa-magnifying-glass me-1"></i> Verify';
                    }
                    if (resEl) resEl.style.display = 'block';
                    if (res.valid && res.voucher) {
                        currentVerifiedVoucher = res.voucher;
                        const vAmt = parseFloat(res.voucher.amount);
                        if (resEl) {
                            resEl.style.background = '#dcfce7';
                            resEl.style.color = '#15803d';
                            resEl.style.border = '1px solid #86efac';
                            resEl.innerHTML = `<i class="fa-solid fa-circle-check me-1"></i> <strong>Valid Voucher:</strong> LKR ${vAmt.toFixed(2)} (Expires: ${res.voucher.expiry_date})`;
                        }
                        const splitInput = document.getElementById('pay-split-amount-input');
                        if (splitInput) {
                            splitInput.value = vAmt.toFixed(2);
                            updateSplitButtonLabel();
                        }
                    } else {
                        currentVerifiedVoucher = null;
                        if (resEl) {
                            resEl.style.background = '#fee2e2';
                            resEl.style.color = '#991b1b';
                            resEl.style.border = '1px solid #fca5a5';
                            resEl.innerHTML = `<i class="fa-solid fa-circle-xmark me-1"></i> ${escapeHtml(res.message || 'Invalid voucher.')}`;
                        }
                    }
                })
                .catch(err => {
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa-solid fa-magnifying-glass me-1"></i> Verify';
                    }
                    alert("Error validating voucher: " + err.message);
                });
        }

        function renderSplitVouchersList() {
            const listEl = document.getElementById('split-vouchers-list');
            const badgeEl = document.getElementById('split-voucher-total-badge');
            const hiddenInp = document.getElementById('split-voucher-amount');
            
            const totalVoucherAmt = appliedSplitVouchers.reduce((sum, v) => sum + (parseFloat(v.amount) || 0), 0);
            if (hiddenInp) hiddenInp.value = totalVoucherAmt.toFixed(2);
            
            if (badgeEl) {
                badgeEl.innerText = `${appliedSplitVouchers.length} Applied (LKR ${totalVoucherAmt.toFixed(2)})`;
            }
            
            if (!listEl) return;
            
            if (appliedSplitVouchers.length === 0) {
                listEl.innerHTML = `<div style="font-size: 0.72rem; color: #94a3b8; font-style: italic; padding: 4px 2px;">No vouchers applied yet. Scan or enter barcode above.</div>`;
                return;
            }
            
            let html = '';
            appliedSplitVouchers.forEach(v => {
                const amt = parseFloat(v.amount) || 0;
                html += `
                    <div class="split-voucher-row" style="display: flex; justify-content: space-between; align-items: center; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 7px; padding: 4px 8px;">
                        <div style="display: flex; flex-direction: column; gap: 1px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 60%;">
                            <span style="font-weight: 800; font-size: 0.78rem; color: #115e59; font-family: 'Outfit', sans-serif;">
                                <i class="fa-solid fa-ticket me-1" style="color: #14b8a6;"></i> ${escapeHtml(v.voucher_code)}
                            </span>
                            <span style="font-size: 0.68rem; color: #64748b; font-weight: 600;">Expires: ${escapeHtml(v.expiry_date || 'N/A')}</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-weight: 900; font-size: 0.86rem; color: #0f766e;">LKR ${amt.toFixed(2)}</span>
                            <button type="button" onclick="removeSplitVoucher('${escapeHtml(v.voucher_code)}')" style="background: #fee2e2; border: 1px solid #fca5a5; color: #dc2626; border-radius: 5px; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 0.7rem;" title="Remove voucher">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            listEl.innerHTML = html;
        }

        function removeSplitVoucher(code) {
            appliedSplitVouchers = appliedSplitVouchers.filter(v => v.voucher_code !== code);
            renderSplitVouchersList();
            recalculateSplitSummary();
            const resEl = document.getElementById('split-voucher-res');
            if (resEl) {
                resEl.style.display = 'none';
                resEl.innerHTML = '';
            }
            const vInput = document.getElementById('split-voucher-code-input');
            if (vInput) vInput.focus();
        }

        function addSplitVoucher() {
            const vInput = document.getElementById('split-voucher-code-input');
            const code = vInput ? vInput.value.trim() : '';
            const resEl = document.getElementById('split-voucher-res');
            const btn = document.getElementById('split-btn-verify-voucher');

            if (!code) {
                alert("Please enter a gift voucher barcode or code.");
                if (vInput) vInput.focus();
                return;
            }

            // Check if already added
            if (appliedSplitVouchers.some(v => v.voucher_code.toLowerCase() === code.toLowerCase())) {
                if (resEl) {
                    resEl.style.display = 'block';
                    resEl.style.background = '#fee2e2';
                    resEl.style.color = '#991b1b';
                    resEl.style.border = '1px solid #fca5a5';
                    resEl.innerHTML = `<i class="fa-solid fa-triangle-exclamation me-1"></i> Voucher "<strong>${escapeHtml(code)}</strong>" has already been added to this sale.`;
                }
                if (vInput) { vInput.focus(); vInput.select(); }
                return;
            }

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            }

            const currentVoucherSum = appliedSplitVouchers.reduce((sum, v) => sum + (parseFloat(v.amount) || 0), 0);
            const remainingPayableForVoucher = Math.max(0, currentPayableTotal - currentVoucherSum);

            fetch(`pos_api.php?action=validate_voucher&code=${encodeURIComponent(code)}&payable=${encodeURIComponent(remainingPayableForVoucher)}`)
                .then(r => r.json())
                .then(res => {
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa-solid fa-plus me-1"></i> Add';
                    }
                    if (resEl) resEl.style.display = 'block';

                    if (res.valid && res.voucher) {
                        const vAmt = parseFloat(res.voucher.amount) || 0;
                        if (vAmt > remainingPayableForVoucher) {
                            resEl.style.background = '#fee2e2';
                            resEl.style.color = '#991b1b';
                            resEl.style.border = '1px solid #fca5a5';
                            resEl.innerHTML = `<i class="fa-solid fa-circle-xmark me-1"></i> Voucher value (LKR ${vAmt.toFixed(2)}) exceeds remaining invoice amount (LKR ${remainingPayableForVoucher.toFixed(2)}). Partial voucher usage is not permitted.`;
                            if (vInput) { vInput.focus(); vInput.select(); }
                            return;
                        }

                        appliedSplitVouchers.push({
                            id: res.voucher.id,
                            voucher_code: res.voucher.voucher_code,
                            amount: vAmt,
                            expiry_date: res.voucher.expiry_date
                        });

                        resEl.style.background = '#dcfce7';
                        resEl.style.color = '#15803d';
                        resEl.style.border = '1px solid #86efac';
                        resEl.innerHTML = `<i class="fa-solid fa-circle-check me-1"></i> Added: <strong>${escapeHtml(res.voucher.voucher_code)}</strong> (LKR ${vAmt.toFixed(2)})`;

                        renderSplitVouchersList();
                        recalculateSplitSummary();

                        if (vInput) {
                            vInput.value = '';
                            vInput.focus();
                        }
                    } else {
                        if (resEl) {
                            resEl.style.background = '#fee2e2';
                            resEl.style.color = '#991b1b';
                            resEl.style.border = '1px solid #fca5a5';
                            resEl.innerHTML = `<i class="fa-solid fa-circle-xmark me-1"></i> ${escapeHtml(res.message || 'Invalid voucher.')}`;
                        }
                        if (vInput) { vInput.focus(); vInput.select(); }
                    }
                })
                .catch(err => {
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa-solid fa-plus me-1"></i> Add';
                    }
                    alert("Error validating voucher: " + err.message);
                });
        }

        function verifySplitVoucher() {
            addSplitVoucher();
        }

        function setSplitCashTendered(val) {
            const cashAmt = parseFloat(document.getElementById('split-cash-amount')?.value) || 0;
            const tendInput = document.getElementById('split-cash-tendered');
            if (!tendInput) return;
            if (val === 'exact') {
                tendInput.value = cashAmt.toFixed(2);
            } else {
                tendInput.value = parseFloat(val).toFixed(2);
            }
            recalculateSplitSummary();
            tendInput.focus();
        }

        function fillSplitField(fieldId) {
            const nonCardFields = ['split-cash-amount', 'split-bank-amount', 'split-credit-amount', 'split-voucher-amount', 'split-koko-amount'];
            let otherSum = 0;
            nonCardFields.forEach(f => {
                if (f !== fieldId) {
                    otherSum += (parseFloat(document.getElementById(f)?.value) || 0);
                }
            });

            // If filling a card field, add all other card row amounts except the target
            if (fieldId === 'split-card-amount' || String(fieldId).startsWith('split-card-amount-')) {
                document.querySelectorAll('.split-card-row-amount').forEach(inp => {
                    if (inp.id !== fieldId) {
                        otherSum += (parseFloat(inp.value) || 0);
                    }
                });
            } else {
                // If filling non-card field, add all card rows
                document.querySelectorAll('.split-card-row-amount').forEach(inp => {
                    otherSum += (parseFloat(inp.value) || 0);
                });
            }

            // Include applied Return Credit Notes
            const creditNotesAllocated = (typeof appliedCreditNotes !== 'undefined' && Array.isArray(appliedCreditNotes))
                ? appliedCreditNotes.reduce((sum, cn) => sum + (parseFloat(cn.amount) || 0), 0)
                : 0;
            otherSum += creditNotesAllocated;

            const rem = Math.max(0, currentPayableTotal - otherSum);
            const targetEl = document.getElementById(fieldId);
            if (targetEl) {
                targetEl.value = rem.toFixed(2);
                if (fieldId === 'split-cash-amount') {
                    const tendInput = document.getElementById('split-cash-tendered');
                    if (tendInput) tendInput.value = rem.toFixed(2);
                }
                if (fieldId === 'split-card-amount' || String(fieldId).startsWith('split-card-amount-')) {
                    const idx = targetEl.getAttribute('data-idx') || 1;
                    onSplitCardRowChanged(idx);
                }
            }
            recalculateSplitSummary();
            if (fieldId === 'split-koko-amount') {
                onSplitKokoAmountChanged();
            }
            if (targetEl) {
                targetEl.focus();
                targetEl.select();
            }
        }

        function recalculateSplitSummary() {
            const cashAmt = parseFloat(document.getElementById('split-cash-amount')?.value) || 0;
            const bankAmt = parseFloat(document.getElementById('split-bank-amount')?.value) || 0;
            const creditAmt = parseFloat(document.getElementById('split-credit-amount')?.value) || 0;
            const voucherAmt = (typeof appliedSplitVouchers !== 'undefined' && Array.isArray(appliedSplitVouchers))
                ? appliedSplitVouchers.reduce((sum, v) => sum + (parseFloat(v.amount) || 0), 0)
                : (parseFloat(document.getElementById('split-voucher-amount')?.value) || 0);
            const kokoAmt = parseFloat(document.getElementById('split-koko-amount')?.value) || 0;

            const splitVoucherHidden = document.getElementById('split-voucher-amount');
            if (splitVoucherHidden) splitVoucherHidden.value = voucherAmt.toFixed(2);

            const vBadge = document.getElementById('split-voucher-total-badge');
            if (vBadge) {
                const count = (typeof appliedSplitVouchers !== 'undefined' && Array.isArray(appliedSplitVouchers)) ? appliedSplitVouchers.length : 0;
                vBadge.innerText = `${count} Applied (LKR ${voucherAmt.toFixed(2)})`;
            }

            // Multi-Card split summary calculation
            let cardAmt = 0;
            let totalCardFee = 0;
            let cardRowCount = 0;
            document.querySelectorAll('.split-card-row-amount').forEach(inp => {
                const rowAmt = parseFloat(inp.value) || 0;
                cardAmt += rowAmt;
                if (rowAmt > 0) cardRowCount++;
            });

            document.querySelectorAll('.split-card-entry').forEach(row => {
                const idx = row.getAttribute('data-card-idx');
                const inp = row.querySelector('.split-card-row-amount');
                const sel = row.querySelector('.split-card-row-select');
                const rowAmt = parseFloat(inp?.value) || 0;
                if (rowAmt > 0 && sel && sel.value) {
                    const opt = sel.options[sel.selectedIndex];
                    const feeRate = parseFloat(opt?.dataset.fee || 0);
                    const fixedFee = parseFloat(opt?.dataset.fixed || 0);
                    const pctFee = Math.round(((rowAmt * feeRate) / 100.0) * 100) / 100;
                    totalCardFee += Math.round((pctFee + fixedFee) * 100) / 100;
                }
            });

            const multiCardSummary = document.getElementById('split-card-multi-summary');
            if (multiCardSummary) {
                if (cardRowCount > 1) {
                    multiCardSummary.style.display = 'flex';
                    const multiGross = document.getElementById('split-card-multi-gross');
                    const multiFee = document.getElementById('split-card-multi-fee');
                    if (multiGross) multiGross.innerText = `LKR ${cardAmt.toFixed(2)}`;
                    if (multiFee) multiFee.innerText = `LKR ${totalCardFee.toFixed(2)}`;
                } else {
                    multiCardSummary.style.display = 'none';
                }
            }

            const creditNotesAmt = (typeof appliedCreditNotes !== 'undefined' && Array.isArray(appliedCreditNotes))
                ? appliedCreditNotes.reduce((sum, cn) => sum + (parseFloat(cn.amount) || 0), 0)
                : 0;

            const totalAllocated = cashAmt + cardAmt + bankAmt + creditAmt + voucherAmt + kokoAmt + creditNotesAmt;
            const remainingDue = Math.max(0, currentPayableTotal - totalAllocated);

            const totalAllocEl = document.getElementById('lbl-total-allocated');
            const remainingEl = document.getElementById('pay-modal-remaining');
            if (totalAllocEl) totalAllocEl.innerText = `LKR ${totalAllocated.toFixed(2)}`;
            if (remainingEl) {
                remainingEl.innerText = `LKR ${remainingDue.toFixed(2)}`;
                remainingEl.style.color = (remainingDue <= 0.001) ? '#15803d' : '#dc2626';
            }

            // Toggle Bank Details conditional visibility: ONLY show if split-bank-amount > 0
            const bankDetails = document.getElementById('split-bank-details');
            if (bankDetails) {
                bankDetails.style.display = (bankAmt > 0) ? 'block' : 'none';
                if (bankAmt > 0) loadBankAccounts();
            }


            // Toggle Koko Details conditional visibility: ONLY show if split-koko-amount > 0
            const splitKokoDetails = document.getElementById('split-koko-details');
            const splitKokoHelpNote = document.getElementById('split-koko-help-note');
            if (splitKokoDetails) {
                splitKokoDetails.style.display = (kokoAmt > 0) ? 'block' : 'none';
            }
            if (splitKokoHelpNote) {
                splitKokoHelpNote.style.display = (kokoAmt > 0) ? 'none' : 'block';
            }

            // Update Split Cash Change
            const cashTendered = parseFloat(document.getElementById('split-cash-tendered')?.value) || 0;
            const changeBadge = document.getElementById('split-cash-change-badge');
            if (changeBadge) {
                if (cashAmt > 0 && cashTendered > 0) {
                    const chg = Math.max(0, cashTendered - cashAmt);
                    changeBadge.innerText = `Change: LKR ${chg.toFixed(2)}`;
                    changeBadge.style.color = (cashTendered >= cashAmt) ? '#16a34a' : '#dc2626';
                } else {
                    changeBadge.innerText = 'Change: LKR 0.00';
                    changeBadge.style.color = '#16a34a';
                }
            }
        }

        function setSplitExactRemaining() {
            const splitInput = document.getElementById('pay-split-amount-input');
            const rem = getRemainingDue();
            if (splitInput) {
                splitInput.value = rem.toFixed(2);
                updateSplitButtonLabel();
            }
            if (activePaymentMethod === 'Cash') {
                const cashGiven = document.getElementById('pay-cash-given-input');
                if (cashGiven) cashGiven.value = rem.toFixed(2);
                calculateCashBalance();
            } else if (activePaymentMethod === 'Card') {
                if (isCardTabMultiMode) {
                    onCardTabMultiRowChanged();
                } else {
                    onCardMachineSelected();
                }
            }
        }

        function setCashTendered(val) {
            const cashGiven = document.getElementById('pay-cash-given-input');
            const splitInput = document.getElementById('pay-split-amount-input');
            const currentSplit = parseFloat(splitInput ? splitInput.value : 0) || getRemainingDue();

            if (val === 'exact') {
                if (cashGiven) cashGiven.value = currentSplit.toFixed(2);
            } else {
                if (cashGiven) cashGiven.value = parseFloat(val).toFixed(2);
            }
            calculateCashBalance();
            if (cashGiven) cashGiven.focus();
        }

        function updateSplitButtonLabel() {
            const splitInput = document.getElementById('pay-split-amount-input');
            const lbl = document.getElementById('btn-split-amt-lbl');
            if (splitInput && lbl) {
                const val = parseFloat(splitInput.value) || 0;
                lbl.innerText = `LKR ${val.toFixed(2)}`;
            }
        }

        function renderKokoQrCode(paymentUrl, fallbackSvg = null, targetBoxId = 'koko-qr-box', size = 230) {
            const curQrBox = document.getElementById(targetBoxId);
            if (!curQrBox) return;

            curQrBox.innerHTML = '';
            if (!paymentUrl) {
                if (fallbackSvg) {
                    curQrBox.innerHTML = fallbackSvg;
                } else {
                    curQrBox.innerHTML = '<div style="color: #64748b; font-size: 0.85rem; padding: 40px 0;"><i class="fa-solid fa-spinner fa-spin me-1"></i> Generating Dynamic Koko QR...</div>';
                }
                return;
            }

            if (typeof QRCode !== 'undefined') {
                try {
                    new QRCode(curQrBox, {
                        text: paymentUrl,
                        width: size,
                        height: size,
                        colorDark: "#000000",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.M
                    });
                    console.log(`[KOKO] Authentic client-side QR Code successfully generated in ${targetBoxId} (${size}x${size}) for:`, paymentUrl);
                    return;
                } catch (e) {
                    console.warn("[KOKO] QRCode generation failed, falling back:", e);
                }
            } else {
                console.warn("[KOKO] QRCode library not yet loaded, injecting fallback...");
                const s = document.createElement('script');
                s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
                s.onload = () => {
                    renderKokoQrCode(paymentUrl, fallbackSvg, targetBoxId, size);
                };
                document.head.appendChild(s);
            }

            if (fallbackSvg) {
                curQrBox.innerHTML = fallbackSvg;
            } else {
                curQrBox.innerHTML = '<div style="color: #64748b; font-size: 0.85rem; padding: 25px 0;">QR code ready. Use link tab if scanner does not open.</div>';
            }
        }

        let activeSplitKokoOrderId = null;
        let activeSplitKokoPaymentUrl = null;
        let splitKokoPollTimer = null;
        let splitKokoDebounceTimer = null;

        function onSplitKokoAmountChanged() {
            recalculateSplitSummary();
            const val = parseFloat(document.getElementById('split-koko-amount')?.value) || 0;
            const details = document.getElementById('split-koko-details');
            const helpNote = document.getElementById('split-koko-help-note');
            const instEl = document.getElementById('split-koko-installment');

            if (val > 0) {
                if (details) details.style.display = 'block';
                if (helpNote) helpNote.style.display = 'none';
                if (instEl) instEl.innerText = `3 x LKR ${(val / 3).toFixed(2)}`;
                const splitFeeEl = document.getElementById('split-koko-fee-calc-note');
                if (splitFeeEl) {
                    const feeAmt = (val * KOKO_FEE_PCT) / 100.0;
                    const netAmt = val - feeAmt;
                    const bankInfo = KOKO_LINKED_BANK ? ` &bull; Direct Deposit: <span style="color:#15803d; font-weight:700;"><i class="fa-solid fa-building-columns me-1"></i>${KOKO_LINKED_BANK}</span>` : '';
                    splitFeeEl.innerHTML = `Fee (${KOKO_FEE_PCT}%): <span style="color:#dc2626;">LKR ${feeAmt.toFixed(2)}</span> &bull; Net: LKR ${netAmt.toFixed(2)}${bankInfo}`;
                }

                clearTimeout(splitKokoDebounceTimer);
                splitKokoDebounceTimer = setTimeout(() => {
                    initiateSplitKokoPayment(false);
                }, 400);
            } else {
                if (details) details.style.display = 'none';
                if (helpNote) helpNote.style.display = 'block';
                if (splitKokoPollTimer) {
                    clearInterval(splitKokoPollTimer);
                    splitKokoPollTimer = null;
                }
                activeSplitKokoOrderId = null;
                activeSplitKokoPaymentUrl = null;
            }
        }

        function initiateSplitKokoPayment(force = false) {
            const val = parseFloat(document.getElementById('split-koko-amount')?.value) || 0;
            if (val <= 0) return;

            const qrBox = document.getElementById('split-koko-qr-box');
            if (qrBox) {
                qrBox.innerHTML = '<div style="color: #64748b; font-size: 0.74rem;"><i class="fa-solid fa-spinner fa-spin me-1"></i> Generating Koko QR...</div>';
            }

            const statusInd = document.getElementById('split-koko-status-indicator');
            if (statusInd) statusInd.style.background = '#eab308';
            const statusLbl = document.getElementById('split-koko-status-lbl');
            if (statusLbl) {
                statusLbl.innerText = 'Awaiting Payment...';
                statusLbl.style.color = '#0f172a';
            }
            const orderRefLbl = document.getElementById('split-koko-order-ref');
            if (orderRefLbl) orderRefLbl.innerText = 'Initiating order...';

            if (splitKokoPollTimer) {
                clearInterval(splitKokoPollTimer);
                splitKokoPollTimer = null;
            }

            let custPhone = (currentCustomer && currentCustomer.phone) ? currentCustomer.phone : '';

            const orderPayload = {
                action: 'create_order',
                amount: val,
                invoice_no: 'INV-' + (activeSaleId || Date.now()),
                channel: 'qr',
                customer_phone: custPhone,
                customer_name: currentCustomer ? currentCustomer.name : 'Walk-in Customer',
                sale_id: activeSaleId
            };

            console.log("[KOKO SPLIT] Initiating payment order request...", orderPayload);

            fetch('koko_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderPayload)
            })
            .then(res => res.json())
            .then(res => {
                console.log("[KOKO SPLIT] Order creation response:", res);
                if (res.success) {
                    activeSplitKokoOrderId = res.koko_order_id;
                    activeSplitKokoPaymentUrl = res.payment_url || null;

                    renderKokoQrCode(activeSplitKokoPaymentUrl, res.qr_svg, 'split-koko-qr-box', 165);

                    if (orderRefLbl) orderRefLbl.innerText = `Order: ${res.koko_order_id}`;

                    splitKokoPollTimer = setInterval(() => {
                        pollSplitKokoStatus(activeSplitKokoOrderId);
                    }, 3000);
                } else {
                    console.error("[KOKO SPLIT] Gateway rejected order creation:", res.message);
                    if (qrBox) {
                        qrBox.innerHTML = `<div style="color: #dc2626; font-size: 0.72rem; padding: 10px;"><i class="fa-solid fa-circle-exclamation me-1"></i> ${escapeHtml(res.message || 'Error generating QR')}</div>`;
                    }
                }
            })
            .catch(err => {
                console.error("[KOKO SPLIT] Exception:", err);
                if (qrBox) {
                    qrBox.innerHTML = '<div style="color: #dc2626; font-size: 0.72rem; padding: 10px;"><i class="fa-solid fa-circle-exclamation me-1"></i> Network error</div>';
                }
            });
        }

        function pollSplitKokoStatus(orderId) {
            if (!orderId) {
                if (splitKokoPollTimer) {
                    clearInterval(splitKokoPollTimer);
                    splitKokoPollTimer = null;
                }
                return;
            }

            fetch(`koko_api.php?action=check_status&order_id=${encodeURIComponent(orderId)}`)
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.status === 'paid') {
                        onSplitKokoPaymentApproved(res);
                    }
                })
                .catch(err => console.error("[KOKO SPLIT] Auto-poll error:", err));
        }

        function onSplitKokoPaymentApproved(tx) {
            console.log("[KOKO SPLIT] Payment APPROVED:", tx);
            if (splitKokoPollTimer) {
                clearInterval(splitKokoPollTimer);
                splitKokoPollTimer = null;
            }
            const ind = document.getElementById('split-koko-status-indicator');
            if (ind) ind.style.background = '#16a34a';
            const lbl = document.getElementById('split-koko-status-lbl');
            if (lbl) {
                lbl.innerText = 'Payment Verified & Approved!';
                lbl.style.color = '#15803d';
            }
            const refLbl = document.getElementById('split-koko-order-ref');
            if (refLbl) {
                refLbl.innerText = `Tx: ${tx.koko_payment_id || tx.koko_order_id}`;
            }
        }

        function checkSplitKokoStatusManual() {
            if (!activeSplitKokoOrderId) {
                alert("No active Split KOKO order initiated. Please enter an amount first.");
                return;
            }
            const lbl = document.getElementById('split-koko-status-lbl');
            if (lbl) lbl.innerText = 'Checking...';

            fetch(`koko_api.php?action=check_status&order_id=${encodeURIComponent(activeSplitKokoOrderId)}`)
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        if (res.status === 'paid') {
                            onSplitKokoPaymentApproved(res);
                            alert("KOKO Payment verified as PAID!");
                        } else {
                            if (lbl) lbl.innerText = 'Awaiting Payment...';
                            alert(`Order status: ${res.status.toUpperCase()}. Awaiting customer payment on KOKO.`);
                        }
                    } else {
                        alert(res.message || "Failed to check order status.");
                    }
                })
                .catch(err => alert("Error checking status: " + err.message));
        }

        function verifySplitKokoInstant() {
            if (!activeSplitKokoOrderId) {
                alert("Please enter a Koko amount first.");
                return;
            }
            if (confirm("Confirm that customer has approved and paid the KOKO installment on their device?")) {
                onSplitKokoPaymentApproved({ koko_order_id: activeSplitKokoOrderId, koko_payment_id: 'MANUAL-KOKO-' + Date.now() });
            }
        }

        function switchKokoTab(tab) {
            currentKokoChannel = tab;
            document.querySelectorAll('.koko-tab-btn').forEach(btn => {
                btn.classList.remove('active');
                btn.style.background = 'transparent';
                btn.style.color = '#475569';
            });
            const activeBtn = document.getElementById(`tab-koko-${tab}`);
            if (activeBtn) {
                activeBtn.classList.add('active');
                activeBtn.style.background = '#0f172a';
                activeBtn.style.color = '#ffffff';
            }

            document.getElementById('koko-view-qr').style.display = (tab === 'qr') ? 'block' : 'none';
            document.getElementById('koko-view-link').style.display = (tab === 'link') ? 'block' : 'none';
            document.getElementById('koko-view-sms').style.display = (tab === 'sms') ? 'block' : 'none';

            if (tab === 'qr' && activeKokoPaymentUrl) {
                const curQrBox = document.getElementById('koko-qr-box');
                if (curQrBox && !curQrBox.querySelector('canvas, img')) {
                    renderKokoQrCode(activeKokoPaymentUrl);
                }
            } else if (tab === 'sms') {
                const phoneInput = document.getElementById('koko-phone-input');
                if (phoneInput && !phoneInput.value && currentCustomer && currentCustomer.phone) {
                    phoneInput.value = currentCustomer.phone;
                }
                if (phoneInput) phoneInput.focus();
            }
        }

        function initiateKokoPaymentOrder() {
            activeKokoPaymentUrl = null;
            const remDue = getRemainingDue();
            const amount = remDue > 0 ? remDue : currentPayableTotal;
            const installment = (amount / 3).toFixed(2);

            const instEl = document.getElementById('koko-installment-amount');
            if (instEl) instEl.innerText = `3 x LKR ${installment}`;
            const feeNoteEl = document.getElementById('koko-fee-calc-note');
            if (feeNoteEl) {
                const feeAmt = (amount * KOKO_FEE_PCT) / 100.0;
                const netAmt = amount - feeAmt;
                const bankInfo = KOKO_LINKED_BANK ? ` &bull; Direct Deposit: <strong style="color: #15803d;"><i class="fa-solid fa-building-columns me-1"></i>${KOKO_LINKED_BANK}</strong>` : '';
                feeNoteEl.innerHTML = `Fee (${KOKO_FEE_PCT}%): <strong style="color: #dc2626;">LKR ${feeAmt.toFixed(2)}</strong> &bull; Net: <strong style="color: #0f172a;">LKR ${netAmt.toFixed(2)}</strong>${bankInfo}`;
            }

            const phoneInput = document.getElementById('koko-phone-input');
            let custPhone = '';
            if (currentCustomer && currentCustomer.phone) {
                custPhone = currentCustomer.phone;
                if (phoneInput && !phoneInput.value) phoneInput.value = custPhone;
            }

            // Set UI to loading state
            const qrBox = document.getElementById('koko-qr-box');
            if (qrBox) qrBox.innerHTML = '<div style="color: #64748b; font-size: 0.85rem; padding: 40px 0;"><i class="fa-solid fa-spinner fa-spin me-1"></i> Generating Dynamic Koko QR...</div>';
            const linkInput = document.getElementById('koko-link-input');
            if (linkInput) linkInput.value = 'Generating...';
            const statusInd = document.getElementById('koko-status-indicator');
            if (statusInd) {
                statusInd.style.background = '#eab308';
                statusInd.style.boxShadow = '0 0 8px #eab308';
            }
            const statusLbl = document.getElementById('koko-status-label');
            if (statusLbl) {
                statusLbl.innerText = 'Awaiting Payment...';
                statusLbl.style.color = '#0f172a';
            }
            const orderRefLbl = document.getElementById('koko-order-ref-lbl');
            if (orderRefLbl) orderRefLbl.innerText = 'Initiating order...';

            if (activeKokoPollTimer) {
                clearInterval(activeKokoPollTimer);
                activeKokoPollTimer = null;
            }

            const orderPayload = {
                action: 'create_order',
                amount: amount,
                invoice_no: 'INV-' + (activeSaleId || Date.now()),
                channel: currentKokoChannel,
                customer_phone: custPhone,
                customer_name: currentCustomer ? currentCustomer.name : 'Walk-in Customer',
                sale_id: activeSaleId
            };

            console.log("[KOKO] Initiating payment order request...", orderPayload);

            fetch('koko_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderPayload)
            })
            .then(res => res.json())
            .then(res => {
                console.log("[KOKO] Order creation response received:", res);
                if (res.success) {
                    activeKokoOrderId = res.koko_order_id;
                    activeKokoStatus = 'pending';
                    activeKokoPaymentUrl = res.payment_url || null;
                    
                    console.log("[KOKO] Order Initiated Details:", {
                        order_id: res.koko_order_id,
                        payment_url: res.payment_url,
                        checkout_source: res.checkout_source || 'unknown',
                        direct_url: res.direct_checkout_url || null,
                        http_code: res.http_code || 200,
                        has_qr_svg: !!res.qr_svg
                    });

                    renderKokoQrCode(activeKokoPaymentUrl, res.qr_svg);

                    if (res.gateway_warning && !res.gateway_warning.includes('merchantPluginDetail')) {
                        const feeNoteEl = document.getElementById('koko-fee-calc-note');
                        if (feeNoteEl) {
                            feeNoteEl.innerHTML += `<div style="color: #dc2626; font-size: 0.72rem; margin-top: 4px; background: #fee2e2; padding: 4px 8px; border-radius: 6px;"><i class="fa-solid fa-triangle-exclamation me-1"></i> ${escapeHtml(res.gateway_warning)}</div>`;
                        }
                    }

                    const curLinkInput = document.getElementById('koko-link-input');
                    if (curLinkInput) curLinkInput.value = res.payment_url || '';
                    const curLinkOpen = document.getElementById('koko-link-open');
                    if (curLinkOpen) curLinkOpen.href = res.payment_url || '#';
                    const curRefLbl = document.getElementById('koko-order-ref-lbl');
                    if (curRefLbl) curRefLbl.innerText = `Order: ${res.koko_order_id}`;
                    
                    const payRef = document.getElementById('pay-ref-input');
                    if (payRef) payRef.value = res.koko_order_id;

                    // Poll every 2 seconds for real-time payment updates
                    activeKokoPollTimer = setInterval(() => {
                        pollKokoStatus(activeKokoOrderId);
                    }, 2000);
                } else {
                    console.error("[KOKO] Gateway rejected order creation:", res.message, res);
                    const curQrBox = document.getElementById('koko-qr-box');
                    if (curQrBox) {
                        curQrBox.innerHTML = `<div style="color: #dc2626; font-size: 0.85rem; padding: 20px;"><i class="fa-solid fa-circle-exclamation me-1"></i> ${escapeHtml(res.message || 'Error initiating KOKO')}</div>`;
                    }
                }
            })
            .catch(err => {
                console.error("[KOKO] Fetch Exception during order creation:", err);
                const curQrBox = document.getElementById('koko-qr-box');
                if (curQrBox) {
                    curQrBox.innerHTML = '<div style="color: #dc2626; font-size: 0.85rem; padding: 20px;"><i class="fa-solid fa-circle-exclamation me-1"></i> Connection failed: ' + escapeHtml(err.message || 'Unknown network error') + '</div>';
                }
            });
        }

        function pollKokoStatus(orderId) {
            if (!orderId || activePaymentMethod !== 'Koko') {
                if (activeKokoPollTimer) {
                    clearInterval(activeKokoPollTimer);
                    activeKokoPollTimer = null;
                }
                return;
            }

            fetch(`koko_api.php?action=check_status&order_id=${encodeURIComponent(orderId)}`)
                .then(res => res.json())
                .then(res => {
                    console.log("[KOKO] Auto-poll status response:", res);
                    if (res.success && res.status === 'paid') {
                        onKokoPaymentApproved(res);
                    }
                })
                .catch(err => console.error("[KOKO] Auto-poll error:", err));
        }

        function onKokoPaymentApproved(tx) {
            console.log("[KOKO] Payment APPROVED & Verified in real-time:", tx);
            if (activeKokoPollTimer) {
                clearInterval(activeKokoPollTimer);
                activeKokoPollTimer = null;
            }
            activeKokoStatus = 'paid';

            const ind = document.getElementById('koko-status-indicator');
            if (ind) {
                ind.style.background = '#16a34a';
                ind.style.boxShadow = '0 0 14px #16a34a';
            }
            const lbl = document.getElementById('koko-status-label');
            if (lbl) {
                lbl.innerHTML = '<span style="color: #15803d; font-weight: 900;"><i class="fa-solid fa-circle-check me-1"></i> Payment Approved! Finalizing sale...</span>';
            }
            const refLbl = document.getElementById('koko-order-ref-lbl');
            if (refLbl) {
                refLbl.innerText = `Tx: ${tx.koko_payment_id || tx.koko_order_id}`;
            }

            const payRef = document.getElementById('pay-ref-input');
            if (payRef) payRef.value = tx.koko_payment_id || tx.koko_order_id;

            const qrBox = document.getElementById('koko-qr-box');
            if (qrBox) {
                qrBox.style.borderColor = '#86efac';
                qrBox.style.background = '#f0fdf4';
            }

            // Realtime Auto-Finalization: Complete sale and print receipt automatically
            setTimeout(() => {
                if (typeof finalizeSale === 'function') {
                    finalizeSale('print');
                }
            }, 800);
        }

        function checkKokoStatusManual() {
            if (!activeKokoOrderId) {
                alert("No active KOKO order initiated.");
                return;
            }
            const lbl = document.getElementById('koko-status-label');
            if (lbl) lbl.innerText = 'Checking gateway...';

            console.log("[KOKO] Manually querying status for order:", activeKokoOrderId);

            fetch(`koko_api.php?action=check_status&order_id=${encodeURIComponent(activeKokoOrderId)}`)
                .then(res => res.json())
                .then(res => {
                    console.log("[KOKO] Manual status check response:", res);
                    if (res.success) {
                        if (res.status === 'paid') {
                            onKokoPaymentApproved(res);
                            alert("KOKO Payment has been verified as PAID!");
                        } else {
                            if (lbl) lbl.innerText = 'Awaiting Payment...';
                            alert(`Order status: ${res.status.toUpperCase()}. Awaiting customer payment on KOKO.`);
                        }
                    } else {
                        console.error("[KOKO] Manual status check failed:", res);
                        alert(res.message || "Failed to check order status.");
                    }
                })
                .catch(err => {
                    console.error("[KOKO] Manual status check exception:", err);
                    alert("Connection error: " + err.message);
                });
        }

        function verifyKokoInstant() {
            if (!activeKokoOrderId) {
                alert("No active KOKO order initiated.");
                return;
            }

            const btn = document.getElementById('btn-koko-verify-instant');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Verifying...';
            }

            console.log("[KOKO] Sending instant verification request for order:", activeKokoOrderId);

            fetch('koko_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'verify_payment',
                    order_id: activeKokoOrderId,
                    sale_id: activeSaleId
                })
            })
            .then(res => res.json())
            .then(res => {
                console.log("[KOKO] Instant verification response:", res);
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Verify & Confirm';
                }
                if (res.success) {
                    onKokoPaymentApproved(res);
                } else {
                    console.error("[KOKO] Instant verification failed:", res);
                    alert(res.message || "Verification failed.");
                }
            })
            .catch(err => {
                console.error("[KOKO] Instant verification exception:", err);
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> Verify & Confirm';
                }
                alert("Verification request error: " + err.message);
            });
        }

        function copyKokoLink() {
            const input = document.getElementById('koko-link-input');
            if (!input || !input.value) return;
            navigator.clipboard.writeText(input.value).then(() => {
                alert("KOKO Checkout Link copied to clipboard!");
            }).catch(() => {
                input.select();
                document.execCommand('copy');
                alert("KOKO Checkout Link copied!");
            });
        }

        function sendKokoSms() {
            const phoneInput = document.getElementById('koko-phone-input');
            const phone = phoneInput ? phoneInput.value.trim() : '';
            if (!phone) {
                alert("Please enter customer mobile phone number.");
                if (phoneInput) phoneInput.focus();
                return;
            }
            if (!activeKokoOrderId) {
                alert("Please wait for KOKO order to initialize.");
                return;
            }

            const btn = document.getElementById('btn-koko-send-sms');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Sending...';
            }

            fetch('koko_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'resend_sms',
                    order_id: activeKokoOrderId,
                    phone: phone
                })
            })
            .then(res => res.json())
            .then(res => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Send SMS';
                }
                const statusEl = document.getElementById('koko-sms-status');
                if (res.success) {
                    if (statusEl) {
                        statusEl.innerHTML = `<span style="color: #16a34a;"><i class="fa-solid fa-check-circle me-1"></i> ${escapeHtml(res.message)}</span>`;
                    }
                    alert(res.message);
                } else {
                    if (statusEl) {
                        statusEl.innerHTML = `<span style="color: ${res.no_gateway ? '#0369a1' : '#dc2626'};"><i class="fa-solid fa-circle-info me-1"></i> ${escapeHtml(res.message || 'SMS gateway dispatch unconfirmed')}</span>`;
                    }
                    if (res.no_gateway) {
                        if (confirm(res.message + "\n\nWould you like to open WhatsApp to send the link now?")) {
                            if (res.whatsapp_url) {
                                window.open(res.whatsapp_url, '_blank');
                            }
                        }
                    } else {
                        alert(res.message || "Failed to send SMS.");
                    }
                }
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Send SMS';
                }
                alert("SMS dispatch failed: " + err.message);
            });
        }

        function openKokoWhatsApp(e) {
            e.preventDefault();
            const phoneInput = document.getElementById('koko-phone-input');
            const phone = phoneInput ? phoneInput.value.trim() : '';
            if (!phone) {
                alert("Please enter customer mobile number first.");
                if (phoneInput) phoneInput.focus();
                return;
            }
            if (!activeKokoPaymentUrl && !activeKokoOrderId) {
                alert("Please wait for KOKO order to initialize.");
                return;
            }
            const cleanDigits = phone.replace(/[^0-9]/g, '');
            let waPhone = cleanDigits;
            if (cleanDigits.startsWith('0') && cleanDigits.length === 10) {
                waPhone = '94' + cleanDigits.substring(1);
            }
            const link = activeKokoPaymentUrl || (window.location.origin + '/POS/koko_checkout.php?order_id=' + encodeURIComponent(activeKokoOrderId));
            const msg = `Complete your KOKO BNPL payment for CurtissPOS order: ${link}`;
            window.open(`https://wa.me/${waPhone}?text=${encodeURIComponent(msg)}`, '_blank');
        }

        function openKokoDeviceSms(e) {
            e.preventDefault();
            const phoneInput = document.getElementById('koko-phone-input');
            const phone = phoneInput ? phoneInput.value.trim() : '';
            if (!phone) {
                alert("Please enter customer mobile number first.");
                if (phoneInput) phoneInput.focus();
                return;
            }
            if (!activeKokoPaymentUrl && !activeKokoOrderId) {
                alert("Please wait for KOKO order to initialize.");
                return;
            }
            const cleanDigits = phone.replace(/[^0-9]/g, '');
            const localPhone = cleanDigits.startsWith('94') && cleanDigits.length === 11 ? '0' + cleanDigits.substring(2) : cleanDigits;
            const link = activeKokoPaymentUrl || (window.location.origin + '/POS/koko_checkout.php?order_id=' + encodeURIComponent(activeKokoOrderId));
            const msg = `Complete your KOKO BNPL payment for CurtissPOS order: ${link}`;
            window.location.href = `sms:${localPhone}?body=${encodeURIComponent(msg)}`;
        }


        let isCardTabMultiMode = false;
        let nextCardTabMultiIdx = 1;

        function resetCardTabMode() {
            isCardTabMultiMode = false;
            nextCardTabMultiIdx = 1;
            const singleView = document.getElementById('card-single-machine-view');
            const multiView = document.getElementById('card-multi-machines-view');
            const toggleBtnText = document.getElementById('btn-toggle-multi-card-tab-lbl');
            const headerLabel = document.getElementById('card-mode-header-label');
            const badgeRate = document.getElementById('badge-card-fee-rate');
            const container = document.getElementById('card-tab-multi-rows-container');

            if (container) container.innerHTML = '';
            if (singleView) singleView.style.display = 'block';
            if (multiView) multiView.style.display = 'none';
            if (toggleBtnText) toggleBtnText.innerText = 'Split Across Multiple Machines';
            if (headerLabel) headerLabel.innerText = 'Select Card Payment Terminal / Machine';
            if (badgeRate) badgeRate.style.display = 'inline-block';
        }

        let isPopulatingCardMachines = false;

        function loadCardMachines() {
            if (activeCardMachines.length > 0) {
                populateCardMachineDropdown(activeCardMachines);
                return;
            }

            fetch('pos_api.php?action=get_card_machines')
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        activeCardMachines = res.data;
                        populateCardMachineDropdown(activeCardMachines);
                    }
                })
                .catch(err => console.error("Error fetching card machines:", err));
        }

        function populateCardMachineDropdown(machines) {
            if (isPopulatingCardMachines) return;
            isPopulatingCardMachines = true;
            try {
                const selectElem = document.getElementById('pay-card-machine-select');

                let html = '<option value="">-- Choose Active Card Terminal --</option>';
                machines.forEach(m => {
                    const feeRate = parseFloat(m.fee_percentage || 0).toFixed(2);
                    html += `<option value="${m.id}" data-fee="${m.fee_percentage}" data-fixed="${m.fixed_fee}" data-bank="${escapeHtml(m.bank_name || m.bank_provider || '')}" data-tid="${escapeHtml(m.terminal_id)}">
                        ${escapeHtml(m.name)} (${escapeHtml(m.terminal_id)}) - ${escapeHtml(m.bank_name || m.bank_provider)} [Fee: ${feeRate}%]
                    </option>`;
                });

                if (selectElem) {
                    selectElem.innerHTML = html;
                    if (machines.length > 0 && !selectElem.value) {
                        selectElem.value = machines[0].id;
                    }
                    onCardMachineSelected();
                }

                // Populate all split card row dropdowns without triggering recursive loadCardMachines
                document.querySelectorAll('.split-card-row-select').forEach(sel => {
                    const curVal = sel.value;
                    sel.innerHTML = html;
                    if (curVal && machines.some(m => String(m.id) === String(curVal))) {
                        sel.value = curVal;
                    } else if (machines.length > 0 && !sel.value) {
                        sel.value = machines[0].id;
                    }
                    const idx = sel.getAttribute('data-idx') || 1;
                    updateSplitCardRowFeeLabels(idx);
                });

                // Populate any card tab multi row dropdowns
                document.querySelectorAll('.card-multi-select').forEach((sel, selIdx) => {
                    const curVal = sel.value;
                    sel.innerHTML = html;
                    if (curVal && machines.some(m => String(m.id) === String(curVal))) {
                        sel.value = curVal;
                    } else if (machines.length > 0 && !sel.value) {
                        sel.value = machines[selIdx < machines.length ? selIdx : 0].id;
                    }
                });
                if (isCardTabMultiMode) {
                    onCardTabMultiRowChanged();
                }
            } finally {
                isPopulatingCardMachines = false;
            }
        }

        function onCardMachineSelected() {
            const selectElem = document.getElementById('pay-card-machine-select');
            const badgeRate = document.getElementById('badge-card-fee-rate');
            const grossEl = document.getElementById('card-breakdown-gross');
            const rateEl = document.getElementById('card-breakdown-rate');
            const feeEl = document.getElementById('card-breakdown-fee');
            const netEl = document.getElementById('card-breakdown-net');
            const bankEl = document.getElementById('lbl-card-machine-bank');
            const splitInput = document.getElementById('pay-split-amount-input');

            let amount = parseFloat(splitInput ? splitInput.value : 0);
            if (isNaN(amount) || amount <= 0) {
                amount = (typeof currentPayableTotal !== 'undefined') ? currentPayableTotal : 0;
            }

            if (!selectElem || !selectElem.value) {
                if (badgeRate) badgeRate.innerText = 'Rate: 0.00%';
                if (grossEl) grossEl.innerText = `LKR ${amount.toFixed(2)}`;
                if (rateEl) rateEl.innerText = '0%';
                if (feeEl) feeEl.innerText = '- LKR 0.00';
                if (netEl) netEl.innerText = `LKR ${amount.toFixed(2)}`;
                if (bankEl) bankEl.innerText = '-';
                return;
            }

            const opt = selectElem.options[selectElem.selectedIndex];
            const feeRate = parseFloat(opt ? opt.getAttribute('data-fee') : 0) || 0;
            const fixedFee = parseFloat(opt ? opt.getAttribute('data-fixed') : 0) || 0;
            const bankName = opt ? (opt.getAttribute('data-bank') || '') : '';
            const tid = opt ? (opt.getAttribute('data-tid') || '') : '';

            const pctFee = Math.round(((amount * feeRate) / 100.0) * 100) / 100;
            const totalFee = Math.round((pctFee + fixedFee) * 100) / 100;
            const netAmount = Math.max(0, Math.round((amount - totalFee) * 100) / 100);

            if (badgeRate) badgeRate.innerText = `Rate: ${feeRate.toFixed(2)}%`;
            if (grossEl) grossEl.innerText = `LKR ${amount.toFixed(2)}`;
            if (rateEl) rateEl.innerText = `${feeRate.toFixed(2)}%`;
            if (feeEl) feeEl.innerText = `- LKR ${totalFee.toFixed(2)}`;
            if (netEl) netEl.innerText = `LKR ${netAmount.toFixed(2)}`;
            if (bankEl) bankEl.innerText = bankName ? `${bankName}${tid ? ' (TID: ' + tid + ')' : ''}` : (tid ? 'TID: ' + tid : '-');
        }

        function toggleCardTabMultiMode() {
            isCardTabMultiMode = !isCardTabMultiMode;
            const singleView = document.getElementById('card-single-machine-view');
            const multiView = document.getElementById('card-multi-machines-view');
            const toggleBtnText = document.getElementById('btn-toggle-multi-card-tab-lbl');
            const headerLabel = document.getElementById('card-mode-header-label');
            const badgeRate = document.getElementById('badge-card-fee-rate');
            const container = document.getElementById('card-tab-multi-rows-container');

            if (isCardTabMultiMode) {
                if (singleView) singleView.style.display = 'none';
                if (multiView) multiView.style.display = 'block';
                if (toggleBtnText) toggleBtnText.innerText = 'Switch to Single Machine';
                if (headerLabel) headerLabel.innerText = 'Multi-Card Terminal Split Allocation';
                if (badgeRate) badgeRate.style.display = 'none';

                if (container && container.children.length === 0) {
                    initCardTabMultiRows();
                } else {
                    onCardTabMultiRowChanged();
                }
            } else {
                if (singleView) singleView.style.display = 'block';
                if (multiView) multiView.style.display = 'none';
                if (toggleBtnText) toggleBtnText.innerText = 'Split Across Multiple Machines';
                if (headerLabel) headerLabel.innerText = 'Select Card Payment Terminal / Machine';
                if (badgeRate) badgeRate.style.display = 'inline-block';
                onCardMachineSelected();
            }
        }

        function initCardTabMultiRows() {
            const container = document.getElementById('card-tab-multi-rows-container');
            if (!container) return;
            container.innerHTML = '';
            nextCardTabMultiIdx = 1;

            const splitInput = document.getElementById('pay-split-amount-input');
            const total = parseFloat(splitInput ? splitInput.value : 0) || currentPayableTotal || 0;

            // Use currently selected machine from single view if valid, else first machine
            const singleSelect = document.getElementById('pay-card-machine-select');
            const currentSingleMachineId = singleSelect ? singleSelect.value : null;
            let defaultMachineIdx = 0;
            if (currentSingleMachineId && activeCardMachines.length > 0) {
                const foundIdx = activeCardMachines.findIndex(m => String(m.id) === String(currentSingleMachineId));
                if (foundIdx >= 0) defaultMachineIdx = foundIdx;
            }

            // Start with 1 row with full amount (manual custom rows, no automatic split across devices)
            container.appendChild(createCardTabMultiRowElement(nextCardTabMultiIdx++, total, defaultMachineIdx));
            updateCardTabMultiRowHeaders();
            onCardTabMultiRowChanged();
        }

        function updateCardTabMultiRowHeaders() {
            const container = document.getElementById('card-tab-multi-rows-container');
            if (!container) return;
            const rows = container.querySelectorAll('.card-tab-multi-row');
            rows.forEach((r, i) => {
                const titleSpan = r.querySelector('.card-multi-row-title');
                if (titleSpan) {
                    titleSpan.innerHTML = `<i class="fa-solid fa-calculator me-1"></i> Card Machine ${i + 1}`;
                }
            });
        }

        function createCardTabMultiRowElement(idx, initialAmount, defaultMachineIndex = 0) {
            const div = document.createElement('div');
            div.className = 'card-tab-multi-row';
            div.setAttribute('data-card-idx', idx);
            div.style.cssText = 'background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.5rem 0.65rem; margin-bottom: 0.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04);';

            let machineOptions = '<option value="">-- Choose Card Terminal --</option>';
            if (activeCardMachines.length > 0) {
                activeCardMachines.forEach(m => {
                    const feeRate = parseFloat(m.fee_percentage || 0).toFixed(2);
                    machineOptions += `<option value="${m.id}" data-fee="${m.fee_percentage}" data-fixed="${m.fixed_fee}" data-bank="${escapeHtml(m.bank_name || m.bank_provider || '')}" data-tid="${escapeHtml(m.terminal_id)}">
                        ${escapeHtml(m.name)} (${escapeHtml(m.terminal_id)}) - ${escapeHtml(m.bank_name || m.bank_provider)} [Fee: ${feeRate}%]
                    </option>`;
                });
            }

            div.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span class="card-multi-row-title" style="font-size: 0.76rem; font-weight: 800; color: #1e40af;">
                            <i class="fa-solid fa-calculator me-1"></i> Card Machine ${idx}
                        </span>
                        <button type="button" class="btn-fill-exact" onclick="fillCardTabRowRemaining(${idx})" style="font-size: 0.68rem; padding: 2px 7px;" title="Fill remaining unallocated balance into this card">Fill Rem.</button>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span class="card-multi-row-summary" id="card-multi-summary-${idx}" style="font-size: 0.72rem; font-weight: 800; color: #64748b;">Fee: LKR 0.00</span>
                        <button type="button" onclick="removeCardTabMultiRow(${idx})" style="background: #fee2e2; border: 1px solid #fca5a5; color: #dc2626; border-radius: 4px; padding: 1px 6px; font-size: 0.72rem; font-weight: 800; cursor: pointer;" title="Remove this card machine split">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 140px 1fr; gap: 0.5rem; align-items: center; margin-bottom: 0.35rem;">
                    <div class="split-input-wrapper" style="margin: 0;">
                        <span class="currency-prefix" style="font-size: 0.8rem;">LKR</span>
                        <input type="number" class="split-amount-input card-multi-amount" data-idx="${idx}" value="${initialAmount > 0 ? initialAmount.toFixed(2) : ''}" placeholder="0.00" step="0.01" style="height: 36px; font-size: 1.15rem; font-weight: 800;" oninput="onCardTabMultiRowChanged()">
                    </div>
                    <select class="split-select-input card-multi-select" data-idx="${idx}" onchange="onCardTabMultiRowChanged()" style="width: 100%; height: 36px; font-weight: 700; font-size: 0.8rem;">
                        ${machineOptions}
                    </select>
                </div>
                <div class="card-multi-row-banner" id="card-multi-banner-${idx}" style="font-size: 0.72rem; color: #1e3a8a; font-weight: 700; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 4px 8px; border-radius: 6px; display: flex; justify-content: space-between;">
                    <span>Bank Fee (<strong id="card-multi-rate-${idx}">0%</strong>): <strong id="card-multi-fee-${idx}" style="color: #dc2626;">- LKR 0.00</strong></span>
                    <span>Net Deposit: <strong id="card-multi-net-${idx}" style="color: #16a34a;">LKR 0.00</strong></span>
                </div>
            `;

            const sel = div.querySelector('.card-multi-select');
            if (sel && activeCardMachines.length > 0) {
                const targetIdx = defaultMachineIndex < activeCardMachines.length ? defaultMachineIndex : 0;
                sel.value = activeCardMachines[targetIdx].id;
            }

            return div;
        }

        function addCardTabMultiRow() {
            const container = document.getElementById('card-tab-multi-rows-container');
            if (!container) return;

            const currentRows = container.querySelectorAll('.card-tab-multi-row');
            const maxMachines = activeCardMachines.length > 0 ? activeCardMachines.length : 1;

            // Enforce limit: cannot exceed number of registered machines
            if (currentRows.length >= maxMachines) {
                alert(`Cannot add more splits. You have ${maxMachines} card machine${maxMachines > 1 ? 's' : ''} registered.`);
                return;
            }

            let allocated = 0;
            currentRows.forEach(inpRow => {
                const inp = inpRow.querySelector('.card-multi-amount');
                allocated += parseFloat(inp ? inp.value : 0) || 0;
            });
            const total = parseFloat(document.getElementById('pay-split-amount-input')?.value) || currentPayableTotal || 0;
            const rem = Math.max(0, Math.round((total - allocated) * 100) / 100);

            // Auto-select next unused machine if available
            const usedMachineIds = Array.from(container.querySelectorAll('.card-multi-select')).map(s => String(s.value));
            const unusedIdx = activeCardMachines.findIndex(m => !usedMachineIds.includes(String(m.id)));
            const defIdx = unusedIdx >= 0 ? unusedIdx : 0;

            const idx = nextCardTabMultiIdx++;
            container.appendChild(createCardTabMultiRowElement(idx, rem, defIdx));
            updateCardTabMultiRowHeaders();
            onCardTabMultiRowChanged();
        }

        function removeCardTabMultiRow(idx) {
            const container = document.getElementById('card-tab-multi-rows-container');
            if (!container) return;
            const rows = container.querySelectorAll('.card-tab-multi-row');
            if (rows.length <= 1) {
                alert("At least one card machine entry is required. To switch back to single terminal, click 'Switch to Single Machine'.");
                return;
            }
            const row = container.querySelector(`.card-tab-multi-row[data-card-idx="${idx}"]`);
            if (row) {
                row.remove();
                updateCardTabMultiRowHeaders();
                onCardTabMultiRowChanged();
            }
        }

        function fillCardTabRowRemaining(idx) {
            const container = document.getElementById('card-tab-multi-rows-container');
            if (!container) return;
            let otherAllocated = 0;
            container.querySelectorAll('.card-tab-multi-row').forEach(r => {
                if (r.getAttribute('data-card-idx') != idx) {
                    const inp = r.querySelector('.card-multi-amount');
                    otherAllocated += parseFloat(inp?.value || 0) || 0;
                }
            });
            const total = parseFloat(document.getElementById('pay-split-amount-input')?.value) || currentPayableTotal || 0;
            const remaining = Math.max(0, Math.round((total - otherAllocated) * 100) / 100);

            const targetInp = container.querySelector(`.card-tab-multi-row[data-card-idx="${idx}"] .card-multi-amount`);
            if (targetInp) {
                targetInp.value = remaining.toFixed(2);
                onCardTabMultiRowChanged();
            }
        }

        function onCardTabMultiRowChanged() {
            const container = document.getElementById('card-tab-multi-rows-container');
            if (!container) return;

            let totalGross = 0;
            let totalFee = 0;
            let totalNet = 0;
            const rows = container.querySelectorAll('.card-tab-multi-row');
            const maxMachines = activeCardMachines.length > 0 ? activeCardMachines.length : 1;

            // Enforce Add Button state according to available machine limit
            const addBtn = document.getElementById('btn-add-card-tab-multi-row');
            if (addBtn) {
                if (rows.length >= maxMachines) {
                    addBtn.disabled = true;
                    addBtn.style.opacity = '0.5';
                    addBtn.style.cursor = 'not-allowed';
                    addBtn.title = `All ${maxMachines} card machine${maxMachines > 1 ? 's' : ''} added`;
                } else {
                    addBtn.disabled = false;
                    addBtn.style.opacity = '1';
                    addBtn.style.cursor = 'pointer';
                    addBtn.title = 'Add another card machine split';
                }
            }

            // Track duplicates
            const selectedMachineIds = [];
            let hasDuplicateMachine = false;

            rows.forEach(r => {
                const idx = r.getAttribute('data-card-idx');
                const amtInp = r.querySelector('.card-multi-amount');
                const sel = r.querySelector('.card-multi-select');
                const summaryLbl = document.getElementById(`card-multi-summary-${idx}`);
                const rateLbl = document.getElementById(`card-multi-rate-${idx}`);
                const feeLbl = document.getElementById(`card-multi-fee-${idx}`);
                const netLbl = document.getElementById(`card-multi-net-${idx}`);

                const amt = parseFloat(amtInp ? amtInp.value : 0) || 0;
                let feeRate = 0;
                let fixedFee = 0;

                if (sel && sel.value) {
                    const machineVal = String(sel.value);
                    if (selectedMachineIds.includes(machineVal)) {
                        hasDuplicateMachine = true;
                    }
                    selectedMachineIds.push(machineVal);

                    const opt = sel.options[sel.selectedIndex];
                    feeRate = parseFloat(opt ? opt.getAttribute('data-fee') : 0) || 0;
                    fixedFee = parseFloat(opt ? opt.getAttribute('data-fixed') : 0) || 0;
                }

                const pctFee = amt > 0 ? Math.round(((amt * feeRate) / 100.0) * 100) / 100 : 0;
                const rowFee = amt > 0 ? Math.round((pctFee + fixedFee) * 100) / 100 : 0;
                const rowNet = Math.max(0, Math.round((amt - rowFee) * 100) / 100);

                totalGross += amt;
                totalFee += rowFee;
                totalNet += rowNet;

                if (summaryLbl) summaryLbl.innerText = `Fee: LKR ${rowFee.toFixed(2)}`;
                if (rateLbl) rateLbl.innerText = `${feeRate.toFixed(2)}%`;
                if (feeLbl) feeLbl.innerText = `- LKR ${rowFee.toFixed(2)}`;
                if (netLbl) netLbl.innerText = `LKR ${rowNet.toFixed(2)}`;
            });

            totalGross = Math.round(totalGross * 100) / 100;
            totalFee = Math.round(totalFee * 100) / 100;
            totalNet = Math.round(totalNet * 100) / 100;

            const grossEl = document.getElementById('card-tab-multi-gross');
            const feeEl = document.getElementById('card-tab-multi-fee');
            const netEl = document.getElementById('card-tab-multi-net');
            const countEl = document.getElementById('card-tab-multi-count-lbl');
            const statusEl = document.getElementById('card-tab-multi-alloc-status');

            if (grossEl) grossEl.innerText = `LKR ${totalGross.toFixed(2)}`;
            if (feeEl) feeEl.innerText = `- LKR ${totalFee.toFixed(2)}`;
            if (netEl) netEl.innerText = `LKR ${totalNet.toFixed(2)}`;
            if (countEl) countEl.innerText = `${rows.length} of ${maxMachines} Machine${maxMachines > 1 ? 's' : ''}`;

            const expectedTotal = parseFloat(document.getElementById('pay-split-amount-input')?.value) || currentPayableTotal || 0;
            const diff = Math.round((expectedTotal - totalGross) * 100) / 100;

            if (statusEl) {
                if (hasDuplicateMachine) {
                    statusEl.innerHTML = `<span style="color: #b91c1c; background: #fee2e2; padding: 2px 10px; border-radius: 999px; border: 1px solid #fca5a5;"><i class="fa-solid fa-triangle-exclamation me-1"></i> Duplicate machine selected</span>`;
                } else if (Math.abs(diff) < 0.01) {
                    statusEl.innerHTML = `<span style="color: #15803d; background: #dcfce7; padding: 2px 10px; border-radius: 999px; border: 1px solid #86efac;"><i class="fa-solid fa-circle-check me-1"></i> Fully Allocated (LKR ${totalGross.toFixed(2)})</span>`;
                } else if (diff > 0) {
                    statusEl.innerHTML = `<span style="color: #b45309; background: #fef3c7; padding: 2px 10px; border-radius: 999px; border: 1px solid #fde68a;"><i class="fa-solid fa-circle-exclamation me-1"></i> Remaining to Allocate: LKR ${diff.toFixed(2)}</span>`;
                } else {
                    statusEl.innerHTML = `<span style="color: #b91c1c; background: #fee2e2; padding: 2px 10px; border-radius: 999px; border: 1px solid #fca5a5;"><i class="fa-solid fa-circle-exclamation me-1"></i> Overallocated by: LKR ${Math.abs(diff).toFixed(2)}</span>`;
                }
            }
        }

        let nextSplitCardIdx = 2;

        function addSplitCardMachineRow() {
            const container = document.getElementById('split-cards-container');
            if (!container) return;

            const currentEntries = container.querySelectorAll('.split-card-entry');
            const maxMachines = activeCardMachines.length > 0 ? activeCardMachines.length : 1;
            if (currentEntries.length >= maxMachines) {
                alert(`Cannot add more card splits. You have ${maxMachines} card machine${maxMachines > 1 ? 's' : ''} registered.`);
                return;
            }

            const idx = nextSplitCardIdx++;
            let machineOptions = '<option value="">-- Choose Card Terminal --</option>';
            if (activeCardMachines.length > 0) {
                activeCardMachines.forEach(m => {
                    const feeRate = parseFloat(m.fee_percentage || 0).toFixed(2);
                    machineOptions += `<option value="${m.id}" data-fee="${m.fee_percentage}" data-fixed="${m.fixed_fee}" data-bank="${escapeHtml(m.bank_name || m.bank_provider || '')}" data-tid="${escapeHtml(m.terminal_id)}">
                        ${escapeHtml(m.name)} (${escapeHtml(m.terminal_id)}) - ${escapeHtml(m.bank_name || m.bank_provider)} [Fee: ${feeRate}%]
                    </option>`;
                });
            }

            const rowDiv = document.createElement('div');
            rowDiv.className = 'split-card-entry';
            rowDiv.setAttribute('data-card-idx', idx);
            rowDiv.style.cssText = 'background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.45rem 0.55rem; margin-bottom: 0.45rem;';
            rowDiv.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span style="font-size: 0.72rem; font-weight: 800; color: #1e40af;"><i class="fa-solid fa-calculator me-1"></i> Card ${idx}</span>
                        <button type="button" class="btn-fill-exact" onclick="fillSplitField('split-card-amount-${idx}')" style="font-size: 0.65rem; padding: 1px 5px;" title="Fill remaining">Fill</button>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span class="split-card-row-summary" id="split-card-row-summary-${idx}" style="font-size: 0.68rem; font-weight: 700; color: #64748b;">Fee: LKR 0.00</span>
                        <button type="button" onclick="removeSplitCardRow(${idx})" style="background: #fee2e2; border: 1px solid #fca5a5; color: #dc2626; border-radius: 4px; padding: 1px 6px; font-size: 0.7rem; font-weight: 800; cursor: pointer;" title="Remove this card machine split">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
                <div class="split-input-wrapper" style="margin-bottom: 0.3rem;">
                    <span class="currency-prefix">LKR</span>
                    <input type="number" id="split-card-amount-${idx}" class="split-amount-input split-card-row-amount" data-idx="${idx}" placeholder="0.00" step="0.01" style="height: 34px; font-size: 1.15rem;" oninput="onSplitCardRowChanged(${idx})">
                </div>
                <div class="split-card-row-details" id="split-card-details-${idx}" style="display: none;">
                    <select id="split-card-machine-select-${idx}" class="split-select-input split-card-row-select" data-idx="${idx}" onchange="onSplitCardRowChanged(${idx})" style="width: 100%; height: 30px; margin-bottom: 0.25rem; font-weight: 700; font-size: 0.76rem;">
                        ${machineOptions}
                    </select>
                    <div class="split-card-row-banner" id="split-card-fee-banner-${idx}" style="font-size: 0.7rem; color: #1e3a8a; font-weight: 700; background: #dbeafe; padding: 3px 6px; border-radius: 5px; display: flex; justify-content: space-between;">
                        <span>Fee (<span id="split-card-rate-lbl-${idx}">0%</span>): <strong id="split-card-fee-lbl-${idx}" style="color: #dc2626;">LKR 0.00</strong></span>
                        <span>Net: <strong id="split-card-net-lbl-${idx}" style="color: #16a34a;">LKR 0.00</strong></span>
                    </div>
                </div>
            `;
            container.appendChild(rowDiv);

            // Auto-select next available card machine if multiple available
            const newSelect = rowDiv.querySelector('.split-card-row-select');
            if (newSelect && activeCardMachines.length > 0) {
                // If there's an unused machine, pick it
                const usedMachineIds = Array.from(document.querySelectorAll('.split-card-row-select'))
                    .filter(s => s !== newSelect)
                    .map(s => s.value);
                const unused = activeCardMachines.find(m => !usedMachineIds.includes(String(m.id)));
                if (unused) {
                    newSelect.value = unused.id;
                } else {
                    newSelect.value = activeCardMachines[0].id;
                }
            }

            // Fill remaining into this new card row
            fillSplitField(`split-card-amount-${idx}`);
            if (!activeCardMachines || activeCardMachines.length === 0) {
                loadCardMachines();
            }
        }

        function removeSplitCardRow(idx) {
            const row = document.querySelector(`.split-card-entry[data-card-idx="${idx}"]`);
            if (row) {
                row.remove();
                recalculateSplitSummary();
            }
        }

        function updateSplitCardRowFeeLabels(idx) {
            const cardAmtInput = document.querySelector(`.split-card-row-amount[data-idx="${idx}"]`) || document.getElementById(`split-card-amount-${idx}`) || document.getElementById('split-card-amount');
            const detailsBox = document.getElementById(`split-card-details-${idx}`) || document.getElementById('split-card-details-1');
            const select = document.querySelector(`.split-card-row-select[data-idx="${idx}"]`) || document.getElementById(`split-card-machine-select-${idx}`) || document.getElementById('split-card-machine-select');
            const rateLbl = document.getElementById(`split-card-rate-lbl-${idx}`) || document.getElementById('split-card-rate-lbl-1');
            const feeLbl = document.getElementById(`split-card-fee-lbl-${idx}`) || document.getElementById('split-card-fee-lbl-1');
            const netLbl = document.getElementById(`split-card-net-lbl-${idx}`) || document.getElementById('split-card-net-lbl-1');
            const summaryLbl = document.getElementById(`split-card-row-summary-${idx}`) || document.getElementById('split-card-row-summary-1');

            const amt = parseFloat(cardAmtInput ? cardAmtInput.value : 0) || 0;

            if (amt > 0) {
                if (detailsBox) detailsBox.style.display = 'block';
            } else {
                if (detailsBox) detailsBox.style.display = 'none';
            }

            if (!select || !select.value) {
                if (rateLbl) rateLbl.innerText = '0%';
                if (feeLbl) feeLbl.innerText = 'LKR 0.00';
                if (netLbl) netLbl.innerText = `LKR ${amt.toFixed(2)}`;
                if (summaryLbl) summaryLbl.innerText = 'Fee: LKR 0.00';
            } else {
                const opt = select.options[select.selectedIndex];
                const feeRate = parseFloat(opt?.dataset.fee || 0);
                const fixedFee = parseFloat(opt?.dataset.fixed || 0);

                const pctFeeAmount = Math.round(((amt * feeRate) / 100.0) * 100) / 100;
                const totalFee = Math.round((pctFeeAmount + fixedFee) * 100) / 100;
                const netAmount = Math.max(0, Math.round((amt - totalFee) * 100) / 100);

                if (rateLbl) rateLbl.innerText = `${feeRate.toFixed(2)}%`;
                if (feeLbl) feeLbl.innerText = `LKR ${totalFee.toFixed(2)}`;
                if (netLbl) netLbl.innerText = `LKR ${netAmount.toFixed(2)}`;
                if (summaryLbl) summaryLbl.innerText = `Fee: LKR ${totalFee.toFixed(2)}`;
            }
        }

        function onSplitCardRowChanged(idx) {
            const cardAmtInput = document.querySelector(`.split-card-row-amount[data-idx="${idx}"]`) || document.getElementById(`split-card-amount-${idx}`) || document.getElementById('split-card-amount');
            const amt = parseFloat(cardAmtInput ? cardAmtInput.value : 0) || 0;

            if (amt > 0 && (!activeCardMachines || activeCardMachines.length === 0)) {
                loadCardMachines();
            }

            updateSplitCardRowFeeLabels(idx);
            recalculateSplitSummary();
        }

        // Backward compatibility wrappers
        function onSplitCardAmountChanged() {
            onSplitCardRowChanged(1);
        }

        function onSplitCardMachineChanged() {
            onSplitCardRowChanged(1);
        }

        function loadBankAccounts() {
            if (activeBankAccounts.length > 0) {
                populateBankDropdown(activeBankAccounts);
                return;
            }

            fetch('pos_api.php?action=get_bank_accounts')
                    .then(res => res.json())
                    .then(res => {
                        if (res.success && res.data) {
                            activeBankAccounts = res.data;
                            populateBankDropdown(activeBankAccounts);
                        }
                    })
                    .catch(err => console.error("Error fetching bank accounts:", err));
        }

        function populateBankDropdown(accounts) {
            const selectElem = document.getElementById('pay-bank-account-select');
            const splitSelect = document.getElementById('split-bank-account-select');

            let html = '';
            if (!accounts || accounts.length === 0) {
                html = '<option value="">-- No POS Bank Accounts Configured --</option>';
            } else {
                html = '<option value="">-- Choose Active Bank Account --</option>';
                accounts.forEach(acc => {
                    html += `<option value="${acc.id}">${escapeHtml(acc.bank_name)} - ${escapeHtml(acc.account_name)} (${escapeHtml(acc.account_number)})</option>`;
                });
            }

            if (selectElem) {
                selectElem.innerHTML = html;
                if (accounts && accounts.length > 0 && !selectElem.value) {
                    selectElem.value = accounts[0].id;
                }
                if (activePaymentMethod === 'Bank') {
                    selectElem.focus();
                }
            }
            if (splitSelect) {
                splitSelect.innerHTML = html;
                if (accounts && accounts.length > 0 && !splitSelect.value) {
                    splitSelect.value = accounts[0].id;
                }
            }
        }

        // Attach Split card input listeners for real-time recalculation
        ['split-cash-amount', 'split-card-amount', 'split-bank-amount', 'split-credit-amount', 'split-voucher-amount', 'split-koko-amount'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', recalculateSplitSummary);
            }
        });
        const splitCashTend = document.getElementById('split-cash-tendered');
        if (splitCashTend) {
            splitCashTend.addEventListener('input', recalculateSplitSummary);
        }

        const paySplitInput = document.getElementById('pay-split-amount-input');
        if (paySplitInput) {
            paySplitInput.addEventListener('input', () => {
                updateSplitButtonLabel();
                if (activePaymentMethod === 'Cash') {
                    const cashGiven = document.getElementById('pay-cash-given-input');
                    if (cashGiven) {
                        cashGiven.value = paySplitInput.value;
                    }
                    calculateCashBalance();
                } else if (activePaymentMethod === 'Card') {
                    if (isCardTabMultiMode) {
                        const rows = document.querySelectorAll('.card-tab-multi-row');
                        if (rows.length === 1) {
                            const firstAmtInp = rows[0].querySelector('.card-multi-amount');
                            const total = parseFloat(paySplitInput.value) || 0;
                            if (firstAmtInp) firstAmtInp.value = total > 0 ? total.toFixed(2) : '';
                        }
                        onCardTabMultiRowChanged();
                    } else {
                        onCardMachineSelected();
                    }
                }
            });
        }

        const payCashGivenInput = document.getElementById('pay-cash-given-input');
        if (payCashGivenInput) {
            payCashGivenInput.addEventListener('input', calculateCashBalance);
        }

        const btnAddSplit = document.getElementById('btn-add-split-line');
        if (btnAddSplit) {
            btnAddSplit.addEventListener('click', (e) => {
                e.preventDefault();
                addSplitPaymentLine();
            });
        }

        function setQuickCash(val) {
            setCashTendered(val);
        }

        function calculateCashBalance() {
            const cashGivenInput = document.getElementById('pay-cash-given-input');
            const splitInput = document.getElementById('pay-split-amount-input');
            const changeDisplay = document.getElementById('pay-change-amount');
            if (!cashGivenInput || !changeDisplay) return;

            const given = parseFloat(cashGivenInput.value) || 0;
            const cashPayable = parseFloat(splitInput ? splitInput.value : 0) || getRemainingDue();
            const change = Math.max(0, given - cashPayable);

            changeDisplay.innerText = `LKR ${change.toFixed(2)}`;

            if (given < cashPayable && cashPayable > 0) {
                changeDisplay.style.color = '#dc2626';
            } else {
                changeDisplay.style.color = '#15803d';
            }
        }

        function getTotalAllocated() {
            let sum = 0;
            paymentAllocations.forEach(p => sum += (parseFloat(p.amount) || 0));
            return Math.round(sum * 100) / 100;
        }

        function getRemainingDue() {
            const allocated = getTotalAllocated();
            return Math.max(0, Math.round((currentPayableTotal - allocated) * 100) / 100);
        }

        function addSplitPaymentLine() {
            const method = activePaymentMethod;
            const splitInput = document.getElementById('pay-split-amount-input');
            const cashGivenInput = document.getElementById('pay-cash-given-input');
            let amount = parseFloat(splitInput ? splitInput.value : 0) || 0;
            const remDue = getRemainingDue();

            if (remDue <= 0) {
                alert("The invoice amount is already fully allocated (Remaining: LKR 0.00). Click 'CONFIRM PAYMENT' or 'FINALIZE SALE' to complete the transaction.");
                return;
            }

            if (isNaN(amount) || amount <= 0) {
                alert("Please enter a valid payment amount greater than zero.");
                if (splitInput) splitInput.focus();
                return;
            }

            amount = Math.round(amount * 100) / 100;

            // Non-cash overpayment rule: cannot exceed remaining due
            if (method !== 'Cash' && amount > remDue) {
                alert(`Cannot allocate LKR ${amount.toFixed(2)} with ${method}. Remaining due is only LKR ${remDue.toFixed(2)}. Overpayment is only permitted for Cash.`);
                if (splitInput) {
                    splitInput.value = remDue.toFixed(2);
                    updateSplitButtonLabel();
                    splitInput.focus();
                }
                return;
            }

            // Cash method: handle tender and overpayment cleanly
            let cashTenderedVal = 0;
            if (method === 'Cash') {
                const enteredCash = parseFloat(cashGivenInput ? cashGivenInput.value : 0) || 0;
                cashTenderedVal = enteredCash > 0 ? enteredCash : amount;
                if (cashTenderedVal < amount) {
                    cashTenderedVal = amount;
                    if (cashGivenInput) cashGivenInput.value = amount.toFixed(2);
                }
                if (amount > remDue) {
                    amount = remDue;
                }
            }

            let refNo = '';
            let bankAccountId = null;
            let voucherId = null;
            let cardMachineId = null;

            if (method === 'Card') {
                refNo = 'Card Payment';
                const cardMachineSelect = document.getElementById('pay-card-machine-select');
                cardMachineId = cardMachineSelect && cardMachineSelect.value ? parseInt(cardMachineSelect.value) : null;
            } else if (method === 'Bank') {
                const bankSelect = document.getElementById('pay-bank-account-select');
                bankAccountId = bankSelect ? (bankSelect.value || null) : null;
                if (!bankAccountId) {
                    alert("Please select an active destination bank account for Bank Transfer.");
                    if (bankSelect) bankSelect.focus();
                    return;
                }
                const bankRef = document.getElementById('pay-bank-ref-input');
                refNo = bankRef ? bankRef.value.trim() : '';
            } else if (method === 'Credit') {
                if (!currentCustomer || currentCustomer.is_walkin == 1 || currentCustomer.id == 1) {
                    alert("Credit payment requires a registered customer. Walk-in Customer cannot receive credit.");
                    return;
                }
                const hasLimit = currentCustomer.credit_limit !== null && currentCustomer.credit_limit !== undefined && currentCustomer.credit_limit !== '';
                if (hasLimit) {
                    const limit = parseFloat(currentCustomer.credit_limit) || 0;
                    const bal = parseFloat(currentCustomer.credit_balance) || 0;
                    const avail = Math.max(0, limit - bal);

                    if (limit <= 0) {
                        alert(`Customer "${currentCustomer.name}" has no credit facility (Credit Limit: LKR 0.00). Credit sales are not permitted.`);
                        return;
                    }

                    const existingCreditAlloc = paymentAllocations
                        .filter(p => p.payment_method === 'Credit')
                        .reduce((sum, p) => sum + p.amount, 0);

                    const remainingAvail = Math.max(0, avail - existingCreditAlloc);

                    if (remainingAvail <= 0) {
                        alert(`Credit limit reached! Customer "${currentCustomer.name}" has no available credit remaining (Limit: LKR ${limit.toFixed(2)}, Outstanding: LKR ${bal.toFixed(2)}).`);
                        return;
                    }

                    if (amount > remainingAvail) {
                        alert(`Credit limit exceeded! Customer "${currentCustomer.name}" has only LKR ${remainingAvail.toFixed(2)} available credit remaining (Limit: LKR ${limit.toFixed(2)}, Outstanding: LKR ${bal.toFixed(2)}). Cannot allocate LKR ${amount.toFixed(2)}.`);
                        const splitInput = document.getElementById('pay-split-amount-input');
                        if (splitInput) splitInput.value = remainingAvail.toFixed(2);
                        return;
                    }
                }

                refNo = 'Credit Account';
            } else if (method === 'Voucher') {
                const vInput = document.getElementById('pay-voucher-code-input');
                const vCode = vInput ? vInput.value.trim() : '';
                if (!vCode) {
                    alert("Please enter or scan gift voucher barcode.");
                    if (vInput) vInput.focus();
                    return;
                }
                if (currentVerifiedVoucher && currentVerifiedVoucher.voucher_code.toLowerCase() === vCode.toLowerCase()) {
                    refNo = currentVerifiedVoucher.voucher_code;
                    voucherId = currentVerifiedVoucher.id;
                    amount = parseFloat(currentVerifiedVoucher.amount);
                } else {
                    refNo = vCode;
                }
            } else if (method === 'Koko') {
                refNo = activeKokoOrderId || '';
            }

            // Check duplicate voucher allocation
            if (method === 'Voucher') {
                const isDup = paymentAllocations.some(p => p.payment_method === 'Voucher' && p.reference_no.toLowerCase() === refNo.toLowerCase());
                if (isDup) {
                    alert(`Gift voucher ${refNo} has already been added.`);
                    return;
                }
            }

            paymentAllocations.push({
                payment_method: method,
                amount: amount,
                card_machine_id: cardMachineId,
                reference_no: refNo,
                bank_account_id: bankAccountId ? parseInt(bankAccountId) : null,
                voucher_id: voucherId,
                tendered: method === 'Cash' ? cashTenderedVal : amount
            });

            // Reset field states for next allocation
            if (method === 'Bank') {
                const bankRef = document.getElementById('pay-bank-ref-input');
                if (bankRef) bankRef.value = '';
            } else if (method === 'Voucher') {
                const vInput = document.getElementById('pay-voucher-code-input');
                if (vInput) vInput.value = '';
                const vRes = document.getElementById('voucher-verification-result');
                if (vRes) vRes.style.display = 'none';
                currentVerifiedVoucher = null;
            }

            updatePaymentSummary();

            const newRem = getRemainingDue();
            if (newRem > 0) {
                if (splitInput) splitInput.value = newRem.toFixed(2);
                updateSplitButtonLabel();
                if (activePaymentMethod === 'Cash') {
                    const cashGiven = document.getElementById('pay-cash-given-input');
                    if (cashGiven) cashGiven.value = newRem.toFixed(2);
                    calculateCashBalance();
                }
            } else {
                if (splitInput) splitInput.value = '0.00';
                updateSplitButtonLabel();
                const confirmBtn = document.getElementById('btn-finalize-sale');
                if (confirmBtn) confirmBtn.focus();
            }

            // Bring the added split allocations container into view
            const allocContainer = document.getElementById('allocated-payments-container');
            if (allocContainer) {
                allocContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function updatePaymentSummary() {
            const allocated = getTotalAllocated();
            const remaining = getRemainingDue();
            const count = paymentAllocations.length;

            const container = document.getElementById('allocated-payments-container');
            const tbody = document.getElementById('payment-allocations-body');
            const countEl = document.getElementById('allocated-count');
            const statusBadge = document.getElementById('allocated-status-badge');
            const totalAllocEl = document.getElementById('lbl-total-allocated');
            const remainingEl = document.getElementById('pay-modal-remaining');
            const exactDueBtnLbl = document.getElementById('lbl-btn-exact-due');
            const finalizeBtn = document.getElementById('btn-finalize-sale');

            if (totalAllocEl) totalAllocEl.innerText = `LKR ${allocated.toFixed(2)}`;
            if (remainingEl) {
                remainingEl.innerText = `LKR ${remaining.toFixed(2)}`;
                if (remaining <= 0 && allocated >= currentPayableTotal) {
                    remainingEl.style.color = '#15803d';
                } else {
                    remainingEl.style.color = '#dc2626';
                }
            }
            if (exactDueBtnLbl) exactDueBtnLbl.innerText = `LKR ${remaining.toFixed(2)}`;

            if (count > 0) {
                if (container) container.style.display = 'block';
                if (countEl) countEl.innerText = count;

                if (statusBadge) {
                    if (remaining <= 0) {
                        statusBadge.style.background = '#dcfce7';
                        statusBadge.style.color = '#15803d';
                        statusBadge.innerText = '✓ Fully Allocated';
                    } else {
                        statusBadge.style.background = '#fef3c7';
                        statusBadge.style.color = '#b45309';
                        statusBadge.innerText = `Partial (LKR ${remaining.toFixed(2)} due)`;
                    }
                }

                let html = '';
                paymentAllocations.forEach((p, idx) => {
                    let infoText = escapeHtml(p.reference_no || '');
                    if (p.bank_account_id && activeBankAccounts.length > 0) {
                        const bAcc = activeBankAccounts.find(b => b.id == p.bank_account_id);
                        if (bAcc) {
                            infoText = escapeHtml(`Bank: ${bAcc.bank_name}` + (p.reference_no ? ' (' + p.reference_no + ')' : ''));
                        }
                    }

                    let iconClass = 'fa-money-bill-wave';
                    if (p.payment_method === 'Card') iconClass = 'fa-credit-card';
                    else if (p.payment_method === 'Bank') iconClass = 'fa-building-columns';
                    else if (p.payment_method === 'Credit') iconClass = 'fa-handshake-angle';
                    else if (p.payment_method === 'Voucher') iconClass = 'fa-ticket';
                    else if (p.payment_method === 'Koko') iconClass = 'fa-qrcode';

                    html += `
                        <tr style="height: 38px; border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 6px 12px; font-weight: 800; font-size: 12px; color: #0f172a;">
                                <i class="fa-solid ${iconClass} me-1" style="color: var(--pos-primary);"></i>
                                ${escapeHtml(p.payment_method)}
                            </td>
                            <td style="padding: 6px 12px; font-size: 11.5px; color: #64748b;">${infoText || '-'}</td>
                            <td style="padding: 6px 12px; text-align: right; font-weight: 800; font-size: 12px; font-family: 'Outfit', sans-serif; color: #0f172a;">
                                LKR ${parseFloat(p.amount).toFixed(2)}
                            </td>
                            <td style="padding: 6px 12px; text-align: center;">
                                <button type="button" onclick="removePaymentLine(${idx})" style="background: #fee2e2; border: 1px solid #fca5a5; color: #dc2626; border-radius: 6px; width: 22px; height: 22px; font-size: 12px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;" title="Remove this allocation">&times;</button>
                            </td>
                        </tr>
                    `;
                });
                if (tbody) tbody.innerHTML = html;
            } else {
                if (container) container.style.display = 'none';
                if (tbody) tbody.innerHTML = '';
            }

            if (finalizeBtn) {
                if (count === 0) {
                    finalizeBtn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> CONFIRM PAYMENT (Enter)';
                    finalizeBtn.style.background = '';
                } else if (remaining <= 0) {
                    finalizeBtn.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i> FINALIZE SALE (Enter)';
                    finalizeBtn.style.background = '#15803d';
                } else {
                    finalizeBtn.innerHTML = `<i class="fa-solid fa-triangle-exclamation me-1"></i> DUE: LKR ${remaining.toFixed(2)}`;
                    finalizeBtn.style.background = '#e11d48';
                }
            }
        }

        function removePaymentLine(idx) {
            paymentAllocations.splice(idx, 1);
            updatePaymentSummary();
            const splitInput = document.getElementById('pay-split-amount-input');
            const rem = getRemainingDue();
            if (splitInput) {
                splitInput.value = rem.toFixed(2);
                updateSplitButtonLabel();
            }
            if (activePaymentMethod === 'Cash') {
                const cashGiven = document.getElementById('pay-cash-given-input');
                if (cashGiven) cashGiven.value = rem.toFixed(2);
                calculateCashBalance();
            }
        }

        // Finalize Sale Transaction
        let isFinalizingSale = false;
        function finalizeSale(postAction = 'print') {
            if (isFinalizingSale) return;
            if (!activeSaleId) {
                alert("No active sale draft.");
                return;
            }

            // Gather allocations based on active method
            if (activePaymentMethod === 'Split') {
                paymentAllocations = [];
                const cashAmt = parseFloat(document.getElementById('split-cash-amount')?.value) || 0;
                const cashTendered = parseFloat(document.getElementById('split-cash-tendered')?.value) || cashAmt;
                const cardAmt = parseFloat(document.getElementById('split-card-amount')?.value) || 0;
                const bankAmt = parseFloat(document.getElementById('split-bank-amount')?.value) || 0;
                const bankSelect = document.getElementById('split-bank-account-select');
                const bankRef = document.getElementById('split-bank-ref-input')?.value?.trim() || '';
                const creditAmt = parseFloat(document.getElementById('split-credit-amount')?.value) || 0;
                const voucherAmt = parseFloat(document.getElementById('split-voucher-amount')?.value) || 0;
                const voucherCode = document.getElementById('split-voucher-code-input')?.value?.trim() || '';
                const kokoAmt = parseFloat(document.getElementById('split-koko-amount')?.value) || 0;

                if (cashAmt > 0) {
                    paymentAllocations.push({
                        payment_method: 'Cash',
                        amount: cashAmt,
                        reference_no: '',
                        bank_account_id: null,
                        voucher_id: null,
                        tendered: Math.max(cashAmt, cashTendered)
                    });
                }
                
                // Multi-Card Split Allocation: Process all active card rows
                let cardValidationFailed = false;
                document.querySelectorAll('.split-card-entry').forEach(row => {
                    if (cardValidationFailed) return;
                    const idx = row.getAttribute('data-card-idx');
                    const inp = row.querySelector('.split-card-row-amount');
                    const sel = row.querySelector('.split-card-row-select');
                    const rowAmt = parseFloat(inp ? inp.value : 0) || 0;

                    if (rowAmt > 0) {
                        const mId = sel ? sel.value : null;
                        if (!mId && activeCardMachines.length > 0) {
                            alert(`Please select an active card payment terminal for Card ${idx}.`);
                            if (sel) sel.focus();
                            cardValidationFailed = true;
                            return;
                        }
                        paymentAllocations.push({
                            payment_method: 'Card',
                            amount: rowAmt,
                            card_machine_id: mId ? parseInt(mId) : null,
                            reference_no: 'Card Payment',
                            bank_account_id: null,
                            voucher_id: null,
                            tendered: rowAmt
                        });
                    }
                });
                if (cardValidationFailed) return;

                if (bankAmt > 0) {
                    const bId = bankSelect ? bankSelect.value : null;
                    if (!bId) {
                        alert("Please select an active destination bank account for the bank transfer portion.");
                        if (bankSelect) bankSelect.focus();
                        return;
                    }
                    paymentAllocations.push({
                        payment_method: 'Bank',
                        amount: bankAmt,
                        reference_no: bankRef,
                        bank_account_id: parseInt(bId),
                        voucher_id: null,
                        tendered: bankAmt
                    });
                }
                if (creditAmt > 0) {
                    if (!currentCustomer || currentCustomer.is_walkin == 1 || currentCustomer.id == 1) {
                        alert("Credit payment requires a registered customer. Walk-in Customer cannot receive credit.");
                        return;
                    }
                    const hasLimit = currentCustomer.credit_limit !== null && currentCustomer.credit_limit !== undefined && currentCustomer.credit_limit !== '';
                    if (hasLimit) {
                        const limit = parseFloat(currentCustomer.credit_limit) || 0;
                        const bal = parseFloat(currentCustomer.credit_balance) || 0;
                        const avail = Math.max(0, limit - bal);
                        if (limit <= 0) {
                            alert(`Customer "${currentCustomer.name}" has no credit facility.`);
                            return;
                        }
                        if (creditAmt > avail) {
                            alert(`Credit limit exceeded! Customer "${currentCustomer.name}" has only LKR ${avail.toFixed(2)} available credit.`);
                            return;
                        }
                    }
                    paymentAllocations.push({
                        payment_method: 'Credit',
                        amount: creditAmt,
                        reference_no: 'Credit Account',
                        bank_account_id: null,
                        voucher_id: null,
                        tendered: creditAmt
                    });
                }
                if (appliedSplitVouchers && appliedSplitVouchers.length > 0) {
                    appliedSplitVouchers.forEach(v => {
                        const amt = parseFloat(v.amount) || 0;
                        paymentAllocations.push({
                            payment_method: 'Voucher',
                            amount: amt,
                            reference_no: v.voucher_code,
                            bank_account_id: null,
                            voucher_id: v.id,
                            tendered: amt
                        });
                    });
                }
                if (kokoAmt > 0) {
                    paymentAllocations.push({
                        payment_method: 'Koko',
                        amount: kokoAmt,
                        reference_no: activeKokoOrderId || 'Koko BNPL',
                        bank_account_id: null,
                        voucher_id: null,
                        tendered: kokoAmt
                    });
                }
            } else if (paymentAllocations.length === 0 || (paymentAllocations.every(p => p.payment_method === 'Credit Note') && getRemainingDue() > 0.001)) {
                // Single Payment Fast Path: If no split allocations added yet (or only Credit Notes applied so far and balance remains)
                const method = activePaymentMethod;
                const remDueNow = getRemainingDue();
                const splitInput = document.getElementById('pay-split-amount-input');
                let amount = parseFloat(splitInput ? splitInput.value : 0) || remDueNow;
                let refNo = '';
                let bankAccountId = null;
                let voucherId = null;
                let cashTenderedVal = amount;

                if (remDueNow <= 0.001) {
                    // Invoice is already 100% covered by applied Return Credit Notes! No cash/card method needed.
                } else if (method === 'Cash') {
                    const cashGivenInput = document.getElementById('pay-cash-given-input');
                    cashTenderedVal = parseFloat(cashGivenInput ? cashGivenInput.value : 0) || amount;
                    if (cashTenderedVal < remDueNow) {
                        alert(`Cash Tendered (LKR ${cashTenderedVal.toFixed(2)}) is less than Remaining Due (LKR ${remDueNow.toFixed(2)}). Please enter full cash amount.`);
                        if (cashGivenInput) cashGivenInput.focus();
                        return;
                    }
                    amount = cashTenderedVal; // Backend calculates change & net cash drawer movement
                } else if (method === 'Card') {
                    if (isCardTabMultiMode) {
                        const rows = document.querySelectorAll('.card-tab-multi-row');
                        let multiAllocations = [];
                        let multiTotal = 0;
                        let hasError = false;

                        rows.forEach(r => {
                            if (hasError) return;
                            const idx = r.getAttribute('data-card-idx');
                            const amtInp = r.querySelector('.card-multi-amount');
                            const selInp = r.querySelector('.card-multi-select');
                            const rowAmt = parseFloat(amtInp ? amtInp.value : 0) || 0;
                            const mId = selInp ? selInp.value : null;

                            if (rowAmt > 0) {
                                if (!mId && activeCardMachines.length > 0) {
                                    alert(`Please select a card terminal for Card Machine ${idx}.`);
                                    if (selInp) selInp.focus();
                                    hasError = true;
                                    return;
                                }
                                multiTotal += rowAmt;
                                multiAllocations.push({
                                    payment_method: 'Card',
                                    amount: rowAmt,
                                    card_machine_id: mId ? parseInt(mId) : null,
                                    reference_no: 'Card Payment',
                                    bank_account_id: null,
                                    voucher_id: null,
                                    tendered: rowAmt
                                });
                            }
                        });

                        if (hasError) return;

                        if (multiAllocations.length === 0) {
                            alert('Please enter payment amounts for the card machines.');
                            return;
                        }

                        // Check for duplicate card machines
                        const machineIds = multiAllocations.map(a => a.card_machine_id).filter(id => id !== null);
                        const hasDupes = machineIds.some((id, idx) => machineIds.indexOf(id) !== idx);
                        if (hasDupes) {
                            alert('Duplicate card machines selected. Please assign each split to a different card terminal.');
                            return;
                        }

                        multiTotal = Math.round(multiTotal * 100) / 100;
                        const diff = Math.abs(multiTotal - remDueNow);
                        if (diff > 0.01) {
                            alert(`The total allocated across card machines (LKR ${multiTotal.toFixed(2)}) must equal the remaining due (LKR ${remDueNow.toFixed(2)}). Difference: LKR ${(remDueNow - multiTotal).toFixed(2)}`);
                            return;
                        }

                        multiAllocations.forEach(alloc => paymentAllocations.push(alloc));
                    } else {
                        const cardMachineSelect = document.getElementById('pay-card-machine-select');
                        const cMachineId = cardMachineSelect ? cardMachineSelect.value : null;
                        if (!cMachineId && activeCardMachines.length > 0) {
                            alert('Please select an active card payment terminal.');
                            if (cardMachineSelect) cardMachineSelect.focus();
                            return;
                        }
                        refNo = 'Card Payment';
                        amount = remDueNow;
                        var singleCardMachineId = cMachineId ? parseInt(cMachineId) : null;
                        paymentAllocations.push({
                            payment_method: 'Card',
                            amount: amount,
                            card_machine_id: singleCardMachineId,
                            reference_no: refNo,
                            bank_account_id: null,
                            voucher_id: null,
                            tendered: amount
                        });
                    }
                } else if (method === 'Bank') {
                    const bankSelect = document.getElementById('pay-bank-account-select');
                    bankAccountId = bankSelect ? (bankSelect.value || null) : null;
                    if (!bankAccountId) {
                        alert("Please select an active destination bank account for Bank Transfer.");
                        if (bankSelect) bankSelect.focus();
                        return;
                    }
                    const bankRef = document.getElementById('pay-bank-ref-input');
                    refNo = bankRef ? bankRef.value.trim() : '';
                    amount = remDueNow;
                } else if (method === 'Credit') {
                    if (!currentCustomer || currentCustomer.is_walkin == 1 || currentCustomer.id == 1) {
                        alert("Credit payment requires a registered customer. Walk-in Customer cannot receive credit.");
                        return;
                    }
                    const hasLimit = currentCustomer.credit_limit !== null && currentCustomer.credit_limit !== undefined && currentCustomer.credit_limit !== '';
                    if (hasLimit) {
                        const limit = parseFloat(currentCustomer.credit_limit) || 0;
                        const bal = parseFloat(currentCustomer.credit_balance) || 0;
                        const avail = Math.max(0, limit - bal);

                        if (limit <= 0) {
                            alert(`Customer "${currentCustomer.name}" has no credit facility (Credit Limit: LKR 0.00). Credit sales are not permitted.`);
                            return;
                        }

                        if (remDueNow > avail) {
                            alert(`Credit limit exceeded! Customer "${currentCustomer.name}" has only LKR ${avail.toFixed(2)} available credit (Limit: LKR ${limit.toFixed(2)}, Outstanding: LKR ${bal.toFixed(2)}). Total payable LKR ${remDueNow.toFixed(2)} cannot be placed on credit.`);
                            return;
                        }
                    }

                    refNo = 'Credit Account';
                    amount = remDueNow;
                } else if (method === 'Voucher') {
                    const vInput = document.getElementById('pay-voucher-code-input');
                    refNo = vInput ? vInput.value.trim() : '';
                    if (!refNo) {
                        alert("Please enter gift voucher barcode.");
                        if (vInput) vInput.focus();
                        return;
                    }
                    if (currentVerifiedVoucher) {
                        voucherId = currentVerifiedVoucher.id;
                        amount = Math.min(remDueNow, parseFloat(currentVerifiedVoucher.amount));
                    } else {
                        amount = remDueNow;
                    }
                } else if (method === 'Koko') {
                    refNo = activeKokoOrderId || '';
                    amount = remDueNow;
                }

                if (method !== 'Card' && remDueNow > 0.001) {
                    paymentAllocations.push({
                        payment_method: method,
                        amount: amount,
                        card_machine_id: null,
                        reference_no: refNo,
                        bank_account_id: bankAccountId ? parseInt(bankAccountId) : null,
                        voucher_id: voucherId,
                        tendered: cashTenderedVal
                    });
                }
            }

            // Ensure all applied Return Credit Notes are merged into paymentAllocations
            if (appliedCreditNotes && appliedCreditNotes.length > 0) {
                appliedCreditNotes.forEach(cn => {
                    const alreadyPresent = paymentAllocations.some(p => p.payment_method === 'Credit Note' && p.reference_no === cn.credit_note_no);
                    if (!alreadyPresent) {
                        paymentAllocations.unshift({
                            payment_method: 'Credit Note',
                            amount: parseFloat(cn.amount),
                            reference_no: cn.credit_note_no,
                            credit_note_id: cn.note_id,
                            tendered: parseFloat(cn.amount)
                        });
                    }
                });
            }

            const totalAllocated = getTotalAllocated();
            const remainingDue = getRemainingDue();

            if (remainingDue > 0.001) {
                alert(`Payment is incomplete. Remaining balance due: LKR ${remainingDue.toFixed(2)}. Please allocate the full payable amount before confirming.`);
                return;
            }



            const finalizeBtn = document.getElementById('btn-finalize-sale');
            const printBtn = document.getElementById('btn-save-print-sale');
            const waBtn = document.getElementById('btn-save-whatsapp-sale');
            isFinalizingSale = true;
            if (finalizeBtn) finalizeBtn.disabled = true;
            if (printBtn) printBtn.disabled = true;
            if (waBtn) waBtn.disabled = true;

            // Online Mode Finalization
            const payload = {
                action: 'finalize_sale',
                sale_id: activeSaleId,
                customer_id: currentCustomer ? currentCustomer.id : null,
                payments: paymentAllocations,
                applied_promotions: currentAppliedPromotions,
                sales_rep_id: currentSalesRep ? currentSalesRep.id : null
            };

            fetch('pos_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(res => {
                isFinalizingSale = false;
                if (finalizeBtn) finalizeBtn.disabled = false;
                if (printBtn) printBtn.disabled = false;
                if (waBtn) waBtn.disabled = false;
                if (res.success) {
                    closeModal('modal-payment');
                    
                    lastCompletedSaleData = {
                        sale_id: res.sale_id,
                        invoice_no: res.invoice_no,
                        total_amount: res.total_amount || currentPayableTotal,
                        change_amount: parseFloat(res.change_amount || 0),
                        payment_method: paymentAllocations.map(p => p.payment_method).join(', ')
                    };

                    shouldPromptNewCustomerAfterSale = true;

                    if (postAction === 'print') {
                        triggerPrintInvoice();
                    } else if (postAction === 'whatsapp') {
                        triggerWhatsAppShare();
                    }
                    clearCartState();

                    setTimeout(() => {
                        openCustomerModal();
                    }, 150);
                } else {
                    alert("Finalization Error: " + res.message);
                }
            })
            .catch(err => {
                isFinalizingSale = false;
                if (finalizeBtn) finalizeBtn.disabled = false;
                if (printBtn) printBtn.disabled = false;
                if (waBtn) waBtn.disabled = false;
                console.error("Error finalizing sale", err);
                alert("Finalization error: " + err.message);
            });
        }

        // Invoice Complete Screen Handler
        function showInvoiceCompleteModal(data) {
            document.getElementById('complete-inv-no').innerText = data.invoice_no;
            document.getElementById('complete-total').innerText = `LKR ${parseFloat(data.total_amount).toFixed(2)}`;
            document.getElementById('complete-payment').innerText = data.payment_method;
            document.getElementById('complete-balance').innerText = `LKR ${parseFloat(data.change_amount).toFixed(2)}`;

            openModal('modal-invoice-complete');

            setTimeout(() => {
                const newSaleBtn = document.getElementById('btn-complete-newsale');
                if (newSaleBtn) newSaleBtn.focus();
            }, 100);
        }

        // Print Invoice Action
        document.getElementById('btn-complete-print').addEventListener('click', triggerPrintInvoice);

        function triggerPrintInvoice() {
            if (!lastCompletedSaleData || !lastCompletedSaleData.sale_id) return;
            const receiptUrl = `receipt.php?sale_id=${lastCompletedSaleData.sale_id}`;
            window.open(receiptUrl, '_blank', 'width=400,height=650');
        }

        // Send via WhatsApp Action
        document.getElementById('btn-complete-whatsapp').addEventListener('click', triggerWhatsAppShare);

        function triggerWhatsAppShare() {
            if (!lastCompletedSaleData) return;
            const phone = currentCustomer.phone ? currentCustomer.phone.replace(/[^0-9]/g, '') : '';
            const msg = `Hello ${encodeURIComponent(currentCustomer.name)},\nThank you for shopping with ${encodeURIComponent('<?= htmlspecialchars($businessName) ?>')}!\n\nInvoice #: ${lastCompletedSaleData.invoice_no}\nTotal Payable: LKR ${parseFloat(lastCompletedSaleData.total_amount).toFixed(2)}\nBalance Returned: LKR ${parseFloat(lastCompletedSaleData.change_amount).toFixed(2)}\n\nHave a great day!`;
            
            const waUrl = phone ? `https://wa.me/${phone}?text=${msg}` : `https://wa.me/?text=${msg}`;
            window.open(waUrl, '_blank');
        }

        // New Sale Action
        document.getElementById('btn-complete-newsale').addEventListener('click', startNewSale);

        function startNewSale() {
            closeModal('modal-invoice-complete');
            clearCartState();
            setTimeout(() => {
                openCustomerModal();
            }, 100);
        }

        function clearCartState() {
            cart = [];
            activeSaleId = null;
            invoiceStartTime = new Date().toISOString().slice(0, 19).replace('T', ' ');
            lastCompletedSaleData = null;
            summaryDiscountInput.value = '';
            activeCouponCode = '';
            currentAppliedPromotions = [];
            currentPromoDiscount = 0.00;
            confirmedPromoKey = null;
            declinedPromoKey = null;
            pendingPromotionData = null;
            pendingPromoKey = null;
            const coupInput = document.getElementById('summary-coupon-input');
            if (coupInput) coupInput.value = '';
            updatePromoSummaryUI(0, 0, []);
            paymentAllocations = [];
            appliedCreditNotes = [];
            renderAppliedCreditNotes();
            resetCustomer();
            clearSalesRep();
            renderCart();
            searchInput.focus();
        }

        // Global Modal Helpers
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { 
            if (id === 'modal-payment') {
                if (typeof activeKokoPollTimer !== 'undefined' && activeKokoPollTimer) {
                    clearInterval(activeKokoPollTimer);
                    activeKokoPollTimer = null;
                }
                if (typeof isFinalizingSale !== 'undefined') {
                    isFinalizingSale = false;
                }
            }
            if (id === 'modal-customer-selector') {
                if (typeof isSelectingCustomerForPayment !== 'undefined' && isSelectingCustomerForPayment) {
                    isSelectingCustomerForPayment = false;
                    if (isPaymentModalActive()) {
                        focusCurrentPaymentMethodInput();
                    }
                }
            }
            document.getElementById(id).classList.remove('active'); 
            lastModalClosedTime = Date.now();
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        // Full-Screen Sales Returns & Exchanges Modal Helpers
        function openReturnsModal() {
            const modal = document.getElementById('modal-pos-returns');
            const iframe = document.getElementById('pos-returns-iframe');
            if (!modal || !iframe) return;

            if (!iframe.src || iframe.src === 'about:blank' || !iframe.src.includes('returns.php')) {
                iframe.src = 'returns.php?embedded=1';
            }
            openModal('modal-pos-returns');
        }

        function closeReturnsModal() {
            closeModal('modal-pos-returns');
            lastModalClosedTime = Date.now();
            setTimeout(() => {
                if (searchInput && !document.querySelector('.pos-modal.active')) {
                    searchInput.focus();
                }
            }, 180);
        }
        window.openReturnsModal = openReturnsModal;
        window.closeReturnsModal = closeReturnsModal;

        // Full-Screen Customer Credit Outstanding & Collections Modal Helpers
        function openCreditCollectModal() {
            const modal = document.getElementById('modal-pos-credit-collect');
            const iframe = document.getElementById('pos-credit-collect-iframe');
            if (!modal || !iframe) return;

            if (!iframe.src || iframe.src === 'about:blank' || !iframe.src.includes('customers.php')) {
                iframe.src = 'customers.php?embedded=1';
            }
            openModal('modal-pos-credit-collect');
        }

        function closeCreditCollectModal() {
            closeModal('modal-pos-credit-collect');
            lastModalClosedTime = Date.now();
            setTimeout(() => {
                if (searchInput && !document.querySelector('.pos-modal.active')) {
                    searchInput.focus();
                }
            }, 180);
        }
        window.openCreditCollectModal = openCreditCollectModal;
        window.closeCreditCollectModal = closeCreditCollectModal;

        // ==========================================
        // CUSTOMER RETURN CREDIT NOTES REDEMPTION
        // ==========================================
        let appliedCreditNotes = [];
        let activeLookedUpCreditNote = null;

        function getRemainingCartDue() {
            let subtotal = 0.00;
            let eligibleSubtotal = 0.00;
            let totalItemDiscounts = 0.00;
            cart.forEach(item => {
                const itemSubtotal = item.unit_price * item.quantity;
                const parsedItemDisc = parseDiscountJS(item.discount_value, itemSubtotal);
                const itemPromo = parseFloat(item.promo_discount_amount) || 0.00;
                totalItemDiscounts += (parsedItemDisc.total_discount || 0);
                const lineTotal = Math.max(0, itemSubtotal - parsedItemDisc.total_discount - itemPromo);
                subtotal += lineTotal;
                const hasItemDisc = (parsedItemDisc.total_discount > 0 || (String(item.discount_value || '').trim() !== ''));
                const hasPromoDisc = (itemPromo > 0.001 || Boolean(item.applied_rule_id));
                const isGift = Boolean(item.is_gift_voucher || item.is_gift_card || item.sku === 'SYS-GIFTCARD');
                if (!hasItemDisc && !hasPromoDisc && !isGift) {
                    eligibleSubtotal += lineTotal;
                }
            });
            const invDiscountStr = summaryDiscountInput ? summaryDiscountInput.value.trim() : '';
            const parsedInvDisc = parseDiscountJS(invDiscountStr, eligibleSubtotal);
            const rawPayable = Math.max(0, subtotal - parsedInvDisc.total_discount);
            const appliedCreditsTotal = appliedCreditNotes.reduce((s, c) => s + (parseFloat(c.amount) || 0), 0);
            return Math.max(0, rawPayable - appliedCreditsTotal);
        }

        function openRedeemCreditModal() {
            const modal = document.getElementById('modal-redeem-credit');
            if (!modal) return;

            activeLookedUpCreditNote = null;
            const input = document.getElementById('redeem-credit-input-code');
            if (input) input.value = '';

            const err = document.getElementById('redeem-credit-error');
            if (err) { err.style.display = 'none'; err.innerText = ''; }

            const card = document.getElementById('redeem-credit-details-card');
            if (card) card.style.display = 'none';

            const btnApply = document.getElementById('btn-apply-credit-note');
            if (btnApply) {
                btnApply.disabled = true;
                btnApply.style.opacity = '0.5';
                btnApply.style.cursor = 'not-allowed';
            }

            renderRedeemModalAppliedList();
            openModal('modal-redeem-credit');

            setTimeout(() => {
                if (input) {
                    input.focus();
                    input.select();
                }
            }, 100);
        }

        function closeRedeemCreditModal() {
            closeModal('modal-redeem-credit');
            lastModalClosedTime = Date.now();
            setTimeout(() => {
                if (searchInput && !document.querySelector('.pos-modal.active')) {
                    searchInput.focus();
                }
            }, 180);
        }

        async function lookupCreditNote() {
            const input = document.getElementById('redeem-credit-input-code');
            const code = input ? input.value.trim() : '';
            const err = document.getElementById('redeem-credit-error');
            const card = document.getElementById('redeem-credit-details-card');
            const btnApply = document.getElementById('btn-apply-credit-note');

            if (!code) {
                if (err) {
                    err.innerText = 'Please scan barcode or enter Return Note number.';
                    err.style.display = 'block';
                }
                return;
            }

            if (err) err.style.display = 'none';

            try {
                const res = await fetch(`pos_api.php?action=validate_credit_note&credit_note_no=${encodeURIComponent(code)}`);
                const data = await res.json();

                if (!data.valid) {
                    activeLookedUpCreditNote = null;
                    if (card) card.style.display = 'none';
                    if (btnApply) {
                        btnApply.disabled = true;
                        btnApply.style.opacity = '0.5';
                        btnApply.style.cursor = 'not-allowed';
                    }
                    if (err) {
                        err.innerText = data.message || 'Credit note could not be validated.';
                        err.style.display = 'block';
                    }
                    return;
                }

                // Check if already applied to this cart
                const isAlreadyApplied = appliedCreditNotes.some(c => c.credit_note_no.toUpperCase() === data.credit_note_no.toUpperCase());
                if (isAlreadyApplied) {
                    if (err) {
                        err.innerText = `Credit Note ${data.credit_note_no} is already applied to this current invoice.`;
                        err.style.display = 'block';
                    }
                    return;
                }

                activeLookedUpCreditNote = data.note;
                const remBal = parseFloat(data.remaining_balance) || 0;
                const cartDue = getRemainingCartDue();

                document.getElementById('rc-card-note-no').innerText = data.note.credit_note_no;
                document.getElementById('rc-card-customer').innerText = data.note.customer_name + (data.note.customer_phone ? ' (' + data.note.customer_phone + ')' : '');
                document.getElementById('rc-card-orig-inv').innerText = data.note.original_invoice_no || '—';
                document.getElementById('rc-card-date').innerText = (data.note.created_at || '').substring(0, 16);
                document.getElementById('rc-card-orig-amt').innerText = `LKR ${parseFloat(data.note.total_amount).toFixed(2)}`;
                document.getElementById('rc-card-remaining').innerText = `LKR ${remBal.toFixed(2)}`;
                document.getElementById('rc-card-invoice-due').innerText = `Current Invoice Due: LKR ${cartDue.toFixed(2)}`;

                const statusBadge = document.getElementById('rc-card-status-badge');
                if (statusBadge) {
                    statusBadge.innerText = (data.note.status || 'available').toUpperCase().replace('_', ' ');
                }

                // Default apply amount to min(remaining_balance, cartDue), or remaining_balance if cart is 0
                const defaultApply = cartDue > 0 ? Math.min(remBal, cartDue) : remBal;
                const amtInput = document.getElementById('rc-apply-amount-input');
                if (amtInput) {
                    amtInput.value = defaultApply.toFixed(2);
                    amtInput.max = remBal;
                }

                if (card) card.style.display = 'block';
                if (btnApply) {
                    btnApply.disabled = false;
                    btnApply.style.opacity = '1';
                    btnApply.style.cursor = 'pointer';
                }

                setTimeout(() => {
                    if (amtInput) {
                        amtInput.focus();
                        amtInput.select();
                    }
                }, 80);

            } catch (e) {
                if (err) {
                    err.innerText = 'Network Error: Failed to lookup credit note.';
                    err.style.display = 'block';
                }
            }
        }

        function setRcAmountMax() {
            if (!activeLookedUpCreditNote) return;
            const remBal = parseFloat(activeLookedUpCreditNote.remaining_balance) || 0;
            const cartDue = getRemainingCartDue();
            const maxVal = cartDue > 0 ? Math.min(remBal, cartDue) : remBal;
            const inp = document.getElementById('rc-apply-amount-input');
            if (inp) inp.value = maxVal.toFixed(2);
        }

        function reprintCreditNoteFromModal() {
            if (!activeLookedUpCreditNote) return;
            const url = `credit_note_receipt.php?id=${activeLookedUpCreditNote.id}&reprint=1`;
            window.open(url, '_blank', 'width=420,height=680');
        }

        function applyCreditNoteToCart() {
            if (!activeLookedUpCreditNote) return;

            const amtInput = document.getElementById('rc-apply-amount-input');
            const amtToApply = parseFloat(amtInput ? amtInput.value : 0) || 0;
            const remBal = parseFloat(activeLookedUpCreditNote.remaining_balance) || 0;

            if (amtToApply <= 0) {
                alert('Please enter a valid redemption amount greater than 0.');
                return;
            }

            if (amtToApply > (remBal + 0.001)) {
                alert(`Redemption amount (LKR ${amtToApply.toFixed(2)}) cannot exceed available credit balance (LKR ${remBal.toFixed(2)}).`);
                return;
            }

            // Check if cart has items
            if (cart.length === 0) {
                alert('Cart is currently empty. Please add items to the cart before applying customer credit.');
                return;
            }

            appliedCreditNotes.push({
                note_id: parseInt(activeLookedUpCreditNote.id),
                credit_note_no: activeLookedUpCreditNote.credit_note_no,
                amount: amtToApply,
                remaining_balance: remBal,
                customer_name: activeLookedUpCreditNote.customer_name
            });

            calculateTotals();
            renderAppliedCreditNotes();
            closeRedeemCreditModal();

            showSuccessToast(`Applied LKR ${amtToApply.toFixed(2)} from Credit Note ${activeLookedUpCreditNote.credit_note_no}`);
        }

        function removeAppliedCreditNote(idx) {
            if (idx >= 0 && idx < appliedCreditNotes.length) {
                appliedCreditNotes.splice(idx, 1);
                calculateTotals();
                renderAppliedCreditNotes();
            }
        }

        function renderAppliedCreditNotes() {
            const wrap = document.getElementById('cart-applied-credits-wrap');
            const list = document.getElementById('cart-applied-credits-list');
            const totalEl = document.getElementById('cart-applied-credits-total');

            if (!wrap || !list) return;

            if (!appliedCreditNotes || appliedCreditNotes.length === 0) {
                wrap.style.display = 'none';
                list.innerHTML = '';
                return;
            }

            wrap.style.display = 'block';
            let sum = 0;
            let html = '';

            appliedCreditNotes.forEach((cn, i) => {
                const amt = parseFloat(cn.amount) || 0;
                sum += amt;
                html += `
                    <div style="background: rgba(99, 102, 241, 0.15); border: 1px solid rgba(129, 140, 248, 0.4); border-radius: 6px; padding: 3px 8px; display: flex; justify-content: space-between; align-items: center; font-size: 0.74rem;">
                        <span style="font-family: monospace; font-weight: 700; color: #e0e7ff;">${escapeHtml(cn.credit_note_no)}</span>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span style="font-weight: 900; color: #a5b4fc;">- LKR ${amt.toFixed(2)}</span>
                            <button type="button" onclick="removeAppliedCreditNote(${i})" style="background: none; border: none; color: #f87171; cursor: pointer; padding: 0 2px; font-weight: 900; font-size: 0.85rem;" title="Remove this applied credit">&times;</button>
                        </div>
                    </div>
                `;
            });

            list.innerHTML = html;
            if (totalEl) totalEl.innerText = `- LKR ${sum.toFixed(2)}`;
        }

        function renderRedeemModalAppliedList() {
            const wrap = document.getElementById('rc-applied-list-wrap');
            const list = document.getElementById('rc-applied-items-list');
            if (!wrap || !list) return;

            if (!appliedCreditNotes || appliedCreditNotes.length === 0) {
                wrap.style.display = 'none';
                list.innerHTML = '';
                return;
            }

            wrap.style.display = 'block';
            let html = '';
            appliedCreditNotes.forEach((cn, i) => {
                html += `
                    <div style="background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px; padding: 6px 10px; display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem;">
                        <div>
                            <strong style="color: #3730a3; font-family: monospace;">${escapeHtml(cn.credit_note_no)}</strong>
                            <span style="color: #64748b; font-size: 0.72rem; margin-left: 6px;">(${escapeHtml(cn.customer_name)})</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <strong style="color: #4f46e5;">LKR ${parseFloat(cn.amount).toFixed(2)}</strong>
                            <button type="button" onclick="removeAppliedCreditNote(${i}); renderRedeemModalAppliedList();" style="background: #fee2e2; color: #dc2626; border: none; border-radius: 4px; padding: 1px 6px; cursor: pointer; font-size: 0.75rem;" title="Remove">&times;</button>
                        </div>
                    </div>
                `;
            });
            list.innerHTML = html;
        }

        function showSuccessToast(msg) {
            const toast = document.createElement('div');
            toast.style.cssText = 'position: fixed; bottom: 65px; left: 50%; transform: translateX(-50%); background: #0f172a; color: #ffffff; padding: 10px 20px; border-radius: 999px; font-size: 0.85rem; font-weight: 800; z-index: 100099; box-shadow: 0 10px 25px rgba(0,0,0,0.3); display: flex; align-items: center; gap: 8px; border: 1px solid #334155;';
            toast.innerHTML = `<i class="fa-solid fa-circle-check" style="color: #4ade80;"></i> ${escapeHtml(msg)}`;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.style.transition = 'opacity 0.4s ease';
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 400);
            }, 2500);
        }

        window.openRedeemCreditModal = openRedeemCreditModal;
        window.closeRedeemCreditModal = closeRedeemCreditModal;
        window.lookupCreditNote = lookupCreditNote;
        window.applyCreditNoteToCart = applyCreditNoteToCart;
        window.removeAppliedCreditNote = removeAppliedCreditNote;
        window.reprintCreditNoteFromModal = reprintCreditNoteFromModal;
        window.setRcAmountMax = setRcAmountMax;

        // Global Keyboard Shortcuts Handler
        document.addEventListener('keydown', (e) => {
            const isRedeemCreditModalOpen = document.getElementById('modal-redeem-credit') && document.getElementById('modal-redeem-credit').classList.contains('active');
            if (isRedeemCreditModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeRedeemCreditModal();
                }
                return;
            }
            const isReturnsModalOpen = document.getElementById('modal-pos-returns') && document.getElementById('modal-pos-returns').classList.contains('active');
            if (isReturnsModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeReturnsModal();
                }
                return;
            }

            const isCreditCollectModalOpen = document.getElementById('modal-pos-credit-collect') && document.getElementById('modal-pos-credit-collect').classList.contains('active');
            if (isCreditCollectModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeCreditCollectModal();
                }
                return;
            }

            const isQuickCustModalOpen = document.getElementById('modal-quick-customer') && document.getElementById('modal-quick-customer').classList.contains('active');
            if (isQuickCustModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeQuickCustomerModal();
                }
                return;
            }

            const isPromoModalOpen = document.getElementById('modal-promotion-confirm') && document.getElementById('modal-promotion-confirm').classList.contains('active');
            if (isPromoModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    dismissPromotionPrompt();
                    return;
                }
                if ((e.key === 'ArrowUp' || e.key === 'ArrowDown') && document.getElementById('promo-payment-offers-section')?.style.display !== 'none') {
                    e.preventDefault();
                    const btns = Array.from(document.querySelectorAll('.promo-pm-choice-btn'));
                    if (btns.length > 1) {
                        const curIdx = btns.findIndex(b => b.getAttribute('data-method').toLowerCase() === (activePaymentMethod || 'cash').toLowerCase());
                        const nextIdx = (e.key === 'ArrowDown') ? (curIdx + 1) % btns.length : (curIdx - 1 + btns.length) % btns.length;
                        const nextMethod = btns[nextIdx].getAttribute('data-method');
                        selectPromoPaymentOffer(nextMethod);
                    }
                    return;
                }
                if (e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Tab') {
                    e.preventDefault();
                    promoChoiceIndex = (promoChoiceIndex === 1) ? 0 : 1;
                    updatePromoChoiceHighlight();
                    return;
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    e.stopPropagation();
                    if (Date.now() - lastPromoModalOpenTime < 200) return;
                    if (e.repeat) return;
                    if (promoChoiceIndex === 1) {
                        confirmApplyPromotion();
                    } else {
                        dismissPromotionPrompt();
                    }
                    return;
                }
                return;
            }

            const isLoyaltyPromptOpen = document.getElementById('modal-loyalty-prompt') && document.getElementById('modal-loyalty-prompt').classList.contains('active');
            if (isLoyaltyPromptOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    cancelLoyaltyPrompt();
                    return;
                }
                if (e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Tab') {
                    e.preventDefault();
                    loyaltyChoiceIndex = (loyaltyChoiceIndex === 1) ? 0 : 1;
                    updateLoyaltyChoiceHighlight();
                    return;
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    e.stopPropagation();
                    if (Date.now() - lastLoyaltyModalOpenTime < 250) {
                        return;
                    }
                    if (e.repeat) return;
                    if (loyaltyChoiceIndex === 1) {
                        confirmApplyLoyaltyDiscount();
                    } else {
                        cancelLoyaltyPrompt();
                    }
                    return;
                }
                return;
            }

            const isLotModalOpen = document.getElementById('modal-lot-selector').classList.contains('active');
            const isPaymentModalOpen = document.getElementById('modal-payment').classList.contains('active');
            const isCompleteModalOpen = document.getElementById('modal-invoice-complete').classList.contains('active');
            const isCustModalOpen = document.getElementById('modal-customer-selector').classList.contains('active');
            const isRepModalOpen = document.getElementById('modal-sales-rep-selector') ? document.getElementById('modal-sales-rep-selector').classList.contains('active') : false;
            const isGiftCardModalOpen = document.getElementById('modal-pos-giftcard') ? document.getElementById('modal-pos-giftcard').classList.contains('active') : false;

            if (isGiftCardModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closePosGiftCardModal();
                    return;
                }
                return;
            }

            if (isLotModalOpen) {
                const cards = document.querySelectorAll('#lot-modal-body .lot-card');
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeModal('modal-lot-selector');
                    searchInput.focus();
                    return;
                }
                if (cards.length > 0) {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        selectedLotIndex = (selectedLotIndex + 1) % cards.length;
                        updateLotCardHighlight();
                        return;
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        selectedLotIndex = (selectedLotIndex - 1 + cards.length) % cards.length;
                        updateLotCardHighlight();
                        return;
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        e.stopPropagation();
                        // Guard: Prevent the same Enter key that opened the lot modal from immediately selecting a lot
                        if (Date.now() - lastLotModalOpenTime < 250) {
                            return;
                        }
                        if (e.repeat) return;
                        if (selectedLotIndex >= 0 && cards[selectedLotIndex]) {
                            cards[selectedLotIndex].click();
                        }
                        return;
                    }
                }
                return;
            }

            if (isCompleteModalOpen) {
                if (e.key === 'Enter' || e.key === 'Space') {
                    e.preventDefault();
                    startNewSale();
                } else if (e.key === 'p' || e.key === 'P') {
                    e.preventDefault();
                    triggerPrintInvoice();
                } else if (e.key === 'Escape' || e.key === 'F2' || e.key === 'n' || e.key === 'N') {
                    e.preventDefault();
                    startNewSale();
                } else if (e.key === 'w' || e.key === 'W') {
                    e.preventDefault();
                    triggerWhatsAppShare();
                }
                return;
            }

        function focusNextPaymentField(currentEl) {
            const modal = document.getElementById('modal-payment');
            if (!modal) return;

            // When in Credit payment method: Enter on amount input moves focus directly to Change Customer button
            if (activePaymentMethod === 'Credit') {
                if (currentEl && currentEl.id === 'pay-split-amount-input') {
                    const changeBtn = document.getElementById('btn-credit-change-cust');
                    const selectBtn = document.getElementById('btn-credit-select-cust');
                    const warnBtn = document.getElementById('btn-credit-change-cust-warn');
                    const targetBtn = (changeBtn && changeBtn.offsetWidth > 0) ? changeBtn : (selectBtn || warnBtn);
                    if (targetBtn) {
                        targetBtn.focus();
                        return;
                    }
                } else if (currentEl && (currentEl.id === 'btn-credit-change-cust' || currentEl.id === 'btn-credit-select-cust' || currentEl.id === 'btn-credit-change-cust-warn' || currentEl.classList.contains('btn-credit-cust-action'))) {
                    const splitInput = document.getElementById('pay-split-amount-input');
                    if (splitInput) {
                        splitInput.focus();
                        if (typeof splitInput.select === 'function') splitInput.select();
                        return;
                    }
                }
            }


            const allElements = Array.from(modal.querySelectorAll('input:not([type="hidden"]):not([disabled]):not([readonly]), select:not([disabled])'));
            const visibleFields = allElements.filter(el => {
                return (el.offsetWidth > 0 || el.offsetHeight > 0) && window.getComputedStyle(el).visibility !== 'hidden';
            });

            const currentIndex = visibleFields.indexOf(currentEl);
            if (currentIndex !== -1 && currentIndex < visibleFields.length - 1) {
                const nextEl = visibleFields[currentIndex + 1];
                nextEl.focus();
                if (typeof nextEl.select === 'function') {
                    nextEl.select();
                }
            } else if (visibleFields.length > 0) {
                // On the last field, loop back to the first visible field; Enter NEVER submits payment
                visibleFields[0].focus();
                if (typeof visibleFields[0].select === 'function') {
                    visibleFields[0].select();
                }
            }
        }

            if (isCustModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeModal('modal-customer-selector');
                    if (isPaymentModalOpen) {
                        focusCurrentPaymentMethodInput();
                    } else {
                        searchInput.focus();
                    }
                }
                return;
            }

            const isHistModalOpen = document.getElementById('modal-sales-history') && document.getElementById('modal-sales-history').classList.contains('active');
            if (isHistModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeSalesHistoryModal();
                    if (searchInput) searchInput.focus();
                }
                return;
            }

            const isSaleDetailsModalOpen = document.getElementById('modal-sale-details') && document.getElementById('modal-sale-details').classList.contains('active');
            if (isSaleDetailsModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeSaleDetailsModal();
                }
                return;
            }

            if (isPaymentModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeModal('modal-payment');
                    searchInput.focus();
                    return;
                }

                // Ctrl + Enter -> Save & Print Bill
                if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                    e.preventDefault();
                    finalizeSale('print');
                    return;
                }

                // Alt + Enter -> Save & WhatsApp Bill
                if (e.altKey && e.key === 'Enter') {
                    e.preventDefault();
                    finalizeSale('whatsapp');
                    return;
                }

                // ArrowLeft / ArrowRight navigation between payment methods (Works everywhere in modal as before)
                if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    const currentIdx = paymentMethodsList.indexOf(activePaymentMethod);
                    let nextIdx = 0;
                    if (e.key === 'ArrowRight') {
                        nextIdx = (currentIdx + 1) % paymentMethodsList.length;
                    } else {
                        nextIdx = (currentIdx - 1 + paymentMethodsList.length) % paymentMethodsList.length;
                    }
                    switchPaymentMethod(paymentMethodsList[nextIdx]);
                    return;
                }

                // Enter Key Action inside Payment Settlement Modal: Move to Next Field / Activate Button
                if (e.key === 'Enter') {
                    e.preventDefault();

                    // If user is focused on the Change/Select customer button, Enter activates it to open modal
                    if (e.target && (e.target.id === 'btn-credit-change-cust' || e.target.id === 'btn-credit-select-cust' || e.target.id === 'btn-credit-change-cust-warn' || e.target.id === 'split-change-cust-btn' || e.target.classList.contains('btn-credit-cust-action'))) {
                        e.target.click();
                        return;
                    }

                    if (e.target.id === 'split-voucher-code-input') {
                        const vCode = e.target.value.trim();
                        if (vCode) {
                            addSplitVoucher();
                        } else {
                            focusNextPaymentField(e.target);
                        }
                        return;
                    }

                    focusNextPaymentField(e.target);
                    return;
                }

                if (e.key === 'F10') {
                    e.preventDefault();
                    finalizeSale('none');
                    return;
                }
                return;
            }

            if (isRepModalOpen) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeModal('modal-sales-rep-selector');
                    searchInput.focus();
                }
                return;
            }

            // Ctrl+D -> Focus on Total Bill Discount field (block browser bookmark)
            if ((e.ctrlKey || e.metaKey) && (e.key === 'd' || e.key === 'D')) {
                e.preventDefault();
                e.stopPropagation();
                const discInput = document.getElementById('summary-discount-input');
                if (discInput && !discInput.disabled) {
                    discInput.focus();
                    discInput.select();
                }
                return;
            }

            // Ctrl+S -> Focus on Product Search Bar (block browser save page dialog)
            if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
                e.preventDefault();
                e.stopPropagation();
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
                return;
            }

            // Billing Screen Global Shortcuts
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
                if (e.key === 'Escape') {
                    e.target.blur();
                    searchInput.focus();
                    return;
                } else if (e.key === 'Tab') {
                    if (!e.shiftKey) {
                        if (e.target.id === 'cart-item-qty-0') {
                            e.preventDefault();
                            const topDisc = document.getElementById('cart-item-disc-0');
                            if (topDisc && !topDisc.disabled) {
                                topDisc.focus();
                                topDisc.select();
                            } else {
                                searchInput.focus();
                            }
                            return;
                        } else if (e.target.id === 'cart-item-disc-0') {
                            e.preventDefault();
                            searchInput.focus();
                            return;
                        }
                    } else {
                        // Shift + Tab reverse navigation
                        if (e.target.id === 'cart-item-disc-0') {
                            e.preventDefault();
                            const topQty = document.getElementById('cart-item-qty-0');
                            if (topQty) {
                                topQty.focus();
                                topQty.select();
                            } else {
                                searchInput.focus();
                            }
                            return;
                        } else if (e.target.id === 'cart-item-qty-0') {
                            e.preventDefault();
                            searchInput.focus();
                            return;
                        }
                    }
                } else if (e.target.id === 'cart-item-qty-0' && (e.key === '+' || e.code === 'NumpadAdd' || (e.key === '=' && !e.ctrlKey && !e.altKey))) {
                    e.preventDefault();
                    updateItemQty(0, 1);
                    const topQty = document.getElementById('cart-item-qty-0');
                    if (topQty) { topQty.focus(); topQty.select(); }
                    return;
                } else if (e.target.id === 'cart-item-qty-0' && (e.key === '-' || e.code === 'NumpadSubtract')) {
                    e.preventDefault();
                    updateItemQty(0, -1);
                    const topQty = document.getElementById('cart-item-qty-0');
                    if (topQty) { topQty.focus(); topQty.select(); } else { searchInput.focus(); }
                    return;
                } else if (e.key === 'Enter') {
                    if (e.target.id === 'summary-discount-input') {
                        handleInvoiceDiscountEnter(e);
                        return;
                    }
                    if (e.target.classList.contains('item-qty-input') || e.target.classList.contains('item-discount-input')) {
                        e.target.blur();
                        searchInput.focus();
                        return;
                    }
                }
                return;
            }

            if (e.key === 'Enter') {
                e.preventDefault();
                if (Date.now() - lastModalClosedTime < 450) {
                    return;
                }
                if (document.querySelector('.pos-modal.active')) {
                    return;
                }
                document.getElementById('btn-proceed-pay').click();
                return;
            }

            if (e.key === 'F1') {
                e.preventDefault();
                openReturnsModal();
                return;
            } else if (e.key === 'F2') {
                e.preventDefault();
                openRedeemCreditModal();
                return;
            } else if (e.key === '/') {
                e.preventDefault();
                searchInput.focus();
            } else if (e.key === 'F3') {
                e.preventDefault();
                openSalesRepModal();
            } else if (e.key === 'F4') {
                e.preventDefault();
                openCustomerModal();
            } else if (e.key === 'F5' || ((e.ctrlKey || e.metaKey) && (e.key === 'h' || e.key === 'H'))) {
                e.preventDefault();
                openSalesHistoryModal();
            } else if (e.key === 'F6') {
                e.preventDefault();
                holdSale();
            } else if (e.key === 'F7') {
                e.preventDefault();
                openHeldModal();
            } else if (e.key === 'F8') {
                e.preventDefault();
                clearCartState();
            } else if (e.key === 'F9') {
                e.preventDefault();
                document.getElementById('btn-cancel-sale').click();
            } else if (e.key === 'F10') {
                e.preventDefault();
                document.getElementById('btn-proceed-pay').click();
            }
        });

        // Automatically re-prompt Customer & Sales Rep selection after closing print window / switching back
        window.addEventListener('focus', () => {
            if (shouldPromptNewCustomerAfterSale) {
                shouldPromptNewCustomerAfterSale = false;
                const custModal = document.getElementById('modal-customer-selector');
                const repModal = document.getElementById('modal-sales-rep-selector');
                if ((!custModal || !custModal.classList.contains('active')) && (!repModal || !repModal.classList.contains('active'))) {
                    openCustomerModal();
                } else if (custModal && custModal.classList.contains('active')) {
                    const custInput = document.getElementById('cust-search-input');
                    if (custInput) {
                        custInput.focus();
                        custInput.select();
                    }
                }
            }
        });

        // Auto open Customer Selection modal on POS Terminal launch
        window.addEventListener('load', () => {
            setTimeout(() => {
                openCustomerModal();
            }, 300);
        });
    </script>
</body>
</html>
