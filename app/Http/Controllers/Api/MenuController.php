<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public function index()
    {
        // [ADDON] tiap menu membawa add-on miliknya sendiri
        $menus = Menu::with([
                'seller:id,name',
                'addons' => fn ($q) => $q->where('is_available', true)->orderBy('id'),
            ])
            ->where('is_available', true)
            ->where('stock', '>', 0)
            ->latest()
            ->get();

        return response()->json([
            'menus' => $menus,
        ]);
    }

    public function sellerMenus(Request $request)
    {
        $query = Menu::with(['seller:id,name', 'addons' => fn ($q) => $q->orderBy('id')])->latest();

        if ($request->user()->role === 'seller') {
            $query->where('seller_id', $request->user()->id);
        }

        return response()->json([
            'menus' => $query->get(),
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
            // [ADDON]
            'addons' => 'nullable|array|max:20',
            'addons.*.name' => 'required|string|max:255',
            'addons.*.price' => 'required|integer|min:0',
        ]);

        $menu = DB::transaction(function () use ($request, $validated) {
            $menu = Menu::create([
                'seller_id' => $request->user()->id,
                'name' => $validated['name'],
                'price' => $validated['price'],
                'stock' => $validated['stock'],
                'is_available' => $validated['is_available'] ?? ($validated['stock'] > 0),
                'image_url' => $validated['image_url'] ?? null,
            ]);

            // [ADDON]
            foreach ($validated['addons'] ?? [] as $a) {
                $menu->addons()->create([
                    'name' => $a['name'],
                    'price' => $a['price'],
                ]);
            }

            return $menu;
        });

        return response()->json([
            'message' => 'Menu berhasil ditambahkan',
            'menu' => $menu->load('addons'),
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
            // [ADDON] kalau key "addons" tidak dikirim (mis. toggle tersedia), add-on tidak disentuh
            'addons' => 'sometimes|array|max:20',
            'addons.*.id' => 'nullable|integer',
            'addons.*.name' => 'required|string|max:255',
            'addons.*.price' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($menu, $validated) {
            $menu->update(Arr::except($validated, ['addons']));

            // [ADDON] sinkronkan: id ada -> ubah, tanpa id -> buat baru, yang tidak dikirim -> hapus
            if (array_key_exists('addons', $validated)) {
                $keepIds = [];

                foreach ($validated['addons'] as $a) {
                    $existing = !empty($a['id']) ? $menu->addons()->find($a['id']) : null;

                    if ($existing) {
                        $existing->update(['name' => $a['name'], 'price' => $a['price']]);
                        $keepIds[] = $existing->id;
                    } else {
                        $keepIds[] = $menu->addons()->create([
                            'name' => $a['name'],
                            'price' => $a['price'],
                        ])->id;
                    }
                }

                $menu->addons()->whereNotIn('id', $keepIds)->delete();
            }
        });

        return response()->json([
            'message' => 'Menu berhasil diperbarui',
            'menu' => $menu->fresh()->load('addons'),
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
