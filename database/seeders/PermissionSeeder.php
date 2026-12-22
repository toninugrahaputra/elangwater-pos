<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Daftar permission dan pemetaan default role. Lihat docs/PERMISSIONS.md.
 *
 * Seeder ini idempotent: permission dibuat bila belum ada, dan permission tiap
 * role disamakan dengan daftar di bawah. Jangan dijalankan ulang di server
 * yang permission rolenya sudah diubah manual.
 */
class PermissionSeeder extends Seeder
{
    /** Aksi standar untuk modul master. */
    private const CRUD = ['index', 'create', 'edit', 'delete'];

    /** Modul dengan aksi index, create, edit, delete. */
    private const CRUD_MODULES = [
        'products', 'categories', 'brands', 'units', 'warehouses',
        'product-stocks', 'customers', 'suppliers',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->allPermissions() as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        foreach ($this->roleMap() as $role => $permissions) {
            $model = Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
            $model->syncPermissions($permissions === '*' ? Permission::all() : $permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * @return list<string>
     */
    private function allPermissions(): array
    {
        $names = [];
        foreach (self::CRUD_MODULES as $module) {
            foreach (self::CRUD as $action) {
                $names[] = "$module.$action";
            }
        }

        return array_merge($names, [
            'products.view-stock',
            'stock-mutations.index', 'stock-mutations.create', 'stock-mutations.edit',
            'stock-mutations.approve', 'stock-mutations.delete',
            'purchases.index', 'purchases.create', 'purchases.edit', 'purchases.receive', 'purchases.delete',
            'purchase-returns.index', 'purchase-returns.create',
            'payables.index', 'payables.pay',
            'sales.index', 'sales.create', 'sales.delete',
            'pos.access', 'pos.checkout',
            'transfers.index', 'transfers.create', 'transfers.approve',
            'cash-transactions.index', 'cash-transactions.create',
            'cash-transactions.edit', 'cash-transactions.delete',
            'reports.view', 'reports.export',
            'settings.view',
            'users.index', 'users.create', 'users.edit', 'users.deactivate',
        ]);
    }

    /**
     * Pemetaan default. Perilaku API sebelum perubahan ini dipertahankan:
     * semua role bisa membaca data master, admin-toko boleh memperbarui stok
     * dan membuat mutasi stok, sisanya hanya superadmin.
     *
     * @return array<string, list<string>|'*'>
     */
    private function roleMap(): array
    {
        $readAll = [
            'products.index', 'products.view-stock', 'categories.index', 'brands.index',
            'units.index', 'warehouses.index', 'product-stocks.index', 'stock-mutations.index',
            'customers.index', 'suppliers.index',
        ];

        return [
            'superadmin' => '*',

            'admin-toko' => array_merge($readAll, [
                'product-stocks.edit', 'stock-mutations.create', 'stock-mutations.approve',
                'purchases.index', 'purchases.receive',
                'payables.index', 'payables.pay',
                'cash-transactions.index', 'cash-transactions.create', 'cash-transactions.delete',
                'purchase-returns.index', 'purchase-returns.create',
                'sales.index', 'sales.create', 'sales.delete',
                'pos.access', 'pos.checkout',
                'transfers.index', 'transfers.create', 'transfers.approve',
                'reports.view', 'reports.export',
                'settings.view',
            ]),

            'kasir' => array_merge($readAll, [
                'pos.access', 'pos.checkout',
                'reports.view',
            ]),

            'gudang' => [
                'products.index', 'products.view-stock', 'categories.index', 'brands.index',
                'units.index', 'warehouses.index',
                'product-stocks.index', 'product-stocks.edit',
                'stock-mutations.index', 'stock-mutations.create',
                'purchases.index',
                'purchase-returns.index',
                'transfers.index', 'transfers.create',
                'reports.view',
            ],
        ];
    }
}
