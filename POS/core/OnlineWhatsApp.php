<?php
/**
 * Curtiss POS - Provider-Independent WhatsApp Notification Service
 * Stage 10: Public E-Commerce Storefront, CMS/SEO, Verified Reviews & WhatsApp Foundation
 */

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Audit.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/OnlineContext.php';

interface WhatsAppProviderInterface
{
    public function send(string $phone, string $message, ?string $templateId = null, array $vars = []): array;
}

class ConfiguredHttpWhatsAppProvider implements WhatsAppProviderInterface
{
    private string $apiUrl;
    private string $accessToken;
    private string $phoneNumberId;

    public function __construct(string $apiUrl, string $accessToken, string $phoneNumberId = '')
    {
        $this->apiUrl = $apiUrl;
        $this->accessToken = $accessToken;
        $this->phoneNumberId = $phoneNumberId;
    }

    public function send(string $phone, string $message, ?string $templateId = null, array $vars = []): array
    {
        if (!function_exists('curl_init') || $this->apiUrl === '' || $this->accessToken === '') {
            return ['success' => false, 'message' => 'WhatsApp HTTP transport not configured.'];
        }

        $payload = json_encode([
            'messaging_product' => 'whatsapp',
            'to'                => ltrim($phone, '+'),
            'type'              => 'text',
            'text'              => ['body' => $message],
            'phone_number_id'   => $this->phoneNumberId,
            'template_id'       => $templateId,
        ]);

        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->accessToken,
            ],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 8,
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err || $httpCode < 200 || $httpCode >= 300) {
            return ['success' => false, 'message' => $err ?: "HTTP {$httpCode}: " . substr((string)$resp, 0, 180)];
        }

        $decoded = json_decode((string)$resp, true);
        $msgId = $decoded['messages'][0]['id'] ?? ($decoded['message_id'] ?? 'WA-' . time());
        return ['success' => true, 'provider_message_id' => (string)$msgId];
    }
}

class OnlineWhatsApp
{
    private static ?WhatsAppProviderInterface $testProviderOverride = null;

    /**
     * Allow injecting a mock provider during automated CLI tests
     */
    public static function setProviderOverride(?WhatsAppProviderInterface $provider): void
    {
        self::$testProviderOverride = $provider;
    }

    public static function getConfig(): array
    {
        $s = OnlineContext::getAllSettings();
        return [
            'whatsapp_enabled'         => (string)($s['whatsapp_enabled'] ?? '0') === '1',
            'whatsapp_provider'        => (string)($s['whatsapp_provider'] ?? 'meta_cloud_api'),
            'whatsapp_api_url'         => (string)($s['whatsapp_api_url'] ?? ''),
            'whatsapp_phone_number_id' => (string)($s['whatsapp_phone_number_id'] ?? ''),
            'has_access_token'         => !empty($s['whatsapp_access_token']),
            'whatsapp_admin_phones'    => (string)($s['whatsapp_admin_phones'] ?? ''),
        ];
    }

    public static function saveConfig(array $data, string $actor = 'Staff'): array
    {
        $keys = ['whatsapp_enabled', 'whatsapp_provider', 'whatsapp_api_url', 'whatsapp_phone_number_id', 'whatsapp_admin_phones'];
        foreach ($keys as $k) {
            if (isset($data[$k])) {
                OnlineContext::setSetting($k, trim((string)$data[$k]));
            }
        }
        // Only update access token if a new non-empty token is supplied
        if (!empty($data['whatsapp_access_token'])) {
            OnlineContext::setSetting('whatsapp_access_token', trim((string)$data['whatsapp_access_token']));
        }

        Audit::log('ONLINE_WHATSAPP_CONFIG_UPDATED', 'OnlineSettings', 0, null, [
            'whatsapp_enabled'  => $data['whatsapp_enabled'] ?? null,
            'whatsapp_provider' => $data['whatsapp_provider'] ?? null,
            'actor'             => $actor,
        ]);

        return ['success' => true, 'message' => 'WhatsApp API settings saved.'];
    }

    public static function getTemplates(): array
    {
        $db = Database::getInstance()->getConnection();
        return $db->query("SELECT * FROM `online_whatsapp_templates` ORDER BY `recipient_type` ASC, `id` ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function saveTemplate(array $data, string $actor = 'Staff'): array
    {
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Template ID is required.'];
        }
        $body = trim((string)($data['message_body'] ?? ''));
        if ($body === '') {
            return ['success' => false, 'message' => 'Template message body cannot be empty.'];
        }

        $db = Database::getInstance()->getConnection();
        $oldStmt = $db->prepare("SELECT * FROM `online_whatsapp_templates` WHERE `id` = :id LIMIT 1");
        $oldStmt->execute([':id' => $id]);
        $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
        if (!$old) {
            return ['success' => false, 'message' => 'Template not found.'];
        }

        $isActive = isset($data['is_active']) ? ((int)$data['is_active'] ? 1 : 0) : (int)$old['is_active'];
        $providerTplId = trim((string)($data['provider_template_id'] ?? ($old['provider_template_id'] ?? '')));

        $db->prepare("
            UPDATE `online_whatsapp_templates`
            SET `message_body` = :body, `provider_template_id` = :ptid, `is_active` = :act, `updated_at` = NOW()
            WHERE `id` = :id
        ")->execute([
            ':body' => $body,
            ':ptid' => $providerTplId ?: null,
            ':act'  => $isActive,
            ':id'   => $id,
        ]);

        Audit::log('ONLINE_WHATSAPP_TEMPLATE_UPDATED', 'OnlineWhatsAppTemplate', $id, $old, [
            'event_key' => $old['event_key'],
            'is_active' => $isActive,
            'actor'     => $actor,
        ]);

        return ['success' => true, 'message' => "Template '{$old['template_name']}' updated."];
    }

    /**
     * Render template string with variables safely.
     */
    public static function renderTemplate(string $body, array $vars): string
    {
        foreach ($vars as $k => $v) {
            $body = str_replace('{{' . $k . '}}', (string)$v, $body);
        }
        return $body;
    }

    /**
     * Dispatch a notification event safely.
     * NEVER throws or fails core order/payment/fulfillment transactions if unconfigured.
     */
    public static function dispatchEvent(string $eventKey, string $recipientPhone, array $vars = [], ?int $orderId = null, ?int $customerId = null): array
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM `online_whatsapp_templates` WHERE `event_key` = :key LIMIT 1");
            $stmt->execute([':key' => $eventKey]);
            $tpl = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tpl || (int)$tpl['is_active'] !== 1) {
                return ['success' => true, 'status' => 'skipped_inactive_template'];
            }

            $rendered = self::renderTemplate($tpl['message_body'], $vars);
            $recipientType = $tpl['recipient_type'];

            // Check customer opt-in
            if ($recipientType === 'customer' && $customerId && $customerId > 0) {
                $optStmt = $db->prepare("SELECT `whatsapp_opt_in` FROM `customers` WHERE `id` = :cid LIMIT 1");
                $optStmt->execute([':cid' => $customerId]);
                $optIn = $optStmt->fetchColumn();
                if ($optIn !== false && (int)$optIn === 0) {
                    $logId = self::insertLog($eventKey, (int)$tpl['id'], $orderId, $customerId, $recipientPhone, $recipientType, $rendered, 'none', null, 'skipped_opt_out', 'Customer opted out of WhatsApp notifications');
                    return ['success' => true, 'status' => 'skipped_opt_out', 'log_id' => $logId];
                }
            }

            $settings = OnlineContext::getAllSettings();
            $enabled = (string)($settings['whatsapp_enabled'] ?? '0') === '1';
            $providerName = (string)($settings['whatsapp_provider'] ?? 'unconfigured');
            $apiUrl = (string)($settings['whatsapp_api_url'] ?? '');
            $token = (string)($settings['whatsapp_access_token'] ?? '');
            $phoneId = (string)($settings['whatsapp_phone_number_id'] ?? '');

            if (self::$testProviderOverride !== null) {
                $res = self::$testProviderOverride->send($recipientPhone, $rendered, $tpl['provider_template_id'], $vars);
                $status = !empty($res['success']) ? 'sent' : 'failed';
                $logId = self::insertLog($eventKey, (int)$tpl['id'], $orderId, $customerId, $recipientPhone, $recipientType, $rendered, 'mock_provider', $res['provider_message_id'] ?? null, $status, $res['message'] ?? null);
                return ['success' => true, 'status' => $status, 'log_id' => $logId];
            }

            if (!$enabled || $apiUrl === '' || $token === '') {
                $logId = self::insertLog($eventKey, (int)$tpl['id'], $orderId, $customerId, $recipientPhone, $recipientType, $rendered, 'unconfigured', null, 'skipped_unconfigured', 'WhatsApp API provider credentials not configured');
                return ['success' => true, 'status' => 'skipped_unconfigured', 'log_id' => $logId];
            }

            $provider = new ConfiguredHttpWhatsAppProvider($apiUrl, $token, $phoneId);
            $res = $provider->send($recipientPhone, $rendered, $tpl['provider_template_id'], $vars);
            $status = !empty($res['success']) ? 'sent' : 'failed';
            $logId = self::insertLog($eventKey, (int)$tpl['id'], $orderId, $customerId, $recipientPhone, $recipientType, $rendered, $providerName, $res['provider_message_id'] ?? null, $status, $res['message'] ?? null);
            return ['success' => true, 'status' => $status, 'log_id' => $logId];
        } catch (Throwable $e) {
            Logger::error('OnlineWhatsApp dispatch error: ' . $e->getMessage(), $e);
            return ['success' => false, 'status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Dispatch admin alert to all configured admin WhatsApp numbers
     */
    public static function dispatchAdminAlert(string $eventKey, array $vars = [], ?int $orderId = null): void
    {
        $cfg = self::getConfig();
        $rawPhones = trim($cfg['whatsapp_admin_phones']);
        $phones = $rawPhones !== '' ? array_filter(array_map('trim', explode(',', $rawPhones))) : ['admin_unconfigured'];

        foreach ($phones as $phone) {
            self::dispatchEvent($eventKey, $phone, $vars, $orderId, null);
        }
    }

    public static function retryLog(int $logId, string $actor = 'Staff'): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM `online_whatsapp_logs` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $logId]);
        $log = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$log) {
            return ['success' => false, 'message' => 'Notification log entry not found.'];
        }

        $db->prepare("UPDATE `online_whatsapp_logs` SET `retry_count` = `retry_count` + 1 WHERE `id` = :id")->execute([':id' => $logId]);
        Audit::log('ONLINE_WHATSAPP_RETRY', 'OnlineWhatsAppLog', $logId, null, ['event_key' => $log['event_key'], 'actor' => $actor]);

        return self::dispatchEvent($log['event_key'], $log['recipient_phone'], [], $log['order_id'] ? (int)$log['order_id'] : null, $log['customer_id'] ? (int)$log['customer_id'] : null);
    }

    public static function getLogs(array $filters = [], int $page = 1, int $limit = 25): array
    {
        $db = Database::getInstance()->getConnection();
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = "`status` = :st";
            $params[':st'] = $filters['status'];
        }
        if (!empty($filters['event_key'])) {
            $where[] = "`event_key` = :ev";
            $params[':ev'] = $filters['event_key'];
        }

        $whereSql = implode(' AND ', $where);
        $cntStmt = $db->prepare("SELECT COUNT(*) FROM `online_whatsapp_logs` WHERE {$whereSql}");
        $cntStmt->execute($params);
        $total = (int)$cntStmt->fetchColumn();

        $limit = max(1, min(100, $limit));
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;

        $stmt = $db->prepare("
            SELECT * FROM `online_whatsapp_logs`
            WHERE {$whereSql}
            ORDER BY `id` DESC
            LIMIT {$limit} OFFSET {$offset}
        ");
        $stmt->execute($params);

        return [
            'logs'  => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
            'pages' => (int)ceil($total / $limit),
        ];
    }

    private static function insertLog(
        string $eventKey,
        ?int $templateId,
        ?int $orderId,
        ?int $customerId,
        string $phone,
        string $recipientType,
        string $message,
        string $providerName,
        ?string $providerMsgId,
        string $status,
        ?string $errorMsg = null
    ): int {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            INSERT INTO `online_whatsapp_logs` (
                `event_key`, `template_id`, `order_id`, `customer_id`, `recipient_phone`,
                `recipient_type`, `message_rendered`, `provider_name`, `provider_message_id`,
                `status`, `error_message`, `created_at`, `sent_at`
            ) VALUES (
                :ev, :tid, :oid, :cid, :phone,
                :rtype, :msg, :prov, :pmid,
                :st, :err, NOW(), " . ($status === 'sent' ? "NOW()" : "NULL") . "
            )
        ");
        $stmt->execute([
            ':ev'    => $eventKey,
            ':tid'   => $templateId,
            ':oid'   => $orderId,
            ':cid'   => $customerId,
            ':phone' => $phone,
            ':rtype' => $recipientType,
            ':msg'   => $message,
            ':prov'  => $providerName,
            ':pmid'  => $providerMsgId,
            ':st'    => $status,
            ':err'   => $errorMsg ? substr($errorMsg, 0, 250) : null,
        ]);
        return (int)$db->lastInsertId();
    }
}
