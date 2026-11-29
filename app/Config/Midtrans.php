<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Midtrans extends BaseConfig
{
    public bool $isProduction = false;
    public string $merchantId = '';
    public string $serverKey = '';
    public string $clientKey = '';
    public bool $isSanitized = true;
    public bool $is3ds = true;
    public string $notificationUrl = '';

    public function __construct()
    {
        parent::__construct();

        $this->isProduction    = filter_var(env('midtrans.isProduction', false), FILTER_VALIDATE_BOOLEAN);
        $this->merchantId      = (string) env('midtrans.merchantId', '');
        $this->serverKey       = (string) env('midtrans.serverKey', '');
        $this->clientKey       = (string) env('midtrans.clientKey', '');
        $this->isSanitized     = filter_var(env('midtrans.isSanitized', true), FILTER_VALIDATE_BOOLEAN);
        $this->is3ds           = filter_var(env('midtrans.is3ds', true), FILTER_VALIDATE_BOOLEAN);
        $this->notificationUrl = (string) env('midtrans.notificationUrl', '');
    }

    public function getSnapUrl(): string
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function getSnapJsUrl(): string
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public function getApiBaseUrl(): string
    {
        return $this->isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    public function isConfigured(): bool
    {
        return trim($this->serverKey) !== '' && trim($this->clientKey) !== '';
    }
}
