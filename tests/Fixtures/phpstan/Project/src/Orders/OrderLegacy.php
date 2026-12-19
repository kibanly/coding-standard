<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderLegacy
{
    /**
     * @return array<mixed>
     */
    public function run(string $payload): array
    {
        global $config;
        debug_print_backtrace();
        exec('ls');
        phpinfo();
        highlight_file(__FILE__);
        $orders  = unserialize($payload);
        $allowed = unserialize($payload, ['allowed_classes' => false]);
        $at      = new \DateTime();
        $pin     = mt_rand(1000, 9999);
        error_log('legacy run');

        return [$config, $_GET['id'] ?? null, $orders, $allowed, $at, $pin];
    }
}
