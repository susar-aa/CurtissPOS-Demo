<?php
/**
 * Curtiss POS - Payment Gateway Adapter Interface
 * Stage 07: Payment Foundation: COD, Bank Proofs, Gateway Abstraction & KOKO Structure
 */

declare(strict_types=1);

interface PaymentGatewayAdapterInterface
{
    /**
     * Get unique provider identifier code
     */
    public function getProviderCode(): string;

    /**
     * Initialize payment attempt / session
     * Returns:
     * [
     *   'success'          => bool,
     *   'redirect_url'     => ?string,
     *   'provider_ref'     => ?string,
     *   'checkout_token'   => ?string,
     *   'message'          => string
     * ]
     */
    public function initialize(array $paymentData): array;

    /**
     * Process / verify webhook or redirect callback payload
     * Returns:
     * [
     *   'success'          => bool,
     *   'is_paid'          => bool,
     *   'provider_ref'     => string,
     *   'amount'           => float,
     *   'currency'         => string,
     *   'idempotency_key'  => string,
     *   'message'          => string,
     *   'raw_payload'      => array
     * ]
     */
    public function verifyCallback(array $callbackData): array;

    /**
     * Server-to-server status inquiry
     */
    public function queryStatus(string $providerRef): array;
}
