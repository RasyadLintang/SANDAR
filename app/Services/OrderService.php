<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Order;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Tandai pesanan lunas: status Dibayar, beri nomor antrean + kode verifikasi.
     * Idempotent: kalau webhook terkirim berulang, panggilan kedua diabaikan (return false).
     */
    public function markPaid(Order $order): bool
    {
        // Lock supaya dua pembayaran bersamaan tidak mendapat nomor antrean yang sama
        return Cache::lock('sandar-queue-number', 10)->block(5, function () use ($order) {
            return DB::transaction(function () use ($order) {
                $fresh = Order::lockForUpdate()->find($order->id);

                if (!$fresh || $fresh->status !== Order::MENUNGGU) {
                    return false;
                }

                $urutan = Order::whereNotNull('queue_number')
                    ->whereDate('paid_at', today())
                    ->count() + 1;

                $fresh->update([
                    'status' => Order::DIPROSES,
                    'cash_amount' => 0,
                    'qris_amount' => $fresh->total_price,
                    'paid_at' => now(),
                    'queue_number' => 'SDR-' . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT),
                    'verification_code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                ]);

                $this->notify($fresh, 'Pembayaran berhasil', "Kode verifikasi pengambilan: {$fresh->verification_code}. Antrean {$fresh->queue_number}.");

                return true;
            });
        });
    }

    /** Batalkan pesanan dan kembalikan stok menu. */
    public function cancel(Order $order, string $alasan): bool
    {
        return DB::transaction(function () use ($order, $alasan) {
            $fresh = Order::lockForUpdate()->with('items')->find($order->id);

            if (!$fresh || in_array($fresh->status, [Order::DIAMBIL, Order::DIBATALKAN], true)) {
                return false;
            }

            foreach ($fresh->items as $item) {
                $menu = Menu::lockForUpdate()->find($item->menu_id);
                if (!$menu) {
                    continue;
                }
                $stokAwal = $menu->stock;
                $menu->increment('stock', $item->quantity);
                if ($stokAwal <= 0) {
                    $menu->update(['is_available' => true]); // tadinya otomatis habis, sekarang tersedia lagi
                }
            }

            $fresh->update(['status' => Order::DIBATALKAN]);
            $this->notify($fresh, 'Pesanan dibatalkan', $alasan);

            return true;
        });
    }
    /** Pengganti scheduler di Railway: batalkan pesanan kedaluwarsa, paling sering 1x/menit. */
    public function sweepExpired(): void
    {
        if (!Cache::add('sandar-sweep-expired', 1, 60)) {
            return;
        }

        $batas = now()->subMinutes(config('sandar.payment_timeout_minutes'));

        Order::where('status', Order::MENUNGGU)
            ->whereRaw('COALESCE(accepted_at, created_at) <= ?', [$batas])
            ->get()
            ->each(fn ($o) => $this->cancel($o, 'Batas waktu pembayaran habis.'));
    }
    
    public function notify(Order $order, string $title, string $body): void
    {
        // Tempat untuk FCM: kirim push di sini bila Firebase sudah disiapkan.
        UserNotification::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'title' => $title,
            'body' => $body,
        ]);
    }
}