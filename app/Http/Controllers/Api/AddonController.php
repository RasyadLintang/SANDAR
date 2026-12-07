<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use Illuminate\Http\Request;

class AddonController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer|min:0',
            'is_available' => 'nullable|boolean',
        ]);

        $addon = Addon::create([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'is_available' => $validated['is_available'] ?? true,
        ]);

        return response()->json(['message' => 'Add-on berhasil ditambahkan', 'addon' => $addon], 201);
    }

    public function update(Request $request, Addon $addon)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|integer|min:0',
            'is_available' => 'sometimes|boolean',
        ]);

        $addon->update($validated);

        return response()->json(['message' => 'Add-on berhasil diperbarui', 'addon' => $addon]);
    }

    public function destroy(Addon $addon)
    {
        // Add-on yang sudah dipesan tersimpan sebagai salinan (JSON) di order_items, jadi aman dihapus.
        $addon->delete();

        return response()->json(['message' => 'Add-on berhasil dihapus']);
    }
}