<?php

namespace App\Libraries;

use Config\Midtrans as MidtransConfig;
use Midtrans\Config;

class MidtransService
{
    public function __construct()
    {
        $config = new MidtransConfig();

        Config::$serverKey = $config->serverKey;
        Config::$clientKey = $config->clientKey;
        Config::$isProduction = $config->isProduction;
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }
}
