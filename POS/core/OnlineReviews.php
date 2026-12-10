<?php
/**
 * Curtiss POS - Verified-Purchaser Online Product Reviews Service
 * Stage 10: Public E-Commerce Storefront, CMS/SEO, Verified Reviews & WhatsApp Foundation
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/OnlineContext.php';

class OnlineReviews
{
    /**
     * Find qualifying delivered order ID for a customer & product that has NOT yet been reviewed.
     */
    public static function findEligibleOrderForReview(int $customerId, int $productId): ?int
    {
        if ($customerId <= 0 || $productId <= 0) {
            return null;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT o.`id`
            FROM `online_orders` o
            INNER JOIN `online_order_items` oi ON oi.`order_id` = o.`id`
            LEFT JOIN `online_product_reviews` r
                   ON r.`order_id` = o.`id`
                  AND r.`online_product_id` = oi.`online_product_id`
                  AND r.`deleted_at` IS NULL
            WHERE o.`customer_id` = :cid
              AND oi.`online_product_id` = :pid
              AND o.`order_status` = 'delivered'
              AND r.`id` IS NULL
            ORDER BY o.`id` DESC
            LIMIT 1
        ");
        $stmt->execute([':cid' => $customerId, ':pid' => $productId]);
        $orderId = $stmt->fetchColumn();
        return $orderId ? (int)$orderId : null;
    }

    /**
     * Check if a customer has ever purchased & received the product (even if already reviewed).
     */
    public static function hasPurchasedProduct(int $customerId, int $productId): bool
    {
        if ($customerId <= 0 || $productId <= 0) {
            return false;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT 1
            FROM `online_orders` o
            INNER JOIN `online_order_items` oi ON oi.`order_id` = o.`id`
            WHERE o.`customer_id` = :cid
              AND oi.`online_product_id` = :pid
              AND o.`order_status` = 'delivered'
            LIMIT 1
        ");
        $stmt->execute([':cid' => $customerId, ':pid' => $productId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Submit a verified-purchaser product review.
     */
    public static function submitReview(int $customerId, int $productId, int $rating, string $title, string $reviewText, ?int $variantId = null): array
    {
        if ($customerId <= 0) {
            return ['success' => false, 'message' => 'You must be signed in to submit a review.'];
        }
        if ($productId <= 0) {
            return ['success' => false, 'message' => 'Invalid product.'];
        }
        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'message' => 'Rating must be between 1 and 5 stars.'];
        }

        $reviewText = trim($reviewText);
        if (mb_strlen($reviewText) < 5) {
            return ['success' => false, 'message' => 'Please write at least 5 characters for your review.'];
        }
        $title = trim($title);

        $eligibleOrderId = self::findEligibleOrderForReview($customerId, $productId);
        if (!$eligibleOrderId) {
            if (self::hasPurchasedProduct($customerId, $productId)) {
                return ['success' => false, 'message' => 'You have already submitted a review for your delivered purchase of this product.'];
            }
            return ['success' => false, 'message' => 'Only verified customers with a delivered purchase of this product can leave a review.'];
        }

        $autoPublish = (string)OnlineContext::getSetting('review_auto_publish', '0') === '1';
        $status = $autoPublish ? 'approved' : 'pending';

        $db = Database::getInstance()->getConnection();
        try {
            $stmt = $db->prepare("
                INSERT INTO `online_product_reviews` (
                    `online_product_id`, `online_variant_id`, `customer_id`, `order_id`,
                    `rating`, `title`, `review_text`, `is_verified_purchase`,
                    `moderation_status`, `created_at`
                ) VALUES (
                    :pid, :vid, :cid, :oid,
                    :rating, :title, :text, 1,
                    :status, NOW()
                )
            ");
            $stmt->execute([
                ':pid'    => $productId,
                ':vid'    => $variantId,
                ':cid'    => $customerId,
                ':oid'    => $eligibleOrderId,
                ':rating' => $rating,
                ':title'  => $title ?: null,
                ':text'   => $reviewText,
                ':status' => $status,
            ]);
            $reviewId = (int)$db->lastInsertId();

            Audit::log('ONLINE_REVIEW_SUBMITTED', 'OnlineProductReview', $reviewId, null, [
                'product_id'        => $productId,
                'customer_id'       => $customerId,
                'order_id'          => $eligibleOrderId,
                'rating'            => $rating,
                'moderation_status' => $status,
            ]);

            return [
                'success'           => true,
                'review_id'         => $reviewId,
                'moderation_status' => $status,
                'message'           => $autoPublish
                    ? 'Thank you! Your verified review has been published.'
                    : 'Thank you! Your verified review has been submitted and is awaiting moderation.',
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Unable to submit review: duplicate or invalid entry.'];
        }
    }

    /**
     * Moderate a review ('approved' or 'rejected'). Rejection requires a reason.
     */
    public static function moderateReview(int $reviewId, string $newStatus, string $reason = '', string $actor = 'Staff'): array
    {
        if (!in_array($newStatus, ['approved', 'rejected', 'pending'], true)) {
            return ['success' => false, 'message' => 'Invalid moderation status.'];
        }

        $reason = trim($reason);
        if ($newStatus === 'rejected' && $reason === '') {
            return ['success' => false, 'message' => 'A rejection reason is required.'];
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `online_product_reviews` WHERE `id` = :id AND `deleted_at` IS NULL LIMIT 1");
        $stmt->execute([':id' => $reviewId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            return ['success' => false, 'message' => 'Review not found.'];
        }

        $db->prepare("
            UPDATE `online_product_reviews`
            SET `moderation_status` = :st, `moderation_reason` = :reason,
                `moderated_by` = :actor, `moderated_at` = NOW(), `updated_at` = NOW()
            WHERE `id` = :id
        ")->execute([
            ':st'     => $newStatus,
            ':reason' => $reason ?: null,
            ':actor'  => $actor,
            ':id'     => $reviewId,
        ]);

        Audit::log('ONLINE_REVIEW_MODERATED', 'OnlineProductReview', $reviewId, [
            'moderation_status' => $existing['moderation_status'],
        ], [
            'moderation_status' => $newStatus,
            'moderation_reason' => $reason,
            'actor'             => $actor,
        ]);

        return ['success' => true, 'message' => "Review #{$reviewId} marked as {$newStatus}."];
    }

    /**
     * Fetch approved reviews and rating summary for a public product page.
     */
    public static function getProductReviews(int $productId, int $limit = 20): array
    {
        $db = Database::getInstance()->getConnection();
        $sumStmt = $db->prepare("
            SELECT COUNT(*) AS `total_reviews`, COALESCE(AVG(`rating`), 0) AS `avg_rating`
            FROM `online_product_reviews`
            WHERE `online_product_id` = :pid AND `moderation_status` = 'approved' AND `deleted_at` IS NULL
        ");
        $sumStmt->execute([':pid' => $productId]);
        $summary = $sumStmt->fetch(PDO::FETCH_ASSOC);

        $limit = max(1, min(100, $limit));
        $stmt = $db->prepare("
            SELECT r.`id`, r.`rating`, r.`title`, r.`review_text`, r.`is_verified_purchase`, r.`created_at`,
                   c.`name` AS `customer_name`
            FROM `online_product_reviews` r
            LEFT JOIN `customers` c ON c.`id` = r.`customer_id`
            WHERE r.`online_product_id` = :pid AND r.`moderation_status` = 'approved' AND r.`deleted_at` IS NULL
            ORDER BY r.`id` DESC
            LIMIT {$limit}
        ");
        $stmt->execute([':pid' => $productId]);
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'total_reviews' => (int)($summary['total_reviews'] ?? 0),
            'avg_rating'    => round((float)($summary['avg_rating'] ?? 0), 1),
            'reviews'       => $reviews,
        ];
    }

    /**
     * Admin moderation queue list with pagination.
     */
    public static function getAdminReviews(array $filters = [], int $page = 1, int $limit = 25): array
    {
        $db = Database::getInstance()->getConnection();
        $where = ["r.`deleted_at` IS NULL"];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = "r.`moderation_status` = :st";
            $params[':st'] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $term = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(p.`name` LIKE :s1 OR c.`name` LIKE :s2 OR r.`title` LIKE :s3 OR r.`review_text` LIKE :s4)";
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }

        $whereSql = implode(' AND ', $where);
        $cntStmt = $db->prepare("
            SELECT COUNT(*)
            FROM `online_product_reviews` r
            LEFT JOIN `online_products` p ON p.`id` = r.`online_product_id`
            LEFT JOIN `customers` c ON c.`id` = r.`customer_id`
            WHERE {$whereSql}
        ");
        $cntStmt->execute($params);
        $total = (int)$cntStmt->fetchColumn();

        $limit = max(1, min(100, $limit));
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;

        $sql = "
            SELECT r.`id`, r.`online_product_id`, r.`customer_id`, r.`order_id`,
                   r.`rating`, r.`title`, r.`review_text`, r.`is_verified_purchase`,
                   r.`moderation_status`, r.`moderation_reason`, r.`moderated_by`, r.`moderated_at`, r.`created_at`,
                   p.`name` AS `product_name`, c.`name` AS `customer_name`, o.`order_number`
            FROM `online_product_reviews` r
            LEFT JOIN `online_products` p ON p.`id` = r.`online_product_id`
            LEFT JOIN `customers` c ON c.`id` = r.`customer_id`
            LEFT JOIN `online_orders` o ON o.`id` = r.`order_id`
            WHERE {$whereSql}
            ORDER BY r.`id` DESC
            LIMIT {$limit} OFFSET {$offset}
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return [
            'reviews' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'   => $total,
            'page'    => $page,
            'limit'   => $limit,
            'pages'   => (int)ceil($total / $limit),
        ];
    }
}
