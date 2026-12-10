<?php
/**
 * Curtiss POS - Customer Profile & Addresses API
 * Stage 05: Customer Identity, Phone OTP Authentication & Customer Profiles
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth_helper.php';

// Authenticate customer session
$customer = WebAuth::getCustomer();
if (!$customer) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please sign in.']);
    exit();
}

$customerId = (int)$customer['id'];

// Enforce POST method for mutations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $action = $data['action'] ?? '';
    $csrfToken = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (!WebAuth::verifyCsrfToken($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired CSRF token. Please refresh.']);
        exit();
    }

    switch ($action) {
        case 'update_profile':
            $res = OnlineCustomerProfile::updateProfile($customerId, [
                'name'     => $data['name'] ?? '',
                'email'    => $data['email'] ?? '',
                'whatsapp' => $data['whatsapp'] ?? ''
            ]);
            echo json_encode($res);
            break;

        case 'save_address':
            $res = OnlineCustomerProfile::saveAddress($customerId, [
                'id'                    => !empty($data['address_id']) ? (int)$data['address_id'] : null,
                'label'                 => $data['label'] ?? 'Home',
                'recipient_name'        => $data['recipient_name'] ?? '',
                'recipient_phone'       => $data['recipient_phone'] ?? '',
                'address_line1'         => $data['address_line1'] ?? '',
                'address_line2'         => $data['address_line2'] ?? '',
                'city'                  => $data['city'] ?? '',
                'district'              => $data['district'] ?? '',
                'postal_code'           => $data['postal_code'] ?? '',
                'is_default'            => !empty($data['is_default']) ? 1 : 0,
                'delivery_instructions' => $data['delivery_instructions'] ?? ''
            ]);
            echo json_encode($res);
            break;

        case 'delete_address':
            $addressId = (int)($data['address_id'] ?? 0);
            $res = OnlineCustomerProfile::deleteAddress($customerId, $addressId);
            echo json_encode($res);
            break;

        case 'set_default_address':
            $addressId = (int)($data['address_id'] ?? 0);
            $res = OnlineCustomerProfile::setDefaultAddress($customerId, $addressId);
            echo json_encode($res);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
            break;
    }
    exit();
}

// GET queries
$action = $_GET['action'] ?? 'get_profile';

switch ($action) {
    case 'get_profile':
        $profile = OnlineCustomerProfile::getProfile($customerId);
        echo json_encode(['success' => true, 'profile' => $profile]);
        break;

    case 'get_addresses':
        $addresses = OnlineCustomerProfile::getAddresses($customerId);
        echo json_encode(['success' => true, 'addresses' => $addresses]);
        break;

    case 'get_online_orders':
        $page = max(1, (int)($_GET['page'] ?? 1));
        $res = OnlineCustomerProfile::getCustomerOnlineOrders($customerId, $page, 20);
        echo json_encode(['success' => true, 'data' => $res]);
        break;

    case 'get_pos_invoices':
        $page = max(1, (int)($_GET['page'] ?? 1));
        $res = OnlineCustomerProfile::getCustomerPOSInvoices($customerId, $page, 20);
        echo json_encode(['success' => true, 'data' => $res]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action requested.']);
        break;
}
