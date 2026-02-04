<?php

// app/Http/Controllers/Api/OrderController.php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Requests\StoreOrderRequest;
use App\Exceptions\InsufficientStockException;


class OrderController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::with('items')->paginate(10);

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request)
    {
        $this->authorize('create', Order::class);

        $tenantId = app('tenant')->id;
        $userId = $request->user()->id;

        $order = DB::transaction(function () use ($request, $tenantId, $userId) {

            $order = Order::create([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'status' => 'pending',
                'total_amount' => 0,
            ]);

            $total = 0;

            foreach ($request->items as $item) {

                // Lock product row to prevent race conditions
                $product = Product::where('id', $item['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($product->stock_quantity < $item['quantity']) {
                    throw new InsufficientStockException(
                        "Insufficient stock for product {$product->name}"
                    );
                }

                // Deduct stock
                $product->decrement('stock_quantity', $item['quantity']);

                $lineTotal = $product->price * $item['quantity'];
                $total += $lineTotal;

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                ]);
            }

            $order->update([
                'total_amount' => $total,
                'status' => 'paid',
            ]);

            return $order;
        });

        return new OrderResource($order->load('items'));
    }

    public function cancel(Request $request, int $orderId)
    {
        $tenant = $request->attributes->get('tenant');

        $order = Order::withoutGlobalScopes()
            ->with('items.product')
            ->where('id', $orderId)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $this->authorize('cancel', $order);

        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $item->product->increment('stock_quantity', $item->quantity);
            }

            $order->update(['status' => 'cancelled']);
        });

        return response()->json([
            'message' => 'Order cancelled successfully',
        ], 200);
    }
}
