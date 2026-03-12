<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class InventoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $inventories = Inventory::with(['product', 'warehouse'])
            ->when($request->warehouse_id, function ($query) use ($request) {
                $query->where('warehouse_id', $request->warehouse_id);
            })
            ->when($request->product_id, function ($query) use ($request) {
                $query->where('product_id', $request->product_id);
            })
            ->orderBy('id', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json($inventories);
    }

    public function show(int $id): JsonResponse
    {
        $inventory = Inventory::with(['product', 'warehouse'])->findOrFail($id);
        return response()->json($inventory);
    }
}
