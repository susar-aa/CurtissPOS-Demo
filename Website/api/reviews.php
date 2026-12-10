<?php
/**
 * Curtiss POS - Storefront Verified Product Reviews API
 * Stage 10: Verified-Purchaser Product Reviews
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth_helper.php';
require_once __DIR__ . '/../../POS/core/OnlineReviews.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $pid = (int)($_GET['product_id'] ?? 0);
    if ($pid <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'product_id is required.']);
        exit();
    }
    echo json_encode(['success' => true, 'data' => OnlineReviews::getProductReviews($pid)]);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrf = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!WebAuth::verifyCsrfToken($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token.']);
    exit();
}

$customer = WebAuth::getCustomer();
if (!$customer) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please sign in to submit a verified review.']);
    exit();
}

$productId = (int)($data['product_id'] ?? 0);
$variantId = !empty($data['variant_id']) ? (int)$data['variant_id'] : null;
$rating = (int)($data['rating'] ?? 0);
$title = trim((string)($data['title'] ?? ''));
$reviewText = trim((string)($data['review_text'] ?? ''));

$res = OnlineReviews::submitReview((int)$customer['id'], $productId, $rating, $title, $reviewText, $variantId);
if (!$res['success']) {
    http_response_code(400);
}
echo json_encode($res);
