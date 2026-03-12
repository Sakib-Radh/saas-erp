<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sales = Sale::with(['customer', 'warehouse'])
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->orderBy('id', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json($sales);
    }

    public function show(int $id): JsonResponse
    {
        $sale = Sale::with(['customer', 'warehouse', 'items.product'])->findOrFail($id);
        return response()->json($sale);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'nullable|exists:customers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'sale_date' => 'required|date',
            'status' => 'in:pending,confirmed,shipped,delivered,cancelled',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $saleNumber = 'SO-' . date('Ymd') . '-' . Str::random(6);

        $sale = Sale::create([
            'sale_number' => $saleNumber,
            'customer_id' => $request->customer_id,
            'warehouse_id' => $request->warehouse_id,
            'sale_date' => $request->sale_date,
            'status' => $request->status ?? 'pending',
            'notes' => $request->notes,
            'subtotal' => 0,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 0,
        ]);

        return response()->json([
            'message' => 'Sale created successfully',
            'sale' => $sale,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'customer_id' => 'nullable|exists:customers,id',
            'warehouse_id' => 'sometimes|exists:warehouses,id',
            'sale_date' => 'sometimes|date',
            'status' => 'in:pending,confirmed,shipped,delivered,cancelled',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $sale->update($request->all());

        return response()->json([
            'message' => 'Sale updated successfully',
            'sale' => $sale,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        $sale->delete();

        return response()->json(['message' => 'Sale deleted successfully']);
    }
}
