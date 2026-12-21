<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * List orders for the admin panel. Defaults to pending (incoming) orders,
     * newest first, plus the live pending count for the badge.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status', Order::STATUS_PENDING);

        $query = Order::query()->orderByDesc('id');
        if (in_array($status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, Order::STATUS_CANCELLED], true)) {
            $query->where('status', $status);
        }

        $orders = $query->limit(100)->get([
            'id', 'items', 'items_count', 'total', 'status', 'source', 'confirmed_at', 'created_at',
        ]);

        return response()->json([
            'data' => $orders,
            'pending_count' => Order::pending()->count(),
        ]);
    }

    /**
     * Confirm an order and deduct the ordered quantities from product stock.
     * Idempotent: confirming an already-confirmed order is a no-op.
     */
    public function confirm(Order $order): JsonResponse
    {
        if ($order->status === Order::STATUS_CONFIRMED) {
            return response()->json(['order' => $order, 'pending_count' => Order::pending()->count()]);
        }

        DB::transaction(function () use ($order) {
            // Lock the row so two confirms can't both deduct stock.
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if (!$locked || $locked->status === Order::STATUS_CONFIRMED) {
                return;
            }

            // Aggregate the quantity to deduct per product id (offers expand to their bundle items).
            $deductions = [];
            foreach ($locked->items as $line) {
                $qty = (int) ($line['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                if (($line['type'] ?? 'product') === 'offer') {
                    foreach ($line['bundle_items'] ?? [] as $bundle) {
                        $pid = $bundle['id'] ?? null;
                        $bqty = (int) ($bundle['quantity'] ?? 0);
                        if ($pid && $bqty > 0) {
                            $deductions[$pid] = ($deductions[$pid] ?? 0) + $bqty * $qty;
                        }
                    }
                } else {
                    $pid = $line['id'] ?? null;
                    if ($pid) {
                        $deductions[$pid] = ($deductions[$pid] ?? 0) + $qty;
                    }
                }
            }

            foreach ($deductions as $pid => $qty) {
                // Never drive stock below zero.
                Product::whereKey($pid)->update([
                    'stock' => DB::raw('GREATEST(CAST(stock AS SIGNED) - ' . (int) $qty . ', 0)'),
                ]);
            }

            $locked->update([
                'status' => Order::STATUS_CONFIRMED,
                'confirmed_at' => now(),
            ]);
        });

        return response()->json([
            'order' => $order->fresh(),
            'pending_count' => Order::pending()->count(),
        ]);
    }

    /**
     * Cancel an order. Stock is left untouched (it was only deducted on confirm).
     */
    public function cancel(Order $order): JsonResponse
    {
        if ($order->status === Order::STATUS_PENDING) {
            $order->update(['status' => Order::STATUS_CANCELLED]);
        }

        return response()->json([
            'order' => $order->fresh(),
            'pending_count' => Order::pending()->count(),
        ]);
    }
}
