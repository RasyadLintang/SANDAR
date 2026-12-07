<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Menu;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class MenuController extends Controller
{
/** KF-02: katalog publik. Menu habis tetap tampil (ditandai) supaya pembeli tahu stoknya. */
    public function index()
    {
        app(\App\Services\OrderService::class)->sweepExpired();

        $menus = Menu::with('seller:id,name')
            ->whereHas('seller', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('is_available')
            ->latest()
            ->get();

        $addons = Addon::where('is_available', true)->get();

        return response()->json([
            'menus' => $menus,
            'addons' => $addons,
        ]);
    }

    public function sellerMenus(Request $request)
    {
        $query = Menu::with('seller:id,name')->latest();

        if ($request->user()->role === 'seller') {
            $query->where('seller_id', $request->user()->id);
        }

        return response()->json([
            'menus' => $query->get(),
            'addons' => Addon::all(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'is_available' => 'nullable|boolean',
            'image_url' => 'nullable|url|max:500',
            'prep_minutes' => 'nullable|integer|min:1|max:240',
        ]);

        $menu = Menu::create([
            'seller_id' => $request->user()->id,
            'name' => $validated['name'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'is_available' => $validated['is_available'] ?? ($validated['stock'] > 0),
            'image_url' => $validated['image_url'] ?? null,
            'prep_minutes' => $validated['prep_minutes'] ?? 10,
        ]);

        return response()->json([
            'message' => 'Menu berhasil ditambahkan',
            'menu' => $menu,
        ], 201);
    }

    public function update(Request $request, Menu $menu)
    {
        if ($request->user()->role === 'seller' && $menu->seller_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak mengubah menu ini'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|integer|min:0',
            'stock' => 'sometimes|integer|min:0',
            'is_available' => 'sometimes|boolean',
            'image_url' => 'nullable|url|max:500',
            'prep_minutes' => 'sometimes|integer|min:1|max:240',
        ]);

        $menu->update($validated);

        return response()->json([
            'message' => 'Menu berhasil diperbarui',
            'menu' => $menu,
        ]);
    }

    /** KF-06: PATCH /menus/{id}/availability — ubah tersedia/habis seketika. */
    public function updateAvailability(Request $request, Menu $menu)
    {
        if ($request->user()->role === 'seller' && $menu->seller_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak mengubah menu ini'], 403);
        }

        $validated = $request->validate(['is_available' => 'required|boolean']);

        if ($validated['is_available'] && $menu->stock <= 0) {
            return response()->json(['message' => 'Stok masih 0. Tambah stok dulu sebelum menandai tersedia.'], 422);
        }

        $menu->update(['is_available' => $validated['is_available']]);

        return response()->json([
            'message' => $menu->is_available ? 'Menu ditandai tersedia' : 'Menu ditandai habis',
            'menu' => $menu,
        ]);
    }

    public function destroy(Request $request, Menu $menu)
    {
        if ($request->user()->role === 'seller' && $menu->seller_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak menghapus menu ini'], 403);
        }

        // Menghapus menu yang pernah dipesan akan ikut menghapus riwayat pesanan (cascade)
        if (OrderItem::where('menu_id', $menu->id)->exists()) {
            return response()->json([
                'message' => 'Menu sudah pernah dipesan, tidak bisa dihapus. Tandai habis saja.',
            ], 409);
        }

        $menu->delete();

        return response()->json(['message' => 'Menu berhasil dihapus']);
    }
}