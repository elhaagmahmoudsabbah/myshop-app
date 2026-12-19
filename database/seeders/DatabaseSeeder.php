<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $tenantId = DB::table('users')->orderBy('id')->value('tenant_id');
        foreach ([
            ['name' => 'قهوة تركي', 'category' => 'hot', 'price' => 25, 'image' => 'قهوة.jpg'],
            ['name' => 'شاي عادي', 'category' => 'hot', 'price' => 15, 'image' => 'tea.jpg'],
            ['name' => 'نسكافيه', 'category' => 'hot', 'price' => 30, 'image' => 'نسكافيه.jpg'],
            ['name' => 'كوفي ميكس', 'category' => 'hot', 'price' => 30, 'image' => 'كوفي-ميكس.jpg'],
            ['name' => 'عصير مانجو', 'category' => 'juice', 'price' => 35, 'image' => 'مانجا.jpg'],
            ['name' => 'عصير برتقال', 'category' => 'juice', 'price' => 30, 'image' => 'برتقال.jpg'],
            ['name' => 'سحلب', 'category' => 'hot', 'price' => 45, 'image' => 'سحلب.jpg'],
            ['name' => 'مياه', 'category' => 'cold', 'price' => 10, 'image' => null],
        ] as $product) {
            Product::firstOrCreate(['name' => $product['name'], 'tenant_id' => $tenantId], $product + ['tenant_id' => $tenantId]);
        }

        DB::table('cafe_settings')->updateOrInsert(
            ['key' => 'cafe_name', 'tenant_id' => $tenantId],
            ['value' => 'فنجانك', 'created_at' => now(), 'updated_at' => now()],
        );
    }
}
