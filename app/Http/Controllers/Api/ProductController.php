<?php

// app/Http/Controllers/Api/ProductController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::query()->paginate(10);

        return ProductResource::collection($products);
    }

    public function store(StoreProductRequest $request)
    {
        $this->authorize('create', Product::class);

        $product = Product::create([
            'tenant_id' => app('tenant')->id,
            ...$request->validated(),
        ]);

        return new ProductResource($product);
    }

    public function show(Product $product)
    {
        $this->authorize('view', $product);

        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $this->authorize('update', $product);

        $product->update($request->validated());

        return new ProductResource($product);
    }

    public function destroy(Product $product)
    {
        $this->authorize('delete', $product);

        $product->delete();

        return response()->json(['message' => 'Deleted']);
    }

    public function lowStock()
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::whereColumn(
            'stock_quantity',
            '<=',
            'low_stock_threshold'
        )
        ->select('id', 'name', 'sku', 'stock_quantity', 'low_stock_threshold')
        ->orderBy('stock_quantity')
        ->get();

        return response()->json($products);
    }

}
