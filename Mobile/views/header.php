<?php
/**
 * Curtiss POS Mobile - Shared Header Component
 */

$currentUser = Auth::user();
$userId = (int)$currentUser['id'];
$userFullNameRaw = trim((string)($currentUser['full_name'] ?? $currentUser['name'] ?? $currentUser['username'] ?? 'User'));
$userName = htmlspecialchars($userFullNameRaw, ENT_QUOTES, 'UTF-8');
$userUsername = htmlspecialchars((string)($currentUser['username'] ?? ''), ENT_QUOTES, 'UTF-8');
$userEmail = htmlspecialchars((string)($currentUser['email'] ?? ''), ENT_QUOTES, 'UTF-8');
$userRole = strtolower($currentUser['role_code'] ?? 'cashier');
$userRoleName = htmlspecialchars((string)($currentUser['role_name'] ?? ucfirst($userRole)), ENT_QUOTES, 'UTF-8');
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? $currentUser['active_branch_id'] ?? 1);
$branchName = htmlspecialchars($currentUser['active_branch_name'] ?? ('Branch #' . $branchId), ENT_QUOTES, 'UTF-8');
$branchCode = htmlspecialchars((string)($currentUser['active_branch_code'] ?? ''), ENT_QUOTES, 'UTF-8');
$csrfToken = Auth::generateCsrfToken();
$activePage = $activePage ?? 'pos';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle ?? 'Curtiss POS Mobile') ?></title>
    <!-- PWA Meta -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Curtiss POS">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/icons/favicon-32x32.png">
    <link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <?php
        $assetVer = function (string $relPath): int {
            $full = __DIR__ . '/../' . $relPath;
            return file_exists($full) ? (int)@filemtime($full) : time();
        };
    ?>
    <!-- App CSS -->
    <link rel="stylesheet" href="assets/css/mobile.css?v=<?= $assetVer('assets/css/mobile.css') ?>">
    <!-- Core JS -->
    <script src="assets/js/mobile_app.js?v=<?= $assetVer('assets/js/mobile_app.js') ?>"></script>
    <script src="assets/js/pwa_install.js?v=<?= $assetVer('assets/js/pwa_install.js') ?>" defer></script>
    <script src="assets/js/html5-qrcode.min.js?v=<?= $assetVer('assets/js/html5-qrcode.min.js') ?>"></script>
    <script src="assets/js/scanner.js?v=<?= $assetVer('assets/js/scanner.js') ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            CurtissMobile.init({
                csrfToken: '<?= $csrfToken ?>',
                branchId: <?= $branchId ?>,
                userId: <?= $userId ?>,
                role: '<?= $userRole ?>'
            });
        });
    </script>
</head>
<body>

<div class="mobile-app-wrapper">

