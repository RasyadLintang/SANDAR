<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    /** KF-03, KF-05: buat pre-order. Stok tidak cukup -> 409 Conflict. */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pickup_time' => 'required|date_format:H:i',
            'payment_method' => 'required|in:' . implode(',', Order::METODE_BAYAR),
            'note' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.addon_ids' => 'nullable|array',
            'items.*.addon_ids.*' => 'integer|exists:addons,id',
        ]);

        // Satu pesanan hanya boleh berisi menu dari satu kantin (kayak GrabFood)
        $idKantin = Menu::whereIn('id', collect($validated['items'])->pluck('menu_id'))->pluck('seller_id')->unique();
        if ($idKantin->count() > 1) {
            return response()->json([
                'message' => 'Satu pesanan hanya untuk satu kantin. Pisahkan pesanan per kantin.',
            ], 422);
        }

        // Jam operasional diatur masing-masing penjual (default 07:00-18:00, pesanan terakhir 17:30)
        $penjual = \App\Models\User::find($idKantin->first());
        $buka = $penjual->open_time ?: config('sandar.open_time');
        $tutup = $penjual->close_time ?: config('sandar.close_time');
        $terakhir = $penjual->last_order_time ?: config('sandar.last_order_time');
        $sekarang = now(config('sandar.timezone'))->format('H:i');
        if ($penjual->is_open === false) {
            return response()->json(['message' => "Kantin {$penjual->name} sedang tutup."], 422);
        }
        if ($sekarang < $buka) {
            return response()->json(['message' => "Kantin {$penjual->name} belum buka. Jam kerja {$buka}-{$tutup} WIB."], 422);
        }
        if ($sekarang > $terakhir) {
            return response()->json(['message' => "Pemesanan ditutup. Pesanan terakhir jam {$terakhir} WIB."], 422);
        }
        if ($validated['pickup_time'] < $buka || $validated['pickup_time'] > $tutup) {
            return response()->json(['message' => "Jam pengambilan harus antara {$buka} dan {$tutup} WIB."], 422);
        }

        try {
            $order = DB::transaction(function () use ($request, $validated) {
                $totalPrice = 0;
                $preparedItems = [];

                foreach ($validated['items'] as $item) {
                    $menu = Menu::lockForUpdate()->findOrFail($item['menu_id']);

                    if (!$menu->is_available || $menu->stock < $item['quantity']) {
                        throw new \DomainException("Stok menu '{$menu->name}' tidak mencukupi.");
                    }

                    // [ADDON] hanya add-on milik menu ini yang boleh dipilih
                    $addonIds = array_values(array_unique($item['addon_ids'] ?? []));
                    $addons = !empty($addonIds)
                        ? Addon::whereIn('id', $addonIds)
                            ->where('menu_id', $menu->id)
                            ->where('is_available', true)
                            ->get()
                        : collect();

                    if ($addons->count() !== count($addonIds)) {
                        throw new \Exception("Add-on tidak valid untuk menu '{$menu->name}'.");
                    }

                    $addonsPrice = $addons->sum('price');
                    $unitPrice = $menu->price + $addonsPrice;
                    $totalPrice += $unitPrice * $item['quantity'];

                    $menu->decrement('stock', $item['quantity']);
                    if ($menu->stock <= 0) {
                        $menu->update(['is_available' => false]);
                    }

                    $preparedItems[] = [
                        'menu_id' => $menu->id,
                        'quantity' => $item['quantity'],
                        'price' => $unitPrice,
                        'addons' => $addons->map(fn ($a) => [
                            'id' => $a->id,
                            'name' => $a->name,
                            'price' => $a->price,
                        ])->values()->toArray(),
                    ];
                }

                // Nomor antrean baru diberikan setelah pembayaran lunas (lihat OrderService::markPaid)
                $order = Order::create([
                    'user_id' => $request->user()->id,
                    'pickup_time' => $validated['pickup_time'],
                    'total_price' => $totalPrice,
                    'status' => Order::KONFIRMASI,
                    'note' => $validated['note'] ?? null,
                    'payment_method' => $validated['payment_method'],
                ]);

                foreach ($preparedItems as $itemData) {
                    $itemData['order_id'] = $order->id;
                    OrderItem::create($itemData);
                }

                return $order->load('items.menu');
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'message' => 'Pesanan dikirim ke penjual. Tunggu konfirmasi.',
            'order' => $order,
        ], 201);
    }

    /** KF-04: buat transaksi ke payment gateway, kembalikan instruksi bayar. */
    public function payment(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        if ($order->status !== Order::MENUNGGU) {
            return response()->json(['message' => 'Pesanan sudah dibayar atau dibatalkan'], 422);
        }

        $batas = ($order->accepted_at ?? $order->created_at)->copy()->addMinutes(config('sandar.payment_timeout_minutes'));
        if ($batas->isPast()) {
            $this->orders->cancel($order, 'Batas waktu pembayaran habis.');

            return response()->json(['message' => 'Batas waktu pembayaran sudah habis, pesanan dibatalkan'], 422);
        }

        if (!$order->payment_reference) {
            $order->update(['payment_reference' => 'PAY-' . $order->id . '-' . strtoupper(bin2hex(random_bytes(4)))]);
        }

        return response()->json([
            'message' => 'Transaksi pembayaran dibuat',
            'payment' => [
                'reference' => $order->payment_reference,
                'method' => $order->payment_method,
                'amount' => $order->total_price,
                'expires_at' => $batas->toIso8601String(),
                // Di produksi ini diisi oleh payment gateway (string QRIS / nomor VA / deep link e-wallet)
                'instruction' => $order->payment_method === 'QRIS'
                    ? 'Scan QRIS dengan aplikasi e-wallet atau mobile banking kamu.'
                    : 'Selesaikan pembayaran lewat ' . $order->payment_method . '.',
                'simulation' => (bool) config('sandar.payment_simulation'),
            ],
        ]);
    }

    /** Hanya untuk demo: meniru payment gateway yang membayar lalu memanggil webhook. */
    public function simulatePayment(Request $request, Order $order)
    {
        if (!config('sandar.payment_simulation')) {
            return response()->json(['message' => 'Simulasi pembayaran dimatikan'], 403);
        }

        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        if (!$order->payment_reference) {
            return response()->json(['message' => 'Buat transaksi pembayaran dulu'], 422);
        }

        $this->orders->markPaid($order);

        return response()->json([
            'message' => 'Pembayaran berhasil',
            'order' => $order->fresh()->load('items.menu'),
        ]);
    }

    /** KF-04: endpoint yang dipanggil payment gateway. Idempoten. */
    public function webhook(Request $request)
    {
        $token = (string) config('sandar.webhook_token');
        if ($token === '' || !hash_equals($token, (string) $request->header('X-Callback-Token'))) {
            return response()->json(['message' => 'Token callback tidak valid'], 401);
        }

        $validated = $request->validate([
            'reference' => 'required|string',
            'status' => 'required|in:PAID,FAILED,EXPIRED',
        ]);

        $order = Order::where('payment_reference', $validated['reference'])->first();
        if (!$order) {
            return response()->json(['message' => 'Transaksi tidak ditemukan'], 404);
        }

        if ($validated['status'] === 'PAID') {
            $baru = $this->orders->markPaid($order);

            return response()->json([
                'message' => $baru ? 'Pembayaran diproses' : 'Webhook duplikat diabaikan',
            ]);
        }

        if ($order->status === Order::MENUNGGU) {
            $this->orders->cancel($order, 'Pembayaran gagal atau kedaluwarsa.');
        }

        return response()->json(['message' => 'Status pembayaran dicatat']);
    }

    /** Penjual mengonfirmasi pembayaran: status Dibayar + nomor antrean + kode verifikasi. */
    public function confirmPayment(Request $request, Order $order)
    {
        $user = $request->user();

        $milikSaya = $order->items()->whereHas('menu', fn ($q) => $q->where('seller_id', $user->id))->exists();
        if (!$milikSaya) {
            return response()->json(['message' => 'Pesanan ini bukan milik kantin Anda'], 403);
        }

        $tunai = 0;
        if ($order->payment_method === 'Gabungan') {
            $v = $request->validate(['cash_amount' => 'required|integer|min:1|lt:' . (int) $order->total_price]);
            $tunai = (int) $v['cash_amount'];
        }
        if ($order->status === Order::MENUNGGU) {
            $total = (int) $order->total_price;
            $tunaiFix = match ($order->payment_method) { 'Cash' => $total, 'QRIS' => 0, default => $tunai };
            $order->update(['cash_amount' => $tunaiFix, 'qris_amount' => $total - $tunaiFix]);
        }

        if (!$this->orders->markPaid($order)) {
            return response()->json(['message' => 'Pesanan sudah dibayar atau dibatalkan'], 422);
        }

        return response()->json([
            'message' => 'Pembayaran dikonfirmasi',
            'order' => $order->fresh()->load('items.menu'),
        ]);
    }

    /** KF-07 (sisi pembeli): status & riwayat pesanan. */
    public function myOrders(Request $request)
    {
        $this->orders->sweepExpired();

        $orders = Order::with('items.menu')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json(['orders' => $orders]);
    }

/** KF-07: dashboard pesanan terbayar, urut nomor antrean (yang lebih dulu bayar di atas). */
    public function sellerOrders(Request $request)
    {
        $this->orders->sweepExpired();

        $query = Order::with(['items.menu', 'user:id,name'])
            ->whereIn('status', Order::AKTIF)
            ->orderBy('paid_at')
            ->orderBy('id');

        if ($request->user()->role === 'seller') {
            $query->whereHas('items.menu', fn ($q) => $q->where('seller_id', $request->user()->id));
        }

        return response()->json(['orders' => $query->get()]);
    }

    /** KF-07, KF-08, KF-09: ubah status. 403 bukan penjual, 404 tidak ada, 422 urutan salah. */
    public function sellerHistory(Request $request)
    {
        $uid = $request->user()->id;
        $base = fn () => Order::whereHas('items.menu', fn ($m) => $m->where('seller_id', $uid))
            ->where('status', Order::DIAMBIL);
        $ringkas = fn ($q) => [
            'orders' => $q->count(),
            'revenue' => (int) $q->sum('total_price'),
            'cash' => (int) $q->sum('cash_amount'),
            'qris' => (int) $q->sum('qris_amount'),
        ];

        return response()->json([
            'today' => $ringkas($base()->whereBetween('updated_at', [now()->startOfDay(), now()->endOfDay()])),
            'month' => $ringkas($base()->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])),
            'total' => $ringkas($base()),
            'orders' => $base()->with(['items.menu', 'user:id,name'])->orderByDesc('updated_at')->limit(100)->get(),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', [
                Order::MENUNGGU, Order::DITERIMA, Order::DIPROSES, Order::SIAP, Order::DIAMBIL, Order::DIBATALKAN,
            ]),
            'verification_code' => 'nullable|string|size:6',
            'cash_amount' => 'nullable|integer|min:1',
            'qris_amount' => 'nullable|integer|min:1',
        ]);

        $user = $request->user();

        if ($user->role === 'seller') {
            $milikSaya = $order->items()->whereHas('menu', fn ($q) => $q->where('seller_id', $user->id))->exists();
            if (!$milikSaya) {
                return response()->json(['message' => 'Pesanan ini bukan milik kantin Anda'], 403);
            }
        }

        $baru = $validated['status'];
        $boleh = Order::TRANSISI[$order->status] ?? [];

        if (!in_array($baru, $boleh, true)) {
            return response()->json([
                'message' => "Status tidak bisa diubah dari '{$order->status}' ke '{$baru}'",
            ], 422);
        }

        if ($baru === Order::DIAMBIL && $user->role !== 'admin'
            && ($validated['verification_code'] ?? null) !== $order->verification_code) {
            return response()->json(['message' => 'Kode verifikasi 6 digit tidak valid'], 422);
        }

        if ($baru === Order::DIAMBIL) {
            $total = (int) $order->total_price;
            $m = $order->payment_method;
            if ($m === 'Gabungan') {
                $tunai = (int) ($validated['cash_amount'] ?? 0);
                $qr = (int) ($validated['qris_amount'] ?? 0);
                if ($tunai < 1 || $qr < 1 || $tunai + $qr !== $total) {
                    return response()->json(['message' => 'Nominal tunai + QRIS harus sama dengan total, keduanya lebih dari 0.'], 422);
                }
            } else {
                $tunai = $m === 'Cash' ? $total : 0;
            }
            $order->update(['cash_amount' => $tunai, 'qris_amount' => $m === 'Gabungan' ? $qr : $total - $tunai]);
        }

        if ($baru === Order::DIBATALKAN) {
            $this->orders->cancel($order, 'Pesanan ditolak oleh penjual.');
        } else {
            $order->update(['status' => $baru] + ($baru === Order::MENUNGGU ? ['accepted_at' => now()] : []));
            if ($baru === Order::MENUNGGU) {
                $this->orders->notify($order, 'Pesanan diterima penjual', 'Silakan bayar via QRIS dalam ' . config('sandar.payment_timeout_minutes') . ' menit.');
            }

            if ($baru === Order::SIAP) {
                $this->orders->notify($order, 'Pesanan siap diambil', "Pesanan {$order->queue_number} sudah siap diambil.");
            }
        }

        return response()->json([
            'message' => 'Status pesanan diperbarui',
            'order' => $order->fresh()->load('items.menu'),
        ]);
    }
}
