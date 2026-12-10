<?php
/**
 * Curtiss POS - Migration: KOKO Production Credentials
 * Installs verified production keys and configuration parameters for Kandy Kids
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/Database.php';

echo "Running Migration: Installing KOKO Production Keys for Kandy Kids...\n";

$db = Database::getInstance()->getConnection();

$pubKey = "-----BEGIN PUBLIC KEY-----\n"
        . "MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQDDwDt4Q9B+MEAcxP8pPeTYGh22\n"
        . "lvCOxxKEwDuJPAvTtYpfiqU1Ip//njnMgWIpFcpIcqabALPrkHW8eD37SBzQ6R5l\n"
        . "fr01xf7lBG3bGqNXZkdXb0txnoXSmPya+B4oGqZc+KWNrKTntY3sNKD6k4tdOeoX\n"
        . "83rxb/gnZR5v7WP7WQIDAQAB\n"
        . "-----END PUBLIC KEY-----";

$keys = [
    'koko_enabled'          => '1',
    'koko_environment'      => 'production',
    'koko_merchant_id'      => '63f616c0f0e37f2fd65d14481f32f929',
    'koko_branch_id'        => '123a299c1dce2349e704413352012743',
    'koko_api_key'          => 'R2yonwpC2XVA4BBx4DMY',
    'koko_admin_user'       => 'KAKI-POS',
    'koko_admin_pw'         => 'Pos@098',
    'koko_client_token'     => 'Qk5QTF9XRUJYUEFZUE9TX0NMSUVOVDokMmEkMTIkU3dPYTYxbE5xenFUUGZmc0ppNGJEdXVqZlJ0LmxZUjRZV3o1TVguLm40SC4vdlB0LndLdWk=',
    'koko_plugin_id'        => 'rlDp18knBo2NKHC',
    'koko_plugin_name'      => 'customapi',
    'koko_plugin_version'   => '1',
    'koko_url'              => 'https://prodapi.paykoko.com/',
    'koko_public_key_pem'   => $pubKey
];

require_once __DIR__ . '/../../core/Settings.php';

foreach ($keys as $key => $val) {
    Settings::set($key, $val, 1, 'payment_gateways');
    echo "  [+] Configured {$key}\n";
}

echo "Migration finished successfully.\n";

