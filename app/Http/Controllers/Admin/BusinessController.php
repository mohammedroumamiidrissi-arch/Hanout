<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BusinessController extends Controller
{
    public function stats(): JsonResponse
    {
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $yesterdayStart = $now->copy()->subDay()->startOfDay();
        $weekStart = $now->copy()->startOfWeek();
        $lastWeekStart = $now->copy()->subWeek()->startOfWeek();
        $lastWeekEnd = $now->copy()->subWeek()->endOfWeek();
        $monthStart = $now->copy()->startOfMonth();

        $todayOrders = Order::where('created_at', '>=', $today);
        $todayCount = (clone $todayOrders)->count();
        $todayRevenue = (float) (clone $todayOrders)->sum('total');

        $yesterdayCount = Order::whereBetween('created_at', [$yesterdayStart, $today])->count();
        $yesterdayRevenue = (float) Order::whereBetween('created_at', [$yesterdayStart, $today])->sum('total');

        $weekCount = Order::where('created_at', '>=', $weekStart)->count();
        $weekRevenue = (float) Order::where('created_at', '>=', $weekStart)->sum('total');

        $lastWeekRevenue = (float) Order::whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])->sum('total');

        $monthCount = Order::where('created_at', '>=', $monthStart)->count();
        $monthRevenue = (float) Order::where('created_at', '>=', $monthStart)->sum('total');

        $totalCount = Order::count();
        $totalRevenue = (float) Order::sum('total');
        $avgOrderValue = $totalCount > 0 ? round($totalRevenue / $totalCount, 2) : 0;

        // 7-day chart (most recent first → reverse so chart reads left-to-right oldest→today)
        $chart = collect();
        for ($i = 6; $i >= 0; $i--) {
            $dayStart = $now->copy()->subDays($i)->startOfDay();
            $dayEnd = $dayStart->copy()->endOfDay();
            $rows = Order::whereBetween('created_at', [$dayStart, $dayEnd]);
            $chart->push([
                'date' => $dayStart->toDateString(),
                'day_label' => $dayStart->format('D'),
                'orders' => (clone $rows)->count(),
                'revenue' => round((float) (clone $rows)->sum('total'), 2),
            ]);
        }

        // Top products in last 30 days (aggregated from JSON items)
        $recentOrders = Order::where('created_at', '>=', $now->copy()->subDays(30))
            ->orderByDesc('id')
            ->limit(500)
            ->get(['items']);

        $productAggregate = [];
        foreach ($recentOrders as $o) {
            foreach (($o->items ?? []) as $line) {
                $id = $line['id'] ?? null;
                if (!$id) continue;
                if (!isset($productAggregate[$id])) {
                    $productAggregate[$id] = [
                        'id' => $id,
                        'name' => $line['name'] ?? 'Unknown',
                        'quantity' => 0,
                        'revenue' => 0,
                    ];
                }
                $productAggregate[$id]['quantity'] += (int) ($line['quantity'] ?? 0);
                $productAggregate[$id]['revenue'] += (float) ($line['line_total'] ?? 0);
            }
        }
        $topProducts = collect($productAggregate)
            ->sortByDesc('quantity')
            ->values()
            ->take(5)
            ->map(fn ($p) => [
                'id' => $p['id'],
                'name' => $p['name'],
                'quantity' => $p['quantity'],
                'revenue' => round($p['revenue'], 2),
            ]);

        // Recent orders (latest 8)
        $recent = Order::orderByDesc('id')
            ->limit(8)
            ->get(['id', 'items_count', 'total', 'created_at'])
            ->map(fn ($o) => [
                'id' => $o->id,
                'items_count' => $o->items_count,
                'total' => (float) $o->total,
                'created_at' => $o->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'today' => [
                'orders' => $todayCount,
                'revenue' => round($todayRevenue, 2),
                'orders_delta' => $this->percentDelta($todayCount, $yesterdayCount),
                'revenue_delta' => $this->percentDelta($todayRevenue, $yesterdayRevenue),
            ],
            'week' => [
                'orders' => $weekCount,
                'revenue' => round($weekRevenue, 2),
                'revenue_delta' => $this->percentDelta($weekRevenue, $lastWeekRevenue),
            ],
            'month' => [
                'orders' => $monthCount,
                'revenue' => round($monthRevenue, 2),
            ],
            'all_time' => [
                'orders' => $totalCount,
                'revenue' => round($totalRevenue, 2),
                'avg_order_value' => $avgOrderValue,
            ],
            'chart_7d' => $chart,
            'top_products' => $topProducts,
            'recent_orders' => $recent,
        ]);
    }

    private function percentDelta(float $current, float $previous): ?float
    {
        if ($previous == 0.0) {
            return $current > 0 ? null : 0.0; // null = "new" / no comparison baseline
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }
}
