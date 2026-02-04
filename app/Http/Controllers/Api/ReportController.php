<?php

// app/Http/Controllers/Api/ReportController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\OrderItem;
use App\Models\Product;


class ReportController extends Controller
{
    public function dailySales(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $date = $request->query('date', now()->toDateString());

        $summary = Order::where('status', 'paid')
            ->whereDate('created_at', $date)
            ->select(
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total_amount) as total_revenue')
            )
            ->first();

        return response()->json([
            'date' => $date,
            'total_orders' => $summary->total_orders ?? 0,
            'total_revenue' => $summary->total_revenue ?? 0,
        ]);
    }


    public function topSellingProducts(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $results = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', 'paid')
            ->whereBetween('orders.created_at', [
                $request->from,
                $request->to,
            ])
            ->select(
                'products.id',
                'products.name',
                DB::raw('SUM(order_items.quantity) as total_sold')
            )
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        return response()->json($results);
    }

    public function lowStock()
    {
        // Only Owner can access reports
        $this->authorize('viewAny', Order::class);

        $products = Product::whereColumn(
            'stock_quantity',
            '<=',
            'low_stock_threshold'
        )
            ->select(
                'id',
                'name',
                'sku',
                'stock_quantity',
                'low_stock_threshold'
            )
            ->orderBy('stock_quantity')
            ->get();

        return response()->json($products);
    }
}
