<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Midtrans extends BaseConfig
{
    public string $serverKey;
    public string $clientKey;
    public string $signatureKey;
    public bool $isProduction;

    public function __construct()
    {
        parent::__construct();

        $this->serverKey = (string) env('MIDTRANS_SERVER_KEY', '');
        $this->clientKey = (string) env('MIDTRANS_CLIENT_KEY', '');
        $this->signatureKey = (string) env('MIDTRANS_SIGNATURE_KEY', '');
        $this->isProduction = (bool) env('MIDTRANS_IS_PRODUCTION', false);

        log_message('info', 'Midtrans Config Loaded: ' . json_encode([
            'server_key' => !empty($this->serverKey),
            'client_key' => !empty($this->clientKey),
            'production' => $this->isProduction,
        ]));
    }
}
