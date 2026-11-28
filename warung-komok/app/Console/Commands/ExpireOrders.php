<?php

namespace App\Console\Commands;

use App\Services\OrderExpiry;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Cancel unpaid orders that have passed their payment deadline';

    public function handle(OrderExpiry $orderExpiry): int
    {
        $expiredCount = $orderExpiry->expire();

        if ($expiredCount > 0) {
            $this->info("{$expiredCount} pesanan kedaluwarsa dibatalkan.");
        }

        return self::SUCCESS;
    }
}
