<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use Carbon\Carbon;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Product::query()->create([
            'name' => 'Flash Sale Product',
            'stock' => 100,
            'sold' => 0,
            'sale_starts_at' => Carbon::now()->subMinutes(1),
            'sale_ends_at' => Carbon::now()->addDays(1),
        ]);
    }
}
