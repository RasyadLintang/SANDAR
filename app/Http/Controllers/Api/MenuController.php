<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('seller:id,name')
            ->where('is_available', true)
            ->where('stock', '>', 0)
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
            'image_url' => 'nullable|string',
        ]);

        $menu = Menu::create([
            'seller_id' => $request->user()->id,
            'name' => $validated['name'],
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'is_available' => $validated['is_available'] ?? ($validated['stock'] > 0),
            'image_url' => $validated['image_url'] ?? null,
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
            'image_url' => 'nullable|string',
        ]);

        $menu->update($validated);

        return response()->json([
            'message' => 'Menu berhasil diperbarui',
            'menu' => $menu,
        ]);
    }

    public function destroy(Request $request, Menu $menu)
    {
        if ($request->user()->role === 'seller' && $menu->seller_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak menghapus menu ini'], 403);
        }

        $menu->delete();

        return response()->json([
            'message' => 'Menu berhasil dihapus',
        ]);
    }
}