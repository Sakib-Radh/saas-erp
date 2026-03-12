<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $purchases = Purchase::with(['supplier', 'warehouse'])
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderBy('id', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json($purchases);
    }

    public function show(int $id): JsonResponse
    {
        $purchase = Purchase::with(['supplier', 'warehouse', 'items.product'])->findOrFail($id);
        return response()->json($purchase);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => 'nullable|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'purchase_date' => 'required|date',
            'expected_date' => 'nullable|date',
            'status' => 'in:pending,ordered,received,cancelled',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $purchaseNumber = 'PO-' . date('Ymd') . '-' . Str::random(6);

        $purchase = Purchase::create([
            'purchase_number' => $purchaseNumber,
            'supplier_id' => $request->supplier_id,
            'warehouse_id' => $request->warehouse_id,
            'purchase_date' => $request->purchase_date,
            'expected_date' => $request->expected_date,
            'status' => $request->status ?? 'pending',
            'notes' => $request->notes,
            'subtotal' => 0,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 0,
        ]);

        return response()->json([
            'message' => 'Purchase created successfully',
            'purchase' => $purchase,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $purchase = Purchase::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'supplier_id' => 'nullable|exists:suppliers,id',
            'warehouse_id' => 'sometimes|exists:warehouses,id',
            'purchase_date' => 'sometimes|date',
            'expected_date' => 'nullable|date',
            'status' => 'in:pending,ordered,received,cancelled',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $purchase->update($request->all());

        return response()->json([
            'message' => 'Purchase updated successfully',
            'purchase' => $purchase,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $purchase = Purchase::findOrFail($id);
        $purchase->delete();

        return response()->json(['message' => 'Purchase deleted successfully']);
    }
}
