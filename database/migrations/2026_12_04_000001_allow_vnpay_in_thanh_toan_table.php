<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        try {
            DB::statement('ALTER TABLE thanh_toan DROP CHECK chk_thanh_toan_cong');
        } catch (\Throwable) {
            try {
                DB::statement('ALTER TABLE thanh_toan DROP CONSTRAINT chk_thanh_toan_cong');
            } catch (\Throwable) {
                // Bỏ qua nếu ràng buộc chưa tồn tại
            }
        }

        DB::statement("ALTER TABLE thanh_toan ADD CONSTRAINT chk_thanh_toan_cong CHECK (cong_thanh_toan IN ('momo', 'vnpay', 'tien_mat_tai_san'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        try {
            DB::statement('ALTER TABLE thanh_toan DROP CHECK chk_thanh_toan_cong');
        } catch (\Throwable) {
            try {
                DB::statement('ALTER TABLE thanh_toan DROP CONSTRAINT chk_thanh_toan_cong');
            } catch (\Throwable) {
            }
        }

        DB::statement("ALTER TABLE thanh_toan ADD CONSTRAINT chk_thanh_toan_cong CHECK (cong_thanh_toan IN ('momo', 'tien_mat_tai_san'))");
    }
};
