<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    /** UC-08: daftar akun penjual */
    public function sellers()
    {
        $sellers = User::where('role', 'seller')
            ->withCount('menus')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'is_active', 'created_at']);

        return response()->json(['sellers' => $sellers]);
    }

    public function storeSeller(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $seller = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'seller',
            'is_active' => true,
        ]);

        return response()->json(['message' => 'Akun penjual dibuat', 'seller' => $seller], 201);
    }

    public function updateSeller(Request $request, User $user)
    {
        if ($user->role !== 'seller') {
            return response()->json(['message' => 'Akun ini bukan penjual'], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'is_active' => 'sometimes|boolean',
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        // Akun yang dinonaktifkan langsung dikeluarkan dari semua perangkat
        if (array_key_exists('is_active', $validated) && !$validated['is_active']) {
            $user->tokens()->delete();
        }

        return response()->json(['message' => 'Akun penjual diperbarui', 'seller' => $user]);
    }

    public function destroySeller(User $user)
    {
        if ($user->role !== 'seller') {
            return response()->json(['message' => 'Akun ini bukan penjual'], 404);
        }

        $punyaRiwayat = OrderItem::whereHas('menu', fn ($q) => $q->where('seller_id', $user->id))->exists();
        if ($punyaRiwayat) {
            return response()->json([
                'message' => 'Penjual ini punya riwayat pesanan, tidak bisa dihapus. Nonaktifkan saja.',
            ], 409);
        }

        $user->delete();

        return response()->json(['message' => 'Akun penjual dihapus']);
    }

    /** UC-09: laporan penjualan bulanan. GET /admin/reports/sales?month=2026-12 */
    public function salesReport(Request $request)
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);

        $awal = Carbon::createFromFormat('Y-m-d', ($request->query('month') ?: now()->format('Y-m')) . '-01')->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $orders = Order::with('items.menu')
            ->whereBetween('paid_at', [$awal, $akhir])
            ->where('status', '!=', Order::DIBATALKAN)
            ->get();

        $perMenu = [];
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $nama = $item->menu?->name ?? 'Menu dihapus';
                $perMenu[$nama]['name'] = $nama;
                $perMenu[$nama]['quantity'] = ($perMenu[$nama]['quantity'] ?? 0) + $item->quantity;
                $perMenu[$nama]['revenue'] = ($perMenu[$nama]['revenue'] ?? 0) + $item->price * $item->quantity;
            }
        }

        $perHari = $orders
            ->groupBy(fn ($o) => $o->paid_at->format('Y-m-d'))
            ->map(fn ($grup, $tanggal) => [
                'date' => $tanggal,
                'orders' => $grup->count(),
                'revenue' => $grup->sum('total_price'),
            ])
            ->sortKeys()
            ->values();

        return response()->json([
            'month' => $awal->format('Y-m'),
            'total_orders' => $orders->count(),
            'total_revenue' => $orders->sum('total_price'),
            'per_menu' => collect($perMenu)->sortByDesc('quantity')->values(),
            'per_day' => $perHari,
        ]);
    }
}