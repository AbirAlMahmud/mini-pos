<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::create(['name' => 'Coffee Shop']);
        Tenant::create(['name' => 'Electronics Store']);
    }
}
