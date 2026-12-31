<?php

namespace App\Modules\Payment\Contracts;

/** Menanyakan pembelian langsung ke store. Data dari aplikasi tidak pernah dipercaya begitu saja. */
interface StoreVerifier
{
    public function store(): string;

    public function isConfigured(): bool;

    /**
     * @return StorePurchase|null null jika store tidak mengenal token ini
     *
     * @throws GatewayFailure
     */
    public function find(string $token): ?StorePurchase;

    /**
     * Memberi tahu store bahwa paketnya sudah diberikan. Tanpa ini uangnya dikembalikan setelah tiga hari.
     *
     * @throws GatewayFailure
     */
    public function acknowledge(string $token, string $productId): void;
}
