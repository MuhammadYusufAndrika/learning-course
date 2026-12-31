<?php

namespace App\Modules\Payment\Contracts;

/** Tidak ada method di sini yang boleh dipanggil di dalam transaksi database. */
interface PaymentGateway
{
    /** Disimpan di kolom `provider`. */
    public function code(): string;

    public function isConfigured(): bool;

    /**
     * Membuat halaman pembayaran.
     *
     * @return string alamat yang dibuka pengguna
     *
     * @throws GatewayFailure
     */
    public function createCheckout(CheckoutRequest $request): string;

    /** @param array<string, mixed> $payload */
    public function verifyWebhook(array $payload): bool;

    /**
     * @return GatewayStatus|null null jika gateway belum mengenal tagihan ini, misalnya karena
     *                            pengguna belum memilih cara bayar
     *
     * @throws GatewayFailure
     */
    public function fetchStatus(string $orderId): ?GatewayStatus;

    /** Virtual Account, misalnya, hanya bisa dikembalikan lewat transfer manual. */
    public function canRefund(?string $method): bool;

    /**
     * Permintaan dengan `$refundKey` yang sama tidak mengembalikan uang dua kali.
     *
     * @throws GatewayFailure
     */
    public function refund(string $orderId, string $refundKey, int $amount, string $reason): void;
}
