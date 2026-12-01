<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nguoi_dung', function (Blueprint $table) {
            $table->id();
            $table->string('ho_ten', 100);
            $table->string('ten_dang_nhap', 50)->unique();
            $table->string('email', 150)->unique();
            $table->string('so_dien_thoai', 20)->nullable();
            $table->string('mat_khau', 255);
            $table->string('vai_tro', 20)->default('khach_hang');
            $table->string('trang_thai', 30)->default('hoat_dong');
            $table->rememberToken();
            $table->timestamps();

            $table->index(['vai_tro', 'trang_thai'], 'idx_nguoi_dung_vai_tro_trang_thai');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE nguoi_dung ADD CONSTRAINT chk_nguoi_dung_vai_tro CHECK (vai_tro IN ('khach_hang', 'nhan_vien', 'quan_tri'))");
            DB::statement("ALTER TABLE nguoi_dung ADD CONSTRAINT chk_nguoi_dung_trang_thai CHECK (trang_thai IN ('hoat_dong', 'han_che_dat_san', 'bi_khoa'))");
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('nguoi_dung');
    }
};
