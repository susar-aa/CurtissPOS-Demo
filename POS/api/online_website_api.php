<?php
/**
 * Curtiss POS - Online Storefront CMS, SEO, Reviews & WhatsApp API
 * Stage 10: Backend API for Website CMS, Review Moderation & WhatsApp Notifications
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/OnlineContext.php';
require_once __DIR__ . '/../core/OnlineStorefront.php';
require_once __DIR__ . '/../core/OnlineReviews.php';
require_once __DIR__ . '/../core/OnlineWhatsApp.php';

OnlineContext::requireAccess();

$user = Auth::user();
$actor = (string)($user['name'] ?? ($user['username'] ?? 'Staff'));

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    switch ($action) {
        case 'get_sections':
            echo json_encode(['success' => true, 'sections' => OnlineStorefront::getHomepageSections(false)]);
            break;
        case 'get_banners':
            echo json_encode(['success' => true, 'banners' => OnlineStorefront::getBanners(false)]);
            break;
        case 'get_reviews':
            $page = max(1, (int)($_GET['page'] ?? 1));
            $status = trim((string)($_GET['status'] ?? ''));
            $search = trim((string)($_GET['search'] ?? ''));
            echo json_encode(['success' => true, 'data' => OnlineReviews::getAdminReviews(['status' => $status, 'search' => $search], $page, 25)]);
            break;
        case 'get_whatsapp_logs':
            $page = max(1, (int)($_GET['page'] ?? 1));
            $status = trim((string)($_GET['status'] ?? ''));
            echo json_encode(['success' => true, 'data' => OnlineWhatsApp::getLogs(['status' => $status], $page, 25)]);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Unknown GET action.']);
            break;
    }
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token.']);
    exit();
}

$action = $data['action'] ?? '';
switch ($action) {
    case 'save_section':
        echo json_encode(OnlineStorefront::saveHomepageSection($data, $actor));
        break;

    case 'save_banner':
        echo json_encode(OnlineStorefront::saveBanner($data, $actor));
        break;

    case 'delete_banner':
        $id = (int)($data['id'] ?? 0);
        $ok = OnlineStorefront::deleteBanner($id, $actor);
        echo json_encode(['success' => $ok, 'message' => $ok ? 'Banner deleted.' : 'Banner not found.']);
        break;

    case 'save_seo_settings':
        echo json_encode(OnlineStorefront::saveSeoSettings($data, $actor));
        break;

    case 'moderate_review':
        $rid = (int)($data['review_id'] ?? 0);
        $st = trim((string)($data['status'] ?? ''));
        $reason = trim((string)($data['reason'] ?? ''));
        echo json_encode(OnlineReviews::moderateReview($rid, $st, $reason, $actor));
        break;

    case 'save_whatsapp_config':
        echo json_encode(OnlineWhatsApp::saveConfig($data, $actor));
        break;

    case 'save_whatsapp_template':
        echo json_encode(OnlineWhatsApp::saveTemplate($data, $actor));
        break;

    case 'retry_whatsapp_log':
        $logId = (int)($data['log_id'] ?? 0);
        echo json_encode(OnlineWhatsApp::retryLog($logId, $actor));
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid POST action.']);
        break;
}
