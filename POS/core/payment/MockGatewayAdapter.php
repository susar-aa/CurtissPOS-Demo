<?php
/**
 * Curtiss POS - Mock Payment Gateway Adapter
 * Stage 07: Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 * Used for development simulation and automated test suites.
 */

declare(strict_types=1);

require_once __DIR__ . '/PaymentGatewayAdapterInterface.php';

class MockGatewayAdapter implements PaymentGatewayAdapterInterface
{
    public function getProviderCode(): string
    {
        return 'mock_gateway';
    }

    public function initialize(array $paymentData): array
    {
        $orderId = (int)($paymentData['order_id'] ?? 0);
        $amount = (float)($paymentData['amount'] ?? 0.00);
        $ref = 'MOCK-TXN-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));

        return [
            'success'        => true,
            'redirect_url'   => 'https://sandbox.payment.local/checkout?ref=' . urlencode($ref),
            'provider_ref'   => $ref,
            'checkout_token' => bin2hex(random_bytes(16)),
            'message'        => 'Mock payment session initialized successfully.'
        ];
    }

    public function verifyCallback(array $callbackData): array
    {
        $ref = trim((string)($callbackData['provider_ref'] ?? ''));
        $status = strtolower(trim((string)($callbackData['status'] ?? 'success')));
        $amount = (float)($callbackData['amount'] ?? 0.00);
        $idempotencyKey = $callbackData['idempotency_key'] ?? ($ref ? 'mock_idem_' . md5($ref) : 'mock_idem_' . bin2hex(random_bytes(8)));

        $isPaid = ($status === 'success' || $status === 'paid' || $status === 'completed');

        return [
            'success'         => true,
            'is_paid'         => $isPaid,
            'provider_ref'    => $ref,
            'amount'          => $amount,
            'currency'        => 'LKR',
            'idempotency_key' => $idempotencyKey,
            'message'         => $isPaid ? 'Payment verified successfully.' : 'Payment failed or declined.',
            'raw_payload'     => $callbackData
        ];
    }

    public function queryStatus(string $providerRef): array
    {
        return [
            'success'      => true,
            'is_paid'      => true,
            'status'       => 'paid',
            'provider_ref' => $providerRef,
            'amount'       => 0.00
        ];
    }
}
