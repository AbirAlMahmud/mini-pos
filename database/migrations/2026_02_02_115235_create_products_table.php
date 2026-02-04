<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// database/migrations/xxxx_create_products_table.php

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->string('sku');
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('stock_quantity');
            $table->unsignedInteger('low_stock_threshold');

            $table->timestamps();

            // SKU must be unique per tenant
            $table->unique(['tenant_id', 'sku']);

            // Performance
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
