<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Tenant;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PosFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        // Create tenant
        $this->tenant = Tenant::factory()->create();

        // Create owner user
        $this->owner = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'owner',
        ]);
    }

    /** @test */
    public function owner_can_create_product()
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/products', [
                'name' => 'Espresso',
                'sku' => 'ESP-001',
                'price' => 120,
                'stock_quantity' => 50,
                'low_stock_threshold' => 10,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('products', [
            'name' => 'Espresso',
            'tenant_id' => $this->tenant->id,
        ]);
    }

    /** @test */
    public function order_deducts_stock()
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'stock_quantity' => 20,
            'price' => 100,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/orders', [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 5,
                    ],
                ],
            ])
            ->assertStatus(201); // ✅ order creation returns 201

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 15, // 20 - 5
        ]);
    }

    /** @test */
    public function cancel_order_restores_stock()
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'stock_quantity' => 10,
            'price' => 100,
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/orders', [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 5,
                    ],
                ],
            ])
            ->assertStatus(201);

        // IMPORTANT: extract order ID correctly
        $orderId = $response->json('data.id');

        $this->actingAs($this->owner, 'sanctum')
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(200);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 10, // restored
        ]);
    }

    /** @test */
    public function tenant_cannot_access_other_tenant_products()
    {
        $otherTenant = Tenant::factory()->create();

        Product::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Hidden Product',
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->getJson('/api/products');

        $response->assertJsonMissing([
            'name' => 'Hidden Product',
        ]);
    }
}
