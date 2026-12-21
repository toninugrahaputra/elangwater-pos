<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Produksi: hanya permission dan superadmin awal (dari env). Tanpa akun demo
        // dan tanpa data contoh. InitialAdminSeeder berhenti bila INITIAL_ADMIN_* kosong.
        if (app()->environment('production')) {
            $this->call([
                PermissionSeeder::class,
                InitialAdminSeeder::class,
            ]);

            return;
        }

        $this->call([
            PermissionSeeder::class,
            DemoUserSeeder::class,
            BrandSeeder::class,
            CategorySeeder::class,
            WarehouseSeeder::class,
            ProductSeeder::class,
            ProductStockSeeder::class,
            StockMutationSeeder::class,
        ]);
    }
}
