<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lich_su_vang_mat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_dung_id')
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('dat_san_id')
                ->unique()
                ->constrained('dat_san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('nhan_vien_ghi_nhan_id')
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('ghi_chu', 500)->nullable();
            $table->boolean('duoc_mien')->default(false);
            $table->foreignId('nguoi_mien_id')
                ->nullable()
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('ly_do_mien', 500)->nullable();
            $table->timestamp('thoi_diem_mien')->nullable();
            $table->timestamps();

            $table->index(['nguoi_dung_id', 'duoc_mien'], 'idx_vang_mat_nguoi_dung');
        });

        Schema::create('danh_gia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_san_id')
                ->unique()
                ->constrained('dat_san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('nguoi_dung_id')
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('san_id')
                ->constrained('san')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->unsignedTinyInteger('so_sao');
            $table->text('noi_dung');
            $table->boolean('hien_thi')->default(true);
            $table->text('phan_hoi_quan_tri')->nullable();
            $table->timestamps();

            $table->index(['san_id', 'hien_thi', 'created_at'], 'idx_danh_gia_san');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE danh_gia ADD CONSTRAINT chk_danh_gia_sao CHECK (so_sao >= 1 AND so_sao <= 5)');
        }

        Schema::create('nhat_ky_hoat_dong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_dung_id')
                ->nullable()
                ->constrained('nguoi_dung')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('hanh_dong', 100);
            $table->string('doi_tuong', 100)->nullable();
            $table->string('doi_tuong_id', 50)->nullable();
            $table->json('chi_tiet')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['hanh_dong', 'created_at'], 'idx_nk_hanh_dong');
            $table->index(['doi_tuong', 'doi_tuong_id'], 'idx_nk_doi_tuong');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nhat_ky_hoat_dong');
        Schema::dropIfExists('danh_gia');
        Schema::dropIfExists('lich_su_vang_mat');
    }
};
