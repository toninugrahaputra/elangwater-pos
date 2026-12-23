<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PermissionMatrixTest extends TestCase
{
    /**
     * Setiap baris: role, metode, URL, apakah diizinkan.
     * Request memakai body kosong, jadi yang diizinkan boleh 200, 404, atau 422,
     * asal bukan 403. Yang tidak diizinkan harus 403.
     */
    public static function apiMatrix(): array
    {
        $rows = [];
        $cases = [
            // [metode, url, superadmin, admin-toko, kasir, gudang]
            ['GET', '/api/products', true, true, true, true],
            ['GET', '/api/categories', true, true, true, true],
            ['GET', '/api/warehouses', true, true, true, true],
            ['GET', '/api/suppliers', true, true, false, false],
            ['GET', '/api/customers', true, true, true, false],
            ['GET', '/api/purchases', true, true, false, true],
            ['GET', '/api/cash-transactions', true, true, false, false],
            ['GET', '/api/stock-mutations', true, true, false, true],
            ['POST', '/api/products', true, false, false, false],
            ['POST', '/api/categories', true, false, false, false],
            ['DELETE', '/api/categories/9999', true, false, false, false],
            ['POST', '/api/warehouses', true, false, false, false],
            ['POST', '/api/suppliers', true, false, false, false],
            ['POST', '/api/purchases', true, false, false, false],
            ['GET', '/api/stock-transfers', true, true, false, true],
            ['POST', '/api/stock-transfers', true, true, false, true],
            ['POST', '/api/stock-transfers/999999/receive', true, true, false, false],
            ['POST', '/api/stock-transfers/999999/cancel', true, true, false, false],
            ['POST', '/api/products/1/stock/1', true, true, false, true],
            ['GET', '/api/users', true, false, false, false],
            ['POST', '/api/users', true, false, false, false],
            ['GET', '/api/user', true, true, true, true],
        ];
        $roles = ['superadmin', 'admin-toko', 'kasir', 'gudang'];
        foreach ($cases as $case) {
            [$method, $url] = $case;
            foreach ($roles as $i => $role) {
                $rows["$role $method $url"] = [$role, $method, $url, $case[2 + $i]];
            }
        }

        return $rows;
    }

    #[DataProvider('apiMatrix')]
    public function test_api_access_by_role(string $role, string $method, string $url, bool $allowed): void
    {
        $user = $this->userWithRole($role);

        $response = $this->actingAs($user)->json($method, $url, []);

        if ($allowed) {
            $this->assertNotEquals(403, $response->getStatusCode(), "$role seharusnya boleh $method $url");
            $this->assertNotEquals(401, $response->getStatusCode());
        } else {
            $response->assertForbidden();
        }
    }

    public function test_user_without_any_role_is_denied_everywhere_except_me(): void
    {
        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)->getJson('/api/products')->assertForbidden();
        $this->actingAs($user)->getJson('/api/user')->assertOk();
    }

    public function test_guest_gets_401_on_api(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
    }

    public static function pageMatrix(): array
    {
        $cases = [
            // [url, superadmin, admin-toko, kasir, gudang]
            ['/', true, true, true, true],
            ['/pos', true, true, true, false],
            ['/master/produk', true, true, false, true],
            ['/master/kategori', true, true, false, true],
            ['/inventori/gudang', true, true, false, true],
            ['/inventori/stok', true, true, true, true],
            ['/inventori/opname', true, true, false, true],
            ['/inventori/kartu-stok', true, true, false, true],
            ['/inventori/transfer', true, true, false, true],
            ['/pembelian/po', true, true, false, true],
            ['/pembelian/retur', true, true, false, true],
            ['/keuangan/kas', true, true, false, false],
            ['/keuangan/hutang', true, true, false, false],
            ['/supplier', true, true, false, false],
            ['/laporan', true, true, false, true],
            ['/sistem', true, true, false, false],
        ];
        $rows = [];
        foreach ($cases as $case) {
            foreach (['superadmin', 'admin-toko', 'kasir', 'gudang'] as $i => $role) {
                $rows["$role $case[0]"] = [$role, $case[0], $case[1 + $i]];
            }
        }

        return $rows;
    }

    #[DataProvider('pageMatrix')]
    public function test_web_page_access_by_role(string $role, string $url, bool $allowed): void
    {
        $user = $this->userWithRole($role);

        $response = $this->actingAs($user)->get($url);

        $allowed ? $response->assertOk() : $response->assertForbidden();
    }

    public function test_every_data_permission_in_views_exists_in_the_seeder(): void
    {
        $known = Permission::pluck('name')->all();
        $missing = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            // welcome.blade.php adalah prototipe lama yang tidak dirender oleh rute mana pun.
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php') || $file->getFilename() === 'welcome.blade.php') {
                continue;
            }
            preg_match_all('/data-permission(?:-disabled)?="([^"]+)"/', file_get_contents($file->getPathname()), $m);
            foreach ($m[1] as $name) {
                if (! in_array($name, $known, true)) {
                    $missing[] = $file->getFilename().': '.$name;
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'data-permission tidak dikenal');
    }

    public function test_layout_exposes_server_side_permissions_to_the_frontend(): void
    {
        $user = $this->userWithRole('kasir');

        $html = $this->actingAs($user)->get('/')->getContent();

        $this->assertStringContainsString('window.userPermissions', $html);
        $this->assertStringContainsString('"pos.access"', $html);
        $this->assertStringNotContainsString('"users.create"', $html);
    }
}
