<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pickup_time' => 'required|string|max:50',
            'payment_method' => 'required|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.addon_ids' => 'nullable|array',
            'items.*.addon_ids.*' => 'integer|exists:addons,id',
        ]);

        try {
            $order = DB::transaction(function () use ($request, $validated) {
                $totalPrice = 0;
                $preparedItems = [];

                foreach ($validated['items'] as $item) {
                    $menu = Menu::lockForUpdate()->findOrFail($item['menu_id']);

                    if (!$menu->is_available || $menu->stock < $item['quantity']) {
                        throw new \Exception("Stok menu '{$menu->name}' tidak mencukupi.");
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

                $todayCount = Order::whereDate('created_at', today())->count() + 1;
                $queueNumber = 'SDR-' . str_pad((string) $todayCount, 3, '0', STR_PAD_LEFT);

                $order = Order::create([
                    'user_id' => $request->user()->id,
                    'queue_number' => $queueNumber,
                    'pickup_time' => $validated['pickup_time'],
                    'total_price' => $totalPrice,
                    'status' => 'Menunggu Pembayaran',
                    'payment_method' => $validated['payment_method'],
                ]);

                foreach ($preparedItems as $itemData) {
                    $itemData['order_id'] = $order->id;
                    OrderItem::create($itemData);
                }

                return $order->load('items.menu');
            });

            return response()->json([
                'message' => 'Pesanan berhasil dibuat',
                'order' => $order,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function pay(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        if ($order->status !== 'Menunggu Pembayaran') {
            return response()->json(['message' => 'Pesanan sudah dibayar atau dibatalkan'], 422);
        }

        $verificationCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $order->update([
            'status' => 'Diproses',
            'paid_at' => now(),
            'verification_code' => $verificationCode,
        ]);

        return response()->json([
            'message' => 'Simulasi pembayaran berhasil',
            'order' => $order->load('items.menu'),
        ]);
    }

    public function myOrders(Request $request)
    {
        $orders = Order::with('items.menu')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'orders' => $orders,
        ]);
    }

    public function sellerOrders(Request $request)
    {
        $query = Order::with(['items.menu', 'user:id,name'])->latest();

        if ($request->user()->role === 'seller') {
            $sellerId = $request->user()->id;
            $query->whereHas('items.menu', fn ($q) => $q->where('seller_id', $sellerId));
        }

        return response()->json([
            'orders' => $query->get(),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:Menunggu Pembayaran,Diproses,Siap Diambil,Selesai,Dibatalkan',
            'verification_code' => 'nullable|string|size:6',
        ]);

        if ($validated['status'] === 'Selesai' && $request->user()->role !== 'admin') {
            if (($validated['verification_code'] ?? null) !== $order->verification_code) {
                return response()->json([
                    'message' => 'Kode verifikasi 6 digit tidak valid',
                ], 422);
            }
        }

        $order->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'message' => 'Status pesanan diperbarui',
            'order' => $order->load('items.menu'),
        ]);
    }
}