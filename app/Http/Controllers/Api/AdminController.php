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
    /** Seller milik admin yang sedang login, atau 404 jika bukan miliknya. */
    private function ownSeller(Request $request, User $user): ?User
    {
        return ($user->role === 'seller' && $user->admin_id === $request->user()->id) ? $user : null;
    }

    public function sellers(Request $request)
    {
        $sellers = User::where('role', 'seller')
            ->where('admin_id', $request->user()->id)
            ->withCount('menus')->orderBy('name')
            ->get(['id', 'name', 'email', 'is_active', 'created_at']);

        return response()->json(['sellers' => $sellers]);
    }

    public function storeSeller(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $seller = User::create($v + [
            'role' => 'seller',
            'is_active' => true,
            'admin_id' => $request->user()->id,
        ]);

        return response()->json(['message' => 'Akun penjual dibuat', 'seller' => $seller], 201);
    }

    public function updateSeller(Request $request, User $user)
    {
        if (!$this->ownSeller($request, $user)) {
            return response()->json(['message' => 'Penjual tidak ditemukan'], 404);
        }

        $v = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'is_active' => 'sometimes|boolean',
        ]);
        if (empty($v['password'])) unset($v['password']);

        $user->update($v);
        if (array_key_exists('is_active', $v) && !$v['is_active']) $user->tokens()->delete();

        return response()->json(['message' => 'Akun penjual diperbarui', 'seller' => $user]);
    }

    public function destroySeller(Request $request, User $user)
    {
        if (!$this->ownSeller($request, $user)) {
            return response()->json(['message' => 'Penjual tidak ditemukan'], 404);
        }
        if (OrderItem::whereHas('menu', fn ($q) => $q->where('seller_id', $user->id))->exists()) {
            return response()->json(['message' => 'Penjual ini punya riwayat pesanan, tidak bisa dihapus. Nonaktifkan saja.'], 409);
        }
        $user->delete();
        return response()->json(['message' => 'Akun penjual dihapus']);
    }

    /** GET /admin/reports/sales?month=2026-12 (hanya seller milik admin ini) */
    public function salesReport(Request $request)
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $awal = Carbon::createFromFormat('Y-m-d', ($request->query('month') ?: now()->format('Y-m')) . '-01')->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();
        $ids = User::where('role', 'seller')->where('admin_id', $request->user()->id)->pluck('id');
        $milik = fn ($m) => $m->whereIn('seller_id', $ids);

        $orders = Order::with(['items' => fn ($q) => $q->whereHas('menu', $milik), 'items.menu'])
            ->whereHas('items.menu', $milik)
            ->whereBetween('paid_at', [$awal, $akhir])
            ->where('status', '!=', Order::DIBATALKAN)
            ->get();

        $perMenu = [];
        foreach ($orders as $o) foreach ($o->items as $i) {
            $n = $i->menu?->name ?? 'Menu dihapus';
            $perMenu[$n]['name'] = $n;
            $perMenu[$n]['quantity'] = ($perMenu[$n]['quantity'] ?? 0) + $i->quantity;
            $perMenu[$n]['revenue'] = ($perMenu[$n]['revenue'] ?? 0) + $i->price * $i->quantity;
        }

        $rev = fn ($o) => $o->items->sum(fn ($i) => $i->price * $i->quantity);
        $perHari = $orders->groupBy(fn ($o) => $o->paid_at->format('Y-m-d'))
            ->map(fn ($g, $d) => ['date' => $d, 'orders' => $g->count(), 'revenue' => $g->sum($rev)])
            ->sortKeys()->values();

        return response()->json([
            'month' => $awal->format('Y-m'),
            'total_orders' => $orders->count(),
            'total_revenue' => $orders->sum($rev),
            'per_menu' => collect($perMenu)->sortByDesc('quantity')->values(),
            'per_day' => $perHari,
        ]);
    }
}