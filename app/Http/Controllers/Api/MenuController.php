<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
/** KF-02: katalog publik. Menu habis tetap tampil (ditandai) supaya pembeli tahu stoknya. */
    public function index()
    {
        app(\App\Services\OrderService::class)->sweepExpired();

        $menus = Menu::with([
                'seller:id,name,open_time,close_time,last_order_time,is_open',
                'addons' => fn ($q) => $q->where('is_available', true),
            ])
            ->whereHas('seller', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('is_available')
            ->latest()
            ->get();

        return response()->json([
            'menus' => $menus,
        ]);
    }

    /** Penjual mengatur jam buka, jam tutup, pesanan terakhir, dan buka/tutup manual. */
    public function updateHours(Request $request)
    {
        $v = $request->validate([
            'open_time' => 'required|date_format:H:i',
            'close_time' => 'required|date_format:H:i',
            'last_order_time' => 'required|date_format:H:i',
            'is_open' => 'required|boolean',
        ]);

        if ($v['open_time'] >= $v['last_order_time'] || $v['last_order_time'] > $v['close_time']) {
            return response()->json([
                'message' => 'Urutan jam salah: jam buka harus sebelum pesanan terakhir, dan pesanan terakhir tidak boleh melewati jam tutup.',
            ], 422);
        }

        $request->user()->update($v);

        return response()->json([
            'message' => 'Jam operasional disimpan',
            'user' => $request->user()->fresh(),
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
            'prep_minutes' => 'nullable|integer|min:1|max:240',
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
                'prep_minutes' => $validated['prep_minutes'] ?? 10,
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
            'prep_minutes' => 'sometimes|integer|min:1|max:240',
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
