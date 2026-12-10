<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Console\Command;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Batalkan pesanan yang belum dibayar melewati batas waktu dan kembalikan stoknya';

    public function handle(OrderService $orders): int
    {
        $batas = now()->subMinutes(config('sandar.payment_timeout_minutes'));

        $kedaluwarsa = Order::where('status', Order::MENUNGGU)
            ->whereRaw('COALESCE(accepted_at, created_at) <= ?', [$batas])
            ->get();

        $jumlah = 0;
        foreach ($kedaluwarsa as $order) {
            if ($orders->cancel($order, 'Batas waktu pembayaran habis.')) {
                $jumlah++;
            }
        }

        $this->info("{$jumlah} pesanan kedaluwarsa dibatalkan.");

        return self::SUCCESS;
    }
}