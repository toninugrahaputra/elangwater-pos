<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_files_exist_and_are_not_empty(): void
    {
        foreach (['favicon-32.png', 'favicon.ico', 'apple-touch-icon.png', 'brand/logo.png'] as $file) {
            $this->assertFileExists(public_path($file));
            $this->assertGreaterThan(100, filesize(public_path($file)), "$file kosong atau terlalu kecil");
        }
    }

    public function test_favicon_ico_is_a_valid_icon_with_png_entries(): void
    {
        $bytes = file_get_contents(public_path('favicon.ico'));

        // Header ICONDIR: reserved 0, type 1 (icon), jumlah gambar > 0.
        [$reserved, $type, $count] = array_values(unpack('v3', substr($bytes, 0, 6)));
        $this->assertSame(0, $reserved);
        $this->assertSame(1, $type);
        $this->assertGreaterThanOrEqual(1, $count);

        for ($i = 0; $i < $count; $i++) {
            $entry = unpack('Cwidth/Cheight/Ccolors/Creserved/vplanes/vbits/Vsize/Voffset', substr($bytes, 6 + 16 * $i, 16));
            $this->assertSame("\x89PNG", substr($bytes, $entry['offset'], 4), 'isi ico bukan PNG');
            $this->assertLessThanOrEqual(strlen($bytes), $entry['offset'] + $entry['size']);
        }
    }

    public function test_png_files_are_real_png_with_expected_size(): void
    {
        foreach (['favicon-32.png' => 32, 'apple-touch-icon.png' => 180, 'brand/logo.png' => 256] as $file => $size) {
            $info = getimagesize(public_path($file));
            $this->assertNotFalse($info, "$file bukan gambar valid");
            $this->assertSame('image/png', $info['mime']);
            $this->assertSame([$size, $size], [$info[0], $info[1]], "ukuran $file");
        }
    }

    public function test_login_page_links_icons_and_uses_the_logo(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('rel="icon"', $html);
        $this->assertStringContainsString('favicon-32.png', $html);
        $this->assertStringContainsString('favicon.ico', $html);
        $this->assertStringContainsString('apple-touch-icon.png', $html);
        $this->assertStringContainsString('brand/logo.png', $html);
    }

    public function test_app_layout_links_icons_and_sidebar_uses_the_logo(): void
    {
        $user = User::factory()->create();
        $user->assignRole('superadmin');

        $html = $this->actingAs($user)->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('favicon-32.png', $html);
        $this->assertStringContainsString('favicon.ico', $html);
        $this->assertStringContainsString('brand/logo.png', $html);
    }
}
