<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_main_pages_render_without_errors(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Public pages
        $this->get('/')->assertStatus(200);
        $this->get('/san')->assertStatus(200);
        $this->get('/san/1')->assertStatus(200);
        $this->get('/dang-nhap')->assertStatus(200);
        $this->get('/dang-ky')->assertStatus(200);

        // Customer pages
        $khach = NguoiDung::where('ten_dang_nhap', 'khach1')->firstOrFail();
        $this->actingAs($khach)->get('/dat-san-cua-toi')->assertStatus(200);
        $this->actingAs($khach)->get('/tai-khoan/doi-mat-khau')->assertStatus(200);

        // Staff pages
        $nv = NguoiDung::where('ten_dang_nhap', 'nhanvien1')->firstOrFail();
        $this->actingAs($nv)->get('/nhan-vien/dat-san')->assertStatus(200);

        // Admin pages
        $admin = NguoiDung::where('ten_dang_nhap', 'admin')->firstOrFail();
        foreach ([
            '/quan-tri',
            '/quan-tri/loai-san',
            '/quan-tri/san',
            '/quan-tri/san/tao-moi',
            '/quan-tri/khung-gio',
            '/quan-tri/bang-gia',
            '/quan-tri/khoa-san',
            '/quan-tri/nguoi-dung',
            '/quan-tri/dat-san',
            '/quan-tri/danh-gia',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertStatus(200);
        }
    }
}
