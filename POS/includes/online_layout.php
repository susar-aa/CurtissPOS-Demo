<?php
/**
 * Curtiss POS - Online Store Management Dedicated Layout
 * Stage 02: Dedicated Navigation Structure, Sub-Routes & System Isolation Shell
 */

$user = Auth::user();
$onlineIdentifier = OnlineContext::getIdentifier();
$onlineName = OnlineContext::getName();
$pageTitleText = $pageTitle ?? 'Online Store Dashboard';

$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$posDir = preg_replace('/\/[^\/]+\.php$/', '', $scriptName);
if (!str_ends_with($posDir, '/')) {
    $posDir .= '/';
}
$baseUrl = $protocol . $host . $posDir;

// Determine current module script for active tab detection
$currentScript = preg_replace('/\.php$/i', '', basename($_SERVER['SCRIPT_NAME'] ?? ''));

// Sub-route navigation tabs definition
$onlineTabs = [
    [
        'id'    => 'dashboard',
        'label' => 'Overview',
        'url'   => 'online_dashboard',
        'icon'  => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'tag'   => 'Core',
        'active'=> in_array($currentScript, ['online_dashboard', 'online'], true),
    ],
    [
        'id'    => 'products',
        'label' => 'Catalog & Variants',
        'url'   => 'online_products',
        'icon'  => '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'tag'   => 'Active',
        'active'=> ($currentScript === 'online_products'),
    ],
    [
        'id'    => 'transfers',
        'label' => 'Stock Transfers',
        'url'   => 'online_transfers',
        'icon'  => '<polyline points="17 1 21 5 17 9"></polyline><path d="M3 11V9a4 4 0 0 1 4-4h14"></path><polyline points="7 23 3 19 7 15"></polyline><path d="M21 13v2a4 4 0 0 1-4 4H3"></path>',
        'tag'   => 'Active',
        'active'=> ($currentScript === 'online_transfers'),
    ],
    [
        'id'    => 'orders',
        'label' => 'Orders & Payments',
        'url'   => 'online_orders',
        'icon'  => '<circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>',
        'tag'   => 'Active',
        'active'=> ($currentScript === 'online_orders'),
    ],
    [
        'id'    => 'delivery',
        'label' => 'Delivery & Logistics',
        'url'   => 'online_delivery',
        'icon'  => '<rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle>',
        'tag'   => 'Active',
        'active'=> ($currentScript === 'online_delivery'),
    ],
    [
        'id'    => 'accounting',
        'label' => 'Online Finance',
        'url'   => 'online_accounting',
        'icon'  => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'tag'   => 'Active',
        'active'=> ($currentScript === 'online_accounting'),
    ],
    [
        'id'    => 'website',
        'label' => 'Storefront CMS',
        'url'   => 'online_website',
        'icon'  => '<circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>',
        'tag'   => 'Active',
        'active'=> ($currentScript === 'online_website'),
    ],
    [
        'id'    => 'settings',
        'label' => 'Settings',
        'url'   => 'online_settings',
        'icon'  => '<circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0 .33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>',
        'tag'   => 'Active',
        'active'=> ($currentScript === 'online_settings'),
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitleText) ?> - <?= htmlspecialchars($onlineName) ?></title>
    <base href="<?= htmlspecialchars($baseUrl) ?>">

    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#0f172a">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon-32x32.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/nav.css">
    <link rel="stylesheet" href="assets/css/curtiss_select.css">

    <style>
        /* Curtiss Online Store Environment Aesthetics */
        body.online-store-body {
            margin: 0;
            padding: 0;
            background: #f8fafc;
            color: #0f172a;
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            overflow: hidden;
        }

        .online-app-wrapper {
            display: flex;
            flex-direction: column;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            box-sizing: border-box;
        }

        /* Floating Top Header specifically for Online Store */
        .online-header-bar {
            height: 58px;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #e2e8f0;
            box-sizing: border-box;
            z-index: 1000;
            flex-shrink: 0;
        }

        .online-header-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .online-brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #0f172a;
            color: #ffffff;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: -0.01em;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.15);
        }

        .online-pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 0 2px rgba(34, 197, 94, 0.3);
        }

        .online-env-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .online-header-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .online-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 34px;
            padding: 0 15px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.15s ease;
            box-sizing: border-box;
            cursor: pointer;
        }

        .online-action-btn.btn-dark {
            background: #0f172a;
            color: #ffffff;
            border: 1px solid #0f172a;
        }
        .online-action-btn.btn-dark:hover {
            background: #1e293b;
            transform: translateY(-1px);
        }

        .online-action-btn.btn-outline {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .online-action-btn.btn-outline:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            transform: translateY(-1px);
        }

        /* Secondary Module Tabs for Online Store */
        .online-subnav-bar {
            height: 48px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            padding: 0 24px;
            gap: 8px;
            flex-shrink: 0;
            overflow-x: auto;
            scrollbar-width: none;
        }
        .online-subnav-bar::-webkit-scrollbar {
            display: none;
        }

        .online-nav-tab {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 15px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
            background: transparent;
        }

        .online-nav-tab:hover {
            color: #0f172a;
            background: #f1f5f9;
        }

        .online-nav-tab.active {
            color: #0f172a;
            background: #f1f5f9;
            font-weight: 800;
            box-shadow: inset 0 0 0 1px #e2e8f0;
        }

        .online-stage-tag {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 7px;
            border-radius: 999px;
            background: #e2e8f0;
            color: #64748b;
            letter-spacing: 0.04em;
        }

        .online-nav-tab.active .online-stage-tag {
            background: #0f172a;
            color: #ffffff;
        }

        .online-nav-tab .tag-active {
            background: #dcfce7;
            color: #15803d;
        }

        /* Fixed Viewport Main Content Scroll Area */
        .online-viewport-content {
            flex: 1;
            height: calc(100vh - 106px);
            overflow-y: auto;
            overflow-x: hidden;
            box-sizing: border-box;
            padding: 24px 28px 90px;
        }

        /* Shell Placeholder Banner Styling */
        .online-shell-banner {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px 28px;
            margin-bottom: 24px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
    </style>

    <?php include APP_ROOT . '/includes/nav_shell.php'; ?>
</head>
<body class="online-store-body">
    <div class="online-app-wrapper">
        <!-- Floating Dedicated Online Store Header -->
        <header class="online-header-bar" role="banner">
            <div class="online-header-left">
                <button type="button" class="top-bubble-btn" onclick="window.history.back()" aria-label="Go back" data-tooltip="Go Back" style="width:34px; height:34px; border-radius:50%; border:1px solid #cbd5e1; background:#ffffff; display:inline-flex; align-items:center; justify-content:center; cursor:pointer;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </button>

                <div class="online-brand-pill">
                    <span class="online-pulse-dot"></span>
                    <span><?= htmlspecialchars($onlineName) ?></span>
                </div>

                <div class="online-env-badge" title="Dedicated business context isolated from physical branches">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span><?= htmlspecialchars($onlineIdentifier) ?> • Isolated</span>
                </div>
            </div>

            <!-- Clear Return to POS & Navigation Actions -->
            <div class="online-header-right">
                <a href="pos" class="online-action-btn btn-dark" title="Switch back to active POS Terminal">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 8h12M6 12h8"/></svg>
                    <span>Return to POS Terminal</span>
                </a>
                <a href="dashboard" class="online-action-btn btn-outline" title="Return to physical branch POS dashboard">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>POS Home</span>
                </a>
            </div>
        </header>

        <!-- Secondary Module Navigation Tabs -->
        <nav class="online-subnav-bar" aria-label="Online Store Sub-Navigation">
            <?php foreach ($onlineTabs as $tab): ?>
            <a href="<?= htmlspecialchars($tab['url']) ?>" class="online-nav-tab <?= $tab['active'] ? 'active' : '' ?>">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <?= $tab['icon'] ?>
                </svg>
                <span><?= htmlspecialchars($tab['label']) ?></span>
                <span class="online-stage-tag <?= $tab['tag'] === 'Active' || $tab['tag'] === 'Core' ? 'tag-active' : '' ?>">
                    <?= htmlspecialchars($tab['tag']) ?>
                </span>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- Main Scrollable Workarea adhering to Viewport Boundary -->
        <main class="online-viewport-content">
            <?= $content ?? '' ?>
        </main>
    </div>

    <!-- Integrated Floating Bottom Navigation Dock -->
    <script src="assets/js/nav.js"></script>
</body>
</html>
