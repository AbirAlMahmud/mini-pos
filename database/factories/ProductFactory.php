<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => $this->faker->word,
            'sku' => $this->faker->unique()->bothify('SKU-###'),
            'price' => 100,
            'stock_quantity' => 20,
            'low_stock_threshold' => 5,
        ];
    }
}
