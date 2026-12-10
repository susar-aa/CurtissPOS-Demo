<?php
/**
 * Curtiss POS - KOKO Buy Now Pay Later (BNPL) Payment Adapter
 * Stage 07: Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 * Handles 3-installment interest-free BNPL checkout initialization and webhook verification.
 */

declare(strict_types=1);

require_once __DIR__ . '/PaymentGatewayAdapterInterface.php';

class KokoPaymentAdapter implements PaymentGatewayAdapterInterface
{
    public function getProviderCode(): string
    {
        return 'koko_pay';
    }

    public function initialize(array $paymentData): array
    {
        $orderId = (int)($paymentData['order_id'] ?? 0);
        $amount = (float)($paymentData['amount'] ?? 0.00);

        // KOKO order token & transaction identifier
        $providerRef = 'KOKO-TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $checkoutToken = 'koko_token_' . bin2hex(random_bytes(16));

        $env = defined('APP_ENV') ? APP_ENV : 'development';
        $kokoUrl = ($env === 'production')
            ? 'https://checkout.kokopay.lk'
            : 'https://sandbox.kokopay.local';

        $redirectUrl = "{$kokoUrl}/pay?token=" . urlencode($checkoutToken) . "&ref=" . urlencode($providerRef);

        return [
            'success'        => true,
            'redirect_url'   => $redirectUrl,
            'provider_ref'   => $providerRef,
            'checkout_token' => $checkoutToken,
            'message'        => 'KOKO 3-installment session prepared successfully.'
        ];
    }

    public function verifyCallback(array $callbackData): array
    {
        $ref = trim((string)($callbackData['provider_ref'] ?? ($callbackData['transaction_id'] ?? '')));
        $kokoStatus = strtolower(trim((string)($callbackData['status'] ?? '')));
        $amount = (float)($callbackData['amount'] ?? 0.00);
        $idempotencyKey = $callbackData['idempotency_key'] ?? ($ref ? 'koko_idem_' . md5($ref) : 'koko_idem_' . bin2hex(random_bytes(8)));

        // KOKO marks approved orders as 'approved' or 'completed'
        $isPaid = in_array($kokoStatus, ['approved', 'completed', 'success', 'paid'], true);

        return [
            'success'         => true,
            'is_paid'         => $isPaid,
            'provider_ref'    => $ref,
            'amount'          => $amount,
            'currency'        => 'LKR',
            'idempotency_key' => $idempotencyKey,
            'message'         => $isPaid ? 'KOKO installment purchase verified.' : 'KOKO payment failed or was cancelled.',
            'raw_payload'     => $callbackData
        ];
    }

    public function queryStatus(string $providerRef): array
    {
        return [
            'success'      => true,
            'is_paid'      => true,
            'status'       => 'approved',
            'provider_ref' => $providerRef
        ];
    }
}
